<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $todayStr = $today->toDateString();
        $monthStart = $today->copy()->startOfMonth();
        $sixMonthsStart = Carbon::now()->subMonths(5)->startOfMonth();
        $expiryCutoff = $today->copy()->addDays(30)->toDateString();

        // Batch all 14 dashboard scalar KPIs into ONE DB round-trip
        $kpis = DB::query()
            ->selectSub(
                Sale::whereDate('sale_date', $today)->where('status', 'completed')->selectRaw('coalesce(sum(grand_total), 0)'),
                'today_sales_amount'
            )
            ->selectSub(
                Sale::whereDate('sale_date', $today)->where('status', 'completed')->selectRaw('count(*)'),
                'today_sales_count'
            )
            ->selectSub(
                Purchase::whereDate('purchase_date', $today)->where('status', '!=', 'cancelled')->selectRaw('coalesce(sum(grand_total), 0)'),
                'today_purchases_amount'
            )
            ->selectSub(
                DB::table('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->whereDate('sales.sale_date', $today)
                    ->where('sales.status', 'completed')
                    ->selectRaw('coalesce(sum(sale_items.purchase_cost * sale_items.quantity), 0)'),
                'today_cogs'
            )
            ->selectSub(
                Expense::whereDate('expense_date', $today)->selectRaw('coalesce(sum(amount), 0)'),
                'today_expenses'
            )
            ->selectSub(
                Expense::whereDate('expense_date', '>=', $monthStart)
                    ->whereDate('expense_date', '<=', $today)
                    ->selectRaw('coalesce(sum(amount), 0)'),
                'month_expenses'
            )
            ->selectSub(
                Payment::whereDate('payment_date', $today)
                    ->where('payment_method', 'cash')
                    ->whereIn('type', ['sale_direct', 'customer_collection'])
                    ->selectRaw('coalesce(sum(amount), 0)'),
                'today_cash_collected'
            )
            ->selectSub(
                Payment::whereDate('payment_date', $today)
                    ->where('payment_method', 'upi')
                    ->whereIn('type', ['sale_direct', 'customer_collection'])
                    ->selectRaw('coalesce(sum(amount), 0)'),
                'today_upi_collected'
            )
            ->selectSub(
                Customer::where('current_balance', '>', 0)->selectRaw('coalesce(sum(current_balance), 0)'),
                'total_customer_outstanding'
            )
            ->selectSub(
                Supplier::where('current_balance', '>', 0)->selectRaw('coalesce(sum(current_balance), 0)'),
                'total_supplier_outstanding'
            )
            ->selectSub(
                Product::where('is_active', true)->selectRaw('count(*)'),
                'total_products'
            )
            ->selectSub(
                Product::where('is_active', true)->whereColumn('current_stock', '<=', 'min_stock_alert')->selectRaw('count(*)'),
                'low_stock_products'
            )
            ->selectSub(
                Product::where('is_active', true)
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '>=', $todayStr)
                    ->whereDate('expiry_date', '<=', $expiryCutoff)
                    ->selectRaw('count(*)'),
                'nearing_expiry_products'
            )
            ->selectSub(
                Customer::where('is_active', true)->selectRaw('count(*)'),
                'total_customers'
            )
            ->first();

        $todaySalesAmount = (float) ($kpis->today_sales_amount ?? 0);
        $todaySalesCount = (int) ($kpis->today_sales_count ?? 0);
        $todayPurchasesAmount = (float) ($kpis->today_purchases_amount ?? 0);
        $cogs = (float) ($kpis->today_cogs ?? 0);
        $todayGrossProfit = $todaySalesAmount - $cogs;
        $todayExpenses = (float) ($kpis->today_expenses ?? 0);
        $monthExpenses = (float) ($kpis->month_expenses ?? 0);
        $todayCashCollected = (float) ($kpis->today_cash_collected ?? 0);
        $todayUpiCollected = (float) ($kpis->today_upi_collected ?? 0);
        $totalCustomerOutstanding = (float) ($kpis->total_customer_outstanding ?? 0);
        $totalSupplierOutstanding = (float) ($kpis->total_supplier_outstanding ?? 0);
        $totalProducts = (int) ($kpis->total_products ?? 0);
        $lowStockProducts = (int) ($kpis->low_stock_products ?? 0);
        $nearingExpiryProducts = (int) ($kpis->nearing_expiry_products ?? 0);
        $totalCustomers = (int) ($kpis->total_customers ?? 0);

        // 13. Recent sales (latest 5)
        $recentSales = Sale::with('customer', 'user')
            ->latest('sale_date')
            ->take(5)
            ->get();

        // 14. Recent purchases (latest 5)
        $recentPurchases = Purchase::with('supplier', 'user')
            ->latest('purchase_date')
            ->take(5)
            ->get();

        // 15. Monthly (6 months) & Weekly (7 days) Sales Chart Data in ONE query
        $recentCompletedSales = Sale::where('sale_date', '>=', $sixMonthsStart)
            ->where('status', 'completed')
            ->get(['sale_date', 'grand_total']);

        $byMonth = [];
        $byDay = [];
        foreach ($recentCompletedSales as $saleRow) {
            $ym = $saleRow->sale_date->format('Y-m');
            $ymd = $saleRow->sale_date->format('Y-m-d');
            $byMonth[$ym] = ($byMonth[$ym] ?? 0.0) + (float) $saleRow->grand_total;
            $byDay[$ymd] = ($byDay[$ymd] ?? 0.0) + (float) $saleRow->grand_total;
        }

        $monthlySalesData = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = Carbon::now()->subMonths($i);
            $monthlySalesData[] = [
                'month' => $monthDate->format('M Y'),
                'total' => round($byMonth[$monthDate->format('Y-m')] ?? 0.0, 2),
            ];
        }

        $weeklySalesData = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayDate = Carbon::today()->subDays($i);
            $weeklySalesData[] = [
                'day' => $dayDate->format('D, d M'),
                'total' => round($byDay[$dayDate->format('Y-m-d')] ?? 0.0, 2),
            ];
        }

        return view('dashboard', compact(
            'todaySalesAmount',
            'todaySalesCount',
            'todayPurchasesAmount',
            'todayGrossProfit',
            'todayExpenses',
            'monthExpenses',
            'todayCashCollected',
            'todayUpiCollected',
            'totalCustomerOutstanding',
            'totalSupplierOutstanding',
            'totalProducts',
            'lowStockProducts',
            'nearingExpiryProducts',
            'totalCustomers',
            'recentSales',
            'recentPurchases',
            'monthlySalesData',
            'weeklySalesData'
        ));
    }
}
