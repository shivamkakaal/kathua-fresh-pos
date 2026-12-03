<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = Purchase::with('supplier', 'user', 'items');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                    ->orWhere('supplier_invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $purchases = $query->latest('purchase_date')->paginate(15)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        $purchaseTotals = Purchase::where('status', '!=', 'cancelled')
            ->selectRaw('coalesce(sum(grand_total), 0) as total_amount, coalesce(sum(due_amount), 0) as total_due')
            ->first();
        $totalPurchasesAmount = (float) ($purchaseTotals->total_amount ?? 0);
        $totalPurchasesDue = (float) ($purchaseTotals->total_due ?? 0);

        return view('purchases.index', compact('purchases', 'suppliers', 'totalPurchasesAmount', 'totalPurchasesDue'));
    }

    public function create()
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();

        return view('purchases.create', compact('suppliers', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'supplier_invoice_no' => 'nullable|string|max:80',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.purchase_rate' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0',
            'additional_charges' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|in:cash,upi,bank,credit',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $subtotal = 0.00;
            $taxTotal = 0.00;
            $itemsData = [];

            foreach ($request->items as $it) {
                $qty = (float) $it['quantity'];
                $rate = (float) $it['purchase_rate'];
                $disc = (float) ($it['discount'] ?? 0);
                $taxRate = (float) ($it['tax_rate'] ?? 0);

                $lineBase = ($qty * $rate) - $disc;
                $lineTax = ($taxRate > 0) ? ($lineBase * ($taxRate / 100)) : 0.00;
                $lineTotal = $lineBase + $lineTax;

                $subtotal += $lineBase;
                $taxTotal += $lineTax;

                $prod = Product::find($it['product_id']);
                $itemsData[] = [
                    'product_id' => $prod->id,
                    'product_name' => $prod->name,
                    'quantity' => $qty,
                    'purchase_rate' => $rate,
                    'discount_amount' => $disc,
                    'tax_rate' => $taxRate,
                    'tax_amount' => round($lineTax, 2),
                    'total_amount' => round($lineTotal, 2),
                    'batch_number' => $it['batch_number'] ?? null,
                    'expiry_date' => $it['expiry_date'] ?? null,
                ];
            }

            $discountAmount = (float) ($request->discount_amount ?? 0);
            $additionalCharges = (float) ($request->additional_charges ?? 0);
            $grandTotal = ($subtotal + $taxTotal + $additionalCharges) - $discountAmount;
            $grandTotal = max(0, round($grandTotal, 2));

            $paid = (float) $request->paid_amount;
            if ($paid >= $grandTotal) {
                $paid = $grandTotal;
                $due = 0.00;
                $paymentStatus = 'paid';
            } elseif ($paid > 0) {
                $due = $grandTotal - $paid;
                $paymentStatus = 'partial';
            } else {
                $due = $grandTotal;
                $paymentStatus = 'due';
            }

            $year = date('Y');
            $count = Purchase::whereYear('purchase_date', $year)->count() + 1;
            $purchaseNo = 'PUR-'.$year.'-'.str_pad($count, 4, '0', STR_PAD_LEFT);

            // 1. Create Purchase
            $purchase = Purchase::create([
                'purchase_no' => $purchaseNo,
                'supplier_id' => $request->supplier_id,
                'user_id' => Auth::id() ?? 1,
                'supplier_invoice_no' => $request->supplier_invoice_no,
                'purchase_date' => $request->purchase_date,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxTotal,
                'additional_charges' => $additionalCharges,
                'grand_total' => $grandTotal,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_status' => $paymentStatus,
                'payment_method' => $request->payment_method,
                'status' => 'received',
                'notes' => $request->notes,
            ]);

            // 2. Create Items & Receive Stock
            foreach ($itemsData as $item) {
                $item['purchase_id'] = $purchase->id;
                PurchaseItem::create($item);

                // Update product stock and purchase rate
                $product = Product::lockForUpdate()->find($item['product_id']);
                if ($product) {
                    $stockBefore = (float) $product->current_stock;
                    $stockChange = (float) $item['quantity'];
                    $stockAfter = $stockBefore + $stockChange;

                    $product->current_stock = $stockAfter;
                    $product->purchase_price = $item['purchase_rate']; // update latest purchase cost
                    if (! empty($item['expiry_date'])) {
                        $product->expiry_date = $item['expiry_date'];
                    }
                    if (! empty($item['batch_number'])) {
                        $product->batch_number = $item['batch_number'];
                    }
                    $product->save();

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => Auth::id() ?? 1,
                        'type' => 'purchase',
                        'reference_type' => Purchase::class,
                        'reference_id' => $purchase->id,
                        'quantity_before' => $stockBefore,
                        'quantity_change' => $stockChange,
                        'quantity_after' => $stockAfter,
                        'unit_cost' => $item['purchase_rate'],
                        'total_value' => $stockChange * $item['purchase_rate'],
                        'batch_number' => $item['batch_number'] ?? $product->batch_number,
                        'movement_date' => now(),
                        'notes' => 'Purchase '.$purchaseNo.' from supplier',
                    ]);
                }
            }

            // 3. Supplier Ledger
            $supplier = Supplier::lockForUpdate()->find($request->supplier_id);
            if ($supplier) {
                $newBal = (float) $supplier->current_balance + $grandTotal;
                SupplierLedger::create([
                    'supplier_id' => $supplier->id,
                    'date' => $request->purchase_date,
                    'type' => 'purchase_credit',
                    'reference_id' => $purchase->id,
                    'debit' => 0.00,
                    'credit' => $grandTotal,
                    'balance' => $newBal,
                    'payment_method' => 'credit',
                    'description' => 'Purchase Bill # '.$purchaseNo,
                ]);

                if ($paid > 0) {
                    $newBal -= $paid;
                    SupplierLedger::create([
                        'supplier_id' => $supplier->id,
                        'date' => $request->purchase_date,
                        'type' => 'payment_made',
                        'reference_id' => $purchase->id,
                        'debit' => $paid,
                        'credit' => 0.00,
                        'balance' => $newBal,
                        'payment_method' => $request->payment_method,
                        'description' => 'Payment for Bill # '.$purchaseNo,
                    ]);

                    Payment::create([
                        'payment_no' => 'PAY-PUR-'.strtoupper(uniqid()),
                        'type' => 'purchase_direct',
                        'payment_date' => $request->purchase_date,
                        'supplier_id' => $supplier->id,
                        'purchase_id' => $purchase->id,
                        'user_id' => Auth::id() ?? 1,
                        'amount' => $paid,
                        'payment_method' => $request->payment_method,
                        'notes' => 'Supplier payment for '.$purchaseNo,
                    ]);
                }

                $supplier->current_balance = $newBal;
                $supplier->save();
            }

            DB::commit();

            return redirect()->route('purchases.show', $purchase->id)->with('success', "Purchase '{$purchaseNo}' recorded and stock received.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to save purchase: '.$e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        $purchase = Purchase::with('supplier', 'user', 'items.product', 'payments')->findOrFail($id);

        return view('purchases.show', compact('purchase'));
    }
}
