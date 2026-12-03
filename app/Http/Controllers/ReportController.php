<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'sales');
        $fromDate = $request->get('from_date', Carbon::today()->startOfMonth()->toDateString());
        $toDate = $request->get('to_date', Carbon::today()->toDateString());

        // 1. Batch scalar summary totals in ONE DB round-trip
        $summary = DB::query()
            ->selectSub(
                Sale::whereDate('sale_date', '>=', $fromDate)
                    ->whereDate('sale_date', '<=', $toDate)
                    ->where('status', 'completed')
                    ->selectRaw('coalesce(sum(grand_total), 0)'),
                'total_sales_amount'
            )
            ->selectSub(
                Sale::whereDate('sale_date', '>=', $fromDate)
                    ->whereDate('sale_date', '<=', $toDate)
                    ->where('status', 'completed')
                    ->selectRaw('count(*)'),
                'total_sales_count'
            )
            ->selectSub(
                Purchase::whereDate('purchase_date', '>=', $fromDate)
                    ->whereDate('purchase_date', '<=', $toDate)
                    ->where('status', '!=', 'cancelled')
                    ->selectRaw('coalesce(sum(grand_total), 0)'),
                'total_purchases'
            )
            ->selectSub(
                Expense::whereDate('expense_date', '>=', $fromDate)
                    ->whereDate('expense_date', '<=', $toDate)
                    ->selectRaw('coalesce(sum(amount), 0)'),
                'total_expenses'
            )
            ->selectSub(
                Customer::where('current_balance', '>', 0)->selectRaw('coalesce(sum(current_balance), 0)'),
                'total_udhaar'
            )
            ->selectSub(
                Supplier::where('current_balance', '>', 0)->selectRaw('coalesce(sum(current_balance), 0)'),
                'total_supplier_payable'
            )
            ->first();

        $totalSalesAmount = (float) ($summary->total_sales_amount ?? 0);
        $totalSalesCount = (int) ($summary->total_sales_count ?? 0);
        $totalPurchases = (float) ($summary->total_purchases ?? 0);
        $totalExpenses = (float) ($summary->total_expenses ?? 0);
        $totalUdhaar = (float) ($summary->total_udhaar ?? 0);
        $totalSupplierPayable = (float) ($summary->total_supplier_payable ?? 0);

        // 2. Product-wise sales & Gross profit
        $productSales = SaleItem::with('product.category')
            ->whereHas('sale', function ($q) use ($fromDate, $toDate) {
                $q->whereDate('sale_date', '>=', $fromDate)
                    ->whereDate('sale_date', '<=', $toDate)
                    ->where('status', 'completed');
            })
            ->select('product_name', 'product_id',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(total_price) as total_revenue'),
                DB::raw('SUM(purchase_cost * quantity) as total_cost')
            )
            ->groupBy('product_name', 'product_id')
            ->orderByDesc('total_revenue')
            ->get();

        $totalRevenue = $productSales->sum('total_revenue');
        $totalCost = $productSales->sum('total_cost');
        $grossProfit = $totalRevenue - $totalCost;

        // 3. Category-wise sales
        $categorySales = [];
        foreach ($productSales as $ps) {
            $catName = $ps->product && $ps->product->category ? $ps->product->category->name : 'Uncategorized';
            if (! isset($categorySales[$catName])) {
                $categorySales[$catName] = ['revenue' => 0, 'qty' => 0];
            }
            $categorySales[$catName]['revenue'] += $ps->total_revenue;
            $categorySales[$catName]['qty'] += $ps->total_qty;
        }

        $estimatedNetProfit = $grossProfit - $totalExpenses;
        $sales = collect();
        $purchases = collect();
        $expenses = collect();

        return view('reports.index', compact(
            'tab',
            'fromDate',
            'toDate',
            'sales',
            'totalSalesAmount',
            'totalSalesCount',
            'productSales',
            'totalRevenue',
            'totalCost',
            'grossProfit',
            'categorySales',
            'purchases',
            'totalPurchases',
            'expenses',
            'totalExpenses',
            'estimatedNetProfit',
            'totalUdhaar',
            'totalSupplierPayable'
        ));
    }

    public function exportCsv(Request $request)
    {
        $type = $request->get('type', 'sales');
        $fromDate = $request->get('from_date', Carbon::today()->startOfMonth()->toDateString());
        $toDate = $request->get('to_date', Carbon::today()->toDateString());

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"report_{$type}_{$fromDate}_to_{$toDate}.csv\"",
        ];

        $callback = function () use ($type, $fromDate, $toDate) {
            $file = fopen('php://output', 'w');

            if ($type === 'sales') {
                fputcsv($file, ['Invoice No', 'Date', 'Customer', 'Payment Method', 'Grand Total', 'Paid', 'Due', 'Status']);
                $sales = Sale::with('customer')
                    ->whereDate('sale_date', '>=', $fromDate)
                    ->whereDate('sale_date', '<=', $toDate)
                    ->get();
                foreach ($sales as $s) {
                    fputcsv($file, [
                        $s->invoice_no,
                        $s->sale_date->format('Y-m-d H:i'),
                        $s->customer ? $s->customer->name : 'Walk-in',
                        $s->payment_method,
                        $s->grand_total,
                        $s->paid_amount,
                        $s->due_amount,
                        $s->status,
                    ]);
                }
            } elseif ($type === 'products') {
                fputcsv($file, ['Product Name', 'Sold Qty', 'Revenue', 'Est Cost', 'Gross Profit']);
                $items = SaleItem::whereHas('sale', function ($q) use ($fromDate, $toDate) {
                    $q->whereDate('sale_date', '>=', $fromDate)->whereDate('sale_date', '<=', $toDate)->where('status', 'completed');
                })->select('product_name',
                    DB::raw('SUM(quantity) as total_qty'),
                    DB::raw('SUM(total_price) as total_revenue'),
                    DB::raw('SUM(purchase_cost * quantity) as total_cost')
                )->groupBy('product_name')->get();

                foreach ($items as $it) {
                    $profit = $it->total_revenue - $it->total_cost;
                    fputcsv($file, [$it->product_name, $it->total_qty, $it->total_revenue, $it->total_cost, $profit]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
