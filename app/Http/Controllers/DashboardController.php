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
        $monthStart = $today->copy()->startOfMonth();
        $sixMonthsStart = Carbon::now()->subMonths(5)->startOfMonth();

        // 1. Today's total sales (single aggregate query)
        $todaySalesRow = Sale::whereDate('sale_date', $today)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(grand_total), 0) as total')
            ->first();
        $todaySalesAmount = (float) ($todaySalesRow->total ?? 0);
        $todaySalesCount = (int) ($todaySalesRow->cnt ?? 0);

        // 2. Today's total purchases
        $todayPurchasesAmount = (float) Purchase::whereDate('purchase_date', $today)
            ->where('status', '!=', 'cancelled')
            ->sum('grand_total');

        // 3. Today's estimated gross profit (single aggregate join)
        $cogs = (float) DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereDate('sales.sale_date', $today)
            ->where('sales.status', 'completed')
            ->selectRaw('COALESCE(SUM(sale_items.purchase_cost * sale_items.quantity), 0) as cogs')
            ->value('cogs');
        $todayGrossProfit = $todaySalesAmount - $cogs;

        // 4. Today's & Month's expenses (single query)
        $monthExpenseRows = Expense::whereDate('expense_date', '>=', $monthStart)
            ->whereDate('expense_date', '<=', $today)
            ->get(['expense_date', 'amount']);
        $todayExpenses = (float) $monthExpenseRows
            ->filter(fn ($e) => $e->expense_date->isSameDay($today))
            ->sum('amount');
        $monthExpenses = (float) $monthExpenseRows->sum('amount');

        // 5 & 6. Cash & UPI collected today (single grouped query)
        $todayPayments = Payment::whereDate('payment_date', $today)
            ->whereIn('payment_method', ['cash', 'upi'])
            ->whereIn('type', ['sale_direct', 'customer_collection'])
            ->selectRaw('payment_method, COALESCE(SUM(amount), 0) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');
        $todayCashCollected = (float) ($todayPayments['cash'] ?? 0);
        $todayUpiCollected = (float) ($todayPayments['upi'] ?? 0);

        // 7. Total customer outstanding (Udhaar)
        $totalCustomerOutstanding = (float) Customer::where('current_balance', '>', 0)->sum('current_balance');

        // 8. Total supplier outstanding
        $totalSupplierOutstanding = (float) Supplier::where('current_balance', '>', 0)->sum('current_balance');

        // 9, 10, 11. Product counts (single query)
        $expiryCutoff = $today->copy()->addDays(30)->toDateString();
        $productStats = Product::where('is_active', true)
            ->selectRaw(
                'COUNT(*) as total_count, '
                .'SUM(CASE WHEN current_stock <= min_stock_alert THEN 1 ELSE 0 END) as low_stock_count, '
                .'SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date <= ? THEN 1 ELSE 0 END) as expiring_count',
                [$today->toDateString(), $expiryCutoff]
            )
            ->first();
        $totalProducts = (int) ($productStats->total_count ?? 0);
        $lowStockProducts = (int) ($productStats->low_stock_count ?? 0);
        $nearingExpiryProducts = (int) ($productStats->expiring_count ?? 0);

        // 12. Total customers
        $totalCustomers = Customer::where('is_active', true)->count();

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
