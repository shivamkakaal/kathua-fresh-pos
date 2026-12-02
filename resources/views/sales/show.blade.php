@extends('layouts.app', ['header' => 'Invoice ' . $sale->invoice_no])

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <!-- Action Bar -->
    <div class="flex items-center justify-between bg-white p-3 border border-slate-200 rounded shadow-sm">
        <a href="{{ route('sales.index') }}" class="text-xs text-slate-600 hover:text-slate-900 font-medium flex items-center gap-1">
            &larr; Back to Invoices
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('sales.receipt', ['id' => $sale->id, 'format' => 'thermal']) }}"
               target="_blank"
               class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded text-xs font-semibold flex items-center gap-1">
                🖨️ 80mm Thermal Receipt
            </a>
            <a href="{{ route('sales.receipt', ['id' => $sale->id, 'format' => 'a4']) }}"
               target="_blank"
               class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded text-xs font-semibold flex items-center gap-1">
                📄 A4 Tax Invoice
            </a>

            @if($sale->status !== 'cancelled')
            <form action="{{ route('sales.cancel', $sale->id) }}" method="POST" onsubmit="return confirm('Cancel this invoice? This will restore inventory stock and reverse customer udhaar balance.');">
                @csrf
                <button type="submit" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded text-xs font-semibold">
                    Cancel Sale
                </button>
            </form>
            @endif
        </div>
    </div>

    @if($sale->status === 'cancelled')
        <div class="p-3 bg-red-100 border border-red-300 text-red-800 rounded text-xs font-bold flex items-center gap-2">
            <svg class="w-4 h-4 text-red-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
            This sale invoice has been cancelled. Inventory has been returned to stock.
        </div>
    @endif

    <!-- Invoice Details Card -->
    <div class="bg-white border border-slate-200 rounded shadow-sm p-5 space-y-5">
        <div class="flex items-start justify-between border-b border-slate-200 pb-4">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sale Invoice</span>
                <h3 class="text-xl font-bold font-mono text-slate-900 mt-0.5">{{ $sale->invoice_no }}</h3>
                <p class="text-xs text-slate-500 mt-1">Date: {{ $sale->sale_date->format('d M Y, h:i A') }}</p>
                <p class="text-xs text-slate-500">Billed by: {{ $sale->user ? $sale->user->name : 'Admin' }}</p>
            </div>
            <div class="text-right">
                <span class="px-2.5 py-1 rounded text-xs font-bold uppercase {{ $sale->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                    {{ $sale->payment_status }}
                </span>
                <p class="text-xs font-medium text-slate-600 mt-2">Method: <strong class="uppercase font-mono">{{ $sale->payment_method }}</strong></p>
            </div>
        </div>

        <!-- Customer Box -->
        <div class="bg-slate-50 p-3 rounded border border-slate-100 flex items-center justify-between text-xs">
            <div>
                <span class="text-[10px] text-slate-400 uppercase font-bold">Customer</span>
                <p class="font-bold text-slate-800 text-sm">{{ $sale->customer ? $sale->customer->name : 'Walk-in Customer' }}</p>
                @if($sale->customer && $sale->customer->mobile)
                    <p class="text-slate-500 font-mono">{{ $sale->customer->mobile }}</p>
                @endif
            </div>
            @if($sale->customer && $sale->customer->current_balance > 0)
                <div class="text-right">
                    <span class="text-[10px] text-slate-400 uppercase font-bold">Khata Balance</span>
                    <p class="font-mono font-bold text-red-600 text-sm">₹{{ number_format($sale->customer->current_balance, 2) }}</p>
                </div>
            @endif
        </div>

        <!-- Items Table -->
        <div class="border border-slate-200 rounded overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2 font-semibold">#</th>
                        <th class="px-3 py-2 font-semibold">Product</th>
                        <th class="px-3 py-2 font-semibold text-center">Unit</th>
                        <th class="px-3 py-2 font-semibold text-center">Qty</th>
                        <th class="px-3 py-2 font-semibold text-right">Price</th>
                        <th class="px-3 py-2 font-semibold text-right">GST %</th>
                        <th class="px-3 py-2 font-semibold text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($sale->items as $idx => $item)
                        <tr>
                            <td class="px-3 py-2 text-slate-400 font-mono text-[11px]">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2 font-medium text-slate-900">
                                {{ $item->product_name }}
                                @if($item->barcode)
                                    <span class="block text-[10px] text-slate-400 font-mono">{{ $item->barcode }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-center text-slate-500">{{ $item->unit }}</td>
                            <td class="px-3 py-2 text-center font-mono font-bold">{{ (float)$item->quantity }}</td>
                            <td class="px-3 py-2 text-right font-mono">₹{{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono text-slate-500">{{ (float)$item->tax_rate }}%</td>
                            <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">₹{{ number_format($item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Totals Breakdown -->
        <div class="flex justify-end pt-2">
            <div class="w-72 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Items Subtotal:</span>
                    <span class="font-mono font-semibold">₹{{ number_format($sale->subtotal, 2) }}</span>
                </div>
                @if($sale->discount_amount > 0)
                <div class="flex justify-between text-emerald-700">
                    <span>Discount:</span>
                    <span class="font-mono">-₹{{ number_format($sale->discount_amount, 2) }}</span>
                </div>
                @endif
                @if($sale->tax_amount > 0)
                <div class="flex justify-between text-slate-600">
                    <span>GST Tax:</span>
                    <span class="font-mono">₹{{ number_format($sale->tax_amount, 2) }}</span>
                </div>
                @endif
                @if($sale->additional_charges > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Additional Charges:</span>
                    <span class="font-mono">₹{{ number_format($sale->additional_charges, 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between text-base font-bold text-slate-900 border-t border-slate-200 pt-2">
                    <span>Grand Total:</span>
                    <span class="font-mono text-emerald-800">₹{{ number_format($sale->grand_total, 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Amount Paid:</span>
                    <span class="font-mono font-bold">₹{{ number_format($sale->paid_amount, 2) }}</span>
                </div>
                @if($sale->due_amount > 0)
                <div class="flex justify-between font-bold text-red-600 border-t border-slate-200 pt-1">
                    <span>Due Amount (Udhaar):</span>
                    <span class="font-mono">₹{{ number_format($sale->due_amount, 2) }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
