<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $query = Sale::with('customer', 'user', 'items');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('sale_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('sale_date', '<=', $request->to_date);
        }

        $sales = $query->latest('sale_date')->paginate(15)->withQueryString();

        $saleTotals = DB::query()
            ->selectSub(
                Sale::whereDate('sale_date', today())->where('status', 'completed')->selectRaw('coalesce(sum(grand_total), 0)'),
                'today_total'
            )
            ->selectSub(
                Sale::whereMonth('sale_date', now()->month)
                    ->whereYear('sale_date', now()->year)
                    ->where('status', 'completed')
                    ->selectRaw('coalesce(sum(grand_total), 0)'),
                'month_total'
            )
            ->first();
        $todayTotal = (float) ($saleTotals->today_total ?? 0);
        $monthTotal = (float) ($saleTotals->month_total ?? 0);

        return view('sales.index', compact('sales', 'todayTotal', 'monthTotal'));
    }

    public function show($id)
    {
        $sale = Sale::with('customer', 'user', 'items.product', 'payments', 'returns')->findOrFail($id);

        return view('sales.show', compact('sale'));
    }

    public function receipt($id, Request $request)
    {
        $sale = Sale::with('customer', 'user', 'items')->findOrFail($id);
        $format = $request->query('format', Setting::get('receipt_format', 'thermal'));

        if ($format === 'a4') {
            return view('sales.receipt-a4', compact('sale'));
        }

        return view('sales.receipt-thermal', compact('sale'));
    }

    public function cancel($id, Request $request)
    {
        $sale = Sale::with('items')->findOrFail($id);

        if ($sale->status === 'cancelled') {
            return back()->with('error', 'Sale is already cancelled.');
        }

        DB::beginTransaction();
        try {
            // Restore product stock and record stock movements
            foreach ($sale->items as $item) {
                if ($item->product_id) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product) {
                        $stockBefore = (float) $product->current_stock;
                        $stockChange = (float) $item->quantity;
                        $stockAfter = $stockBefore + $stockChange;

                        $product->current_stock = $stockAfter;
                        $product->save();

                        StockMovement::create([
                            'product_id' => $product->id,
                            'user_id' => Auth::id() ?? 1,
                            'type' => 'adjustment_add',
                            'reference_type' => Sale::class,
                            'reference_id' => $sale->id,
                            'quantity_before' => $stockBefore,
                            'quantity_change' => $stockChange,
                            'quantity_after' => $stockAfter,
                            'unit_cost' => $product->purchase_price,
                            'total_value' => $stockChange * (float) $product->purchase_price,
                            'movement_date' => now(),
                            'notes' => 'Sale cancelled: '.$sale->invoice_no,
                        ]);
                    }
                }
            }

            // If credit sale, reverse customer ledger balance
            if ($sale->due_amount > 0 && $sale->customer_id) {
                $customer = Customer::lockForUpdate()->find($sale->customer_id);
                if ($customer) {
                    $newBalance = max(0, (float) $customer->current_balance - (float) $sale->due_amount);
                    $customer->current_balance = $newBalance;
                    $customer->save();

                    CustomerLedger::create([
                        'customer_id' => $customer->id,
                        'date' => now()->toDateString(),
                        'type' => 'return_credit',
                        'reference_id' => $sale->id,
                        'debit' => 0.00,
                        'credit' => (float) $sale->due_amount,
                        'balance' => $newBalance,
                        'payment_method' => 'reversal',
                        'description' => 'Invoice cancelled: '.$sale->invoice_no,
                    ]);
                }
            }

            $sale->status = 'cancelled';
            $sale->notes = ($sale->notes ? $sale->notes."\n" : '').'Cancelled by user '.(Auth::user()->name ?? 'Admin').' on '.now();
            $sale->save();

            DB::commit();

            return back()->with('success', 'Sale invoice #'.$sale->invoice_no.' cancelled and inventory restored.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to cancel sale: '.$e->getMessage());
        }
    }
}
