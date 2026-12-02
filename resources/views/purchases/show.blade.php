@extends('layouts.app')

@section('content')
<div class="space-y-4 max-w-4xl mx-auto">
    <!-- Top Action Bar -->
    <div class="bg-white p-3 rounded border border-slate-200 shadow-sm flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('purchases.index') }}" class="text-slate-500 hover:text-slate-800 text-xs font-medium flex items-center gap-1">
                &larr; Back to Purchases
            </a>
            <span class="text-slate-300">|</span>
            <span class="font-mono font-bold text-slate-900 text-sm">{{ $purchase->purchase_no }}</span>
            <span class="text-[10px] px-1.5 py-0.5 rounded font-bold uppercase {{ $purchase->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $purchase->payment_status }}
            </span>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-3 py-1 bg-slate-800 hover:bg-slate-900 text-white rounded text-xs font-semibold">
                Print Record
            </button>
        </div>
    </div>

    <!-- Details Card -->
    <div class="bg-white p-5 rounded border border-slate-200 shadow-sm space-y-4 text-xs">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 border-b border-slate-100 pb-4">
            <div>
                <span class="text-slate-400 block text-[11px]">Purchase Date</span>
                <span class="font-semibold text-slate-800">{{ $purchase->purchase_date->format('d M Y') }}</span>
            </div>
            <div>
                <span class="text-slate-400 block text-[11px]">Supplier</span>
                <span class="font-semibold text-slate-800">{{ $purchase->supplier->name }}</span>
                @if($purchase->supplier->mobile)
                    <span class="block text-[10px] text-slate-500 font-mono">{{ $purchase->supplier->mobile }}</span>
                @endif
            </div>
            <div>
                <span class="text-slate-400 block text-[11px]">Supplier Bill #</span>
                <span class="font-semibold text-slate-800 font-mono">{{ $purchase->supplier_invoice_no ?: '-' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block text-[11px]">Received By</span>
                <span class="font-semibold text-slate-800">{{ $purchase->user ? $purchase->user->name : 'Admin' }}</span>
            </div>
        </div>

        <!-- Items Table -->
        <div>
            <h4 class="font-bold text-slate-900 uppercase text-[11px] mb-2">Received Goods</h4>
            <div class="border border-slate-200 rounded overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Item</th>
                            <th class="px-3 py-2 font-semibold text-center">Qty</th>
                            <th class="px-3 py-2 font-semibold text-right">Purchase Rate</th>
                            <th class="px-3 py-2 font-semibold text-right">GST</th>
                            <th class="px-3 py-2 font-semibold font-mono">Batch</th>
                            <th class="px-3 py-2 font-semibold font-mono">Expiry</th>
                            <th class="px-3 py-2 font-semibold text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($purchase->items as $item)
                            <tr>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $item->product_name }}</td>
                                <td class="px-3 py-2 text-center font-mono">{{ (float)$item->quantity }}</td>
                                <td class="px-3 py-2 text-right font-mono">₹{{ number_format($item->purchase_rate, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-slate-500">{{ (float)$item->tax_rate }}%</td>
                                <td class="px-3 py-2 font-mono text-slate-500">{{ $item->batch_number ?: '-' }}</td>
                                <td class="px-3 py-2 font-mono text-slate-500">{{ $item->expiry_date ? $item->expiry_date->format('d/m/Y') : '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">₹{{ number_format($item->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Totals Summary -->
        <div class="flex flex-col sm:flex-row justify-between gap-4 pt-3 border-t border-slate-100">
            <div class="text-slate-500 text-xs">
                @if($purchase->notes)
                    <p class="font-semibold text-slate-700">Remarks:</p>
                    <p class="whitespace-pre-line text-[11px] text-slate-600 bg-slate-50 p-2 rounded mt-1 border border-slate-200">{{ $purchase->notes }}</p>
                @endif
            </div>

            <div class="w-full sm:w-72 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal:</span>
                    <span class="font-mono font-semibold">₹{{ number_format($purchase->subtotal, 2) }}</span>
                </div>
                @if($purchase->discount_amount > 0)
                <div class="flex justify-between text-emerald-700">
                    <span>Supplier Discount:</span>
                    <span class="font-mono">-₹{{ number_format($purchase->discount_amount, 2) }}</span>
                </div>
                @endif
                @if($purchase->additional_charges > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Freight / Charges:</span>
                    <span class="font-mono">₹{{ number_format($purchase->additional_charges, 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between text-sm font-bold text-slate-900 border-t border-slate-200 pt-1.5">
                    <span>Grand Total:</span>
                    <span class="font-mono text-blue-800">₹{{ number_format($purchase->grand_total, 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Amount Paid:</span>
                    <span class="font-mono text-emerald-700 font-semibold">₹{{ number_format($purchase->paid_amount, 2) }}</span>
                </div>
                @if($purchase->due_amount > 0)
                <div class="flex justify-between text-amber-700 font-bold border-t border-slate-200 pt-1">
                    <span>Payable to Supplier:</span>
                    <span class="font-mono">₹{{ number_format($purchase->due_amount, 2) }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
