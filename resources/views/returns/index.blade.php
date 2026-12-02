@extends('layouts.app', ['header' => 'Sales & Purchase Returns'])

@section('content')
<div class="space-y-4">
    <!-- Top Action Bar -->
    <div class="bg-white p-3.5 rounded border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-bold text-slate-900 uppercase">Returns Management</h3>
            <p class="text-xs text-slate-500">Handle customer returns (credit notes/refunds) and supplier returns</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('returns.create.sale') }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold shadow-sm flex items-center gap-1">
                + Customer Sales Return
            </a>
            <a href="{{ route('returns.create.purchase') }}" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded text-xs font-semibold shadow-sm flex items-center gap-1">
                + Supplier Purchase Return
            </a>
        </div>
    </div>

    <!-- Tabs or Two sections: Customer Returns and Supplier Returns -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Sales Returns -->
        <div class="min-w-0 bg-white rounded border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-3 border-b border-slate-200 bg-emerald-50/50 flex items-center justify-between">
                <h4 class="text-xs font-bold text-slate-900 uppercase">Customer Sales Returns</h4>
                <a href="{{ route('returns.create.sale') }}" class="text-xs text-emerald-700 hover:underline font-semibold">+ New Return</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Return #</th>
                            <th class="px-3 py-2 font-semibold">Date</th>
                            <th class="px-3 py-2 font-semibold">Invoice #</th>
                            <th class="px-3 py-2 font-semibold">Customer</th>
                            <th class="px-3 py-2 font-semibold text-right">Refund</th>
                            <th class="px-3 py-2 font-semibold">Method</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($saleReturns as $sr)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-mono font-bold text-slate-900">{{ $sr->return_no }}</td>
                                <td class="px-3 py-2 text-slate-500 font-mono text-[11px]">{{ $sr->return_date->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 font-mono text-emerald-700">{{ $sr->sale ? $sr->sale->invoice_no : '-' }}</td>
                                <td class="px-3 py-2 text-slate-800">{{ $sr->customer ? $sr->customer->name : 'Walk-in' }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">₹{{ number_format($sr->refund_amount, 2) }}</td>
                                <td class="px-3 py-2 uppercase text-[10px] font-mono">{{ $sr->refund_method }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">No customer returns recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Purchase Returns -->
        <div class="min-w-0 bg-white rounded border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-3 border-b border-slate-200 bg-blue-50/50 flex items-center justify-between">
                <h4 class="text-xs font-bold text-slate-900 uppercase">Supplier Purchase Returns</h4>
                <a href="{{ route('returns.create.purchase') }}" class="text-xs text-blue-700 hover:underline font-semibold">+ New Return</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Return #</th>
                            <th class="px-3 py-2 font-semibold">Date</th>
                            <th class="px-3 py-2 font-semibold">Supplier</th>
                            <th class="px-3 py-2 font-semibold text-right">Amount</th>
                            <th class="px-3 py-2 font-semibold">Method</th>
                            <th class="px-3 py-2 font-semibold">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($purchaseReturns as $pr)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-mono font-bold text-slate-900">{{ $pr->return_no }}</td>
                                <td class="px-3 py-2 text-slate-500 font-mono text-[11px]">{{ $pr->return_date->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 text-slate-800">{{ $pr->supplier->name }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">₹{{ number_format($pr->total_amount, 2) }}</td>
                                <td class="px-3 py-2 text-[10px] font-mono">{{ str_replace('_', ' ', $pr->refund_method) }}</td>
                                <td class="px-3 py-2 text-slate-500 text-[11px] truncate max-w-[120px]">{{ $pr->reason }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">No supplier returns recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
