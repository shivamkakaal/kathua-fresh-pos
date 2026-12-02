@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <!-- Top Summary Banner -->
    <div class="bg-white border border-slate-200 rounded p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div>
            <h3 class="text-base font-bold text-slate-900">
                Welcome back, {{ auth()->user()->name }}
            </h3>
            <p class="text-xs text-slate-500">
                {{ \App\Models\Setting::get('shop_name', 'Kirana Manager') }} &bull; Today's Business Overview
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pos') }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold shadow-sm flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                Open POS Counter (F2)
            </a>
            <a href="{{ route('purchases.create') }}" class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded text-xs font-medium transition-colors">
                + New Purchase
            </a>
            <a href="{{ route('udhaar.index') }}" class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded text-xs font-medium transition-colors">
                Khata Register
            </a>
        </div>
    </div>

    <!-- 12 KPI Metric Cards Grid (Compact, High Density) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <!-- 1. Today's Total Sales -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Today's Sales</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-slate-900 font-mono">₹{{ number_format($todaySalesAmount, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">{{ $todaySalesCount }} bills today</div>
        </div>

        <!-- 2. Today's Purchases -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Today's Purchases</span>
                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-slate-900 font-mono">₹{{ number_format($todayPurchasesAmount, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">Stock received</div>
        </div>

        <!-- 3. Est. Gross Profit -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Est. Gross Profit</span>
                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-emerald-700 font-mono">₹{{ number_format($todayGrossProfit, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">Sales minus buy cost</div>
        </div>

        <!-- 4. Cash Collected -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Cash in Drawer</span>
                <span class="text-emerald-600 text-xs font-bold">Cash</span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-slate-900 font-mono">₹{{ number_format($todayCashCollected, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">Physical counter cash</div>
        </div>

        <!-- 5. UPI Collected -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>UPI Collections</span>
                <span class="text-indigo-600 text-xs font-bold">UPI</span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-indigo-700 font-mono">₹{{ number_format($todayUpiCollected, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">GPay, PhonePe, Paytm</div>
        </div>

        <!-- 6. Total Expenses -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Today's Expenses</span>
                <span class="w-2 h-2 rounded-full bg-rose-400"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-rose-700 font-mono">₹{{ number_format($todayExpenses, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">Month: ₹{{ number_format($monthExpenses, 0) }}</div>
        </div>

        <!-- 7. Customer Udhaar -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Customer Udhaar</span>
                <span class="w-2 h-2 rounded-full bg-red-500"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-red-600 font-mono">₹{{ number_format($totalCustomerOutstanding, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5"><a href="{{ route('udhaar.index') }}" class="text-blue-600 hover:underline">View Khata &rarr;</a></div>
        </div>

        <!-- 8. Supplier Outstanding -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Supplier Payable</span>
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-amber-700 font-mono">₹{{ number_format($totalSupplierOutstanding, 2) }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">Amount to pay vendors</div>
        </div>

        <!-- 9. Total Products -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Total Items</span>
                <span class="text-slate-400 text-xs">SKUs</span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-slate-900 font-mono">{{ $totalProducts }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5"><a href="{{ route('products.index') }}" class="text-blue-600 hover:underline">Manage catalog &rarr;</a></div>
        </div>

        <!-- 10. Low-Stock Alert -->
        <div class="bg-white p-3 rounded border {{ $lowStockProducts > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200' }} shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Low Stock Alert</span>
                <span class="w-2 h-2 rounded-full {{ $lowStockProducts > 0 ? 'bg-amber-500 animate-pulse' : 'bg-slate-300' }}"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold {{ $lowStockProducts > 0 ? 'text-amber-700' : 'text-slate-900' }} font-mono">{{ $lowStockProducts }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">
                <a href="{{ route('inventory.index', ['filter' => 'low_stock']) }}" class="text-amber-700 font-medium hover:underline">Reorder now &rarr;</a>
            </div>
        </div>

        <!-- 11. Nearing Expiry -->
        <div class="bg-white p-3 rounded border {{ $nearingExpiryProducts > 0 ? 'border-orange-300 bg-orange-50/30' : 'border-slate-200' }} shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Nearing Expiry</span>
                <span class="w-2 h-2 rounded-full {{ $nearingExpiryProducts > 0 ? 'bg-orange-500' : 'bg-slate-300' }}"></span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold {{ $nearingExpiryProducts > 0 ? 'text-orange-700' : 'text-slate-900' }} font-mono">{{ $nearingExpiryProducts }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5">Expires in 30 days</div>
        </div>

        <!-- 12. Total Customers -->
        <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 text-[11px] font-medium">
                <span>Customers</span>
                <span class="text-slate-400 text-xs">Profiles</span>
            </div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-base font-bold text-slate-900 font-mono">{{ $totalCustomers }}</span>
            </div>
            <div class="text-[10px] text-slate-400 mt-0.5"><a href="{{ route('customers.index') }}" class="text-blue-600 hover:underline">Customer list &rarr;</a></div>
        </div>
    </div>

    <!-- Monthly Sales Chart & Quick Stats Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Sales Chart (Lightweight SVG Bar Chart) -->
        <div class="lg:col-span-2 min-w-0 bg-white p-4 rounded border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2">
                <div>
                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Monthly Sales Performance</h4>
                    <p class="text-[11px] text-slate-400">Total revenue across recent months</p>
                </div>
                <div class="text-xs text-slate-500 font-mono">
                    Updated live
                </div>
            </div>

            <!-- Visual Bar Chart -->
            <div class="overflow-x-auto">
                <div class="h-44 min-w-[280px] flex items-end justify-between gap-1.5 sm:gap-3 pt-6 pb-2 px-1 sm:px-2">
                @php
                    $maxSale = max(array_column($monthlySalesData, 'total')) ?: 1;
                @endphp
                @foreach($monthlySalesData as $m)
                    @php
                        $pct = $maxSale > 0 ? max(8, round(($m['total'] / $maxSale) * 100)) : 8;
                    @endphp
                    <div class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end group">
                        <div class="text-[10px] font-mono text-slate-600 group-hover:text-emerald-700 font-medium">
                            ₹{{ number_format($m['total'], 0) }}
                        </div>
                        <div class="w-full max-w-[48px] bg-slate-200 group-hover:bg-emerald-600 rounded-t transition-all"
                             style="height: {{ $pct }}%;"></div>
                        <div class="text-[11px] text-slate-500 font-medium truncate">
                            {{ $m['month'] }}
                        </div>
                    </div>
                @endforeach
                </div>
            </div>
        </div>

        <!-- Fast Actions & Store Quick Status -->
        <div class="min-w-0 bg-white p-4 rounded border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2 border-b border-slate-100 pb-2">
                    Quick Counter Actions
                </h4>
                <div class="space-y-2 mt-3">
                    <a href="{{ route('pos') }}" class="flex items-center justify-between p-2 rounded border border-emerald-200 bg-emerald-50/60 hover:bg-emerald-100 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shrink-0">₹</span>
                            <div>
                                <p class="text-xs font-bold text-emerald-900">Start POS Sale</p>
                                <p class="text-[10px] text-emerald-700">Scan barcode or search product</p>
                            </div>
                        </div>
                        <span class="text-[10px] font-mono bg-emerald-200 text-emerald-800 px-1.5 py-0.5 rounded font-bold shrink-0">F2</span>
                    </a>

                    <a href="{{ route('udhaar.index') }}" class="flex items-center justify-between p-2 rounded border border-slate-200 hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded bg-amber-500 text-white flex items-center justify-center font-bold text-xs shrink-0">K</span>
                            <div>
                                <p class="text-xs font-bold text-slate-800">Receive Customer Udhaar</p>
                                <p class="text-[10px] text-slate-500">Record cash/UPI Khata payment</p>
                            </div>
                        </div>
                        <span class="text-slate-400 text-xs shrink-0">&rarr;</span>
                    </a>

                    <a href="{{ route('purchases.create') }}" class="flex items-center justify-between p-2 rounded border border-slate-200 hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded bg-blue-500 text-white flex items-center justify-center font-bold text-xs shrink-0">P</span>
                            <div>
                                <p class="text-xs font-bold text-slate-800">Add Supplier Inward Bill</p>
                                <p class="text-[10px] text-slate-500">Receive goods and auto update stock</p>
                            </div>
                        </div>
                        <span class="text-slate-400 text-xs shrink-0">&rarr;</span>
                    </a>

                    <a href="{{ route('expenses.index') }}" class="flex items-center justify-between p-2 rounded border border-slate-200 hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded bg-rose-500 text-white flex items-center justify-center font-bold text-xs shrink-0">E</span>
                            <div>
                                <p class="text-xs font-bold text-slate-800">Record Daily Expense</p>
                                <p class="text-[10px] text-slate-500">Rent, electricity, packaging, tea</p>
                            </div>
                        </div>
                        <span class="text-slate-400 text-xs">&rarr;</span>
                    </a>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Receipt Printer:</span>
                <span class="font-medium text-slate-700 capitalize font-mono">{{ \App\Models\Setting::get('receipt_format', 'thermal') }} (80mm)</span>
            </div>
        </div>
    </div>

    <!-- Recent Sales & Recent Purchases Two-Column Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Recent Sales Table -->
        <div class="min-w-0 bg-white rounded border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/50">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Recent Invoices</h4>
                <a href="{{ route('sales.index') }}" class="text-xs text-emerald-700 font-medium hover:underline">View All Sales &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2 font-medium">Invoice #</th>
                            <th class="px-3 py-2 font-medium">Customer</th>
                            <th class="px-3 py-2 font-medium">Method</th>
                            <th class="px-3 py-2 font-medium text-right">Amount</th>
                            <th class="px-3 py-2 font-medium text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentSales as $sale)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 font-mono font-semibold text-slate-900">
                                <a href="{{ route('sales.show', $sale->id) }}" class="text-emerald-700 hover:underline">
                                    {{ $sale->invoice_no }}
                                </a>
                                <div class="text-[10px] text-slate-400 font-sans">{{ $sale->sale_date->format('d M, h:i A') }}</div>
                            </td>
                            <td class="px-3 py-2 text-slate-800">
                                {{ $sale->customer ? $sale->customer->name : 'Walk-in' }}
                            </td>
                            <td class="px-3 py-2">
                                <span class="uppercase text-[10px] px-1.5 py-0.5 rounded font-mono font-medium {{ $sale->payment_method === 'cash' ? 'bg-emerald-100 text-emerald-800' : ($sale->payment_method === 'upi' ? 'bg-indigo-100 text-indigo-800' : 'bg-red-100 text-red-800') }}">
                                    {{ $sale->payment_method }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format($sale->grand_total, 2) }}
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold capitalize {{ $sale->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ $sale->payment_status }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 text-center text-slate-400">No sales recorded today yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Purchases Table -->
        <div class="min-w-0 bg-white rounded border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/50">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Recent Purchases</h4>
                <a href="{{ route('purchases.index') }}" class="text-xs text-blue-700 font-medium hover:underline">View All Purchases &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2 font-medium">Purchase #</th>
                            <th class="px-3 py-2 font-medium">Supplier</th>
                            <th class="px-3 py-2 font-medium">Invoice No</th>
                            <th class="px-3 py-2 font-medium text-right">Amount</th>
                            <th class="px-3 py-2 font-medium text-center">Payment</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentPurchases as $purch)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 font-mono font-semibold text-slate-900">
                                <a href="{{ route('purchases.show', $purch->id) }}" class="text-blue-700 hover:underline">
                                    {{ $purch->purchase_no }}
                                </a>
                                <div class="text-[10px] text-slate-400 font-sans">{{ $purch->purchase_date->format('d M Y') }}</div>
                            </td>
                            <td class="px-3 py-2 text-slate-800 font-medium">
                                {{ $purch->supplier->name }}
                            </td>
                            <td class="px-3 py-2 font-mono text-slate-500">
                                {{ $purch->supplier_invoice_no ?: '-' }}
                            </td>
                            <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">
                                ₹{{ number_format($purch->grand_total, 2) }}
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold capitalize {{ $purch->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $purch->payment_status }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 text-center text-slate-400">No purchases recorded yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
