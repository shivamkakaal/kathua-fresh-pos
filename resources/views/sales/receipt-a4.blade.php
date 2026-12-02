<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tax Invoice - {{ $sale->invoice_no }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; font-size: 12px; }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-white p-8 text-slate-800" onload="window.print()">
    <div class="no-print mb-4 text-center">
        <button onclick="window.print()" class="px-4 py-1.5 bg-emerald-600 text-white rounded text-xs font-semibold">Print Invoice</button>
        <button onclick="window.close()" class="px-4 py-1.5 bg-slate-500 text-white rounded text-xs ml-2">Close</button>
    </div>

    <div class="max-w-3xl mx-auto border border-slate-300 p-6 rounded shadow-sm">
        <!-- Header -->
        <div class="flex items-start justify-between border-b border-slate-300 pb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ \App\Models\Setting::get('shop_name', 'Kirana Super Store') }}</h1>
                <p class="text-xs text-slate-500">{{ \App\Models\Setting::get('shop_address') }}</p>
                <p class="text-xs text-slate-500">Mobile: {{ \App\Models\Setting::get('shop_mobile') }} | Email: {{ \App\Models\Setting::get('shop_email') }}</p>
                @if(\App\Models\Setting::get('shop_gstin'))
                    <p class="text-xs font-bold text-slate-700">GSTIN: {{ \App\Models\Setting::get('shop_gstin') }}</p>
                @endif
            </div>
            <div class="text-right">
                <span class="inline-block px-2.5 py-1 bg-emerald-100 text-emerald-800 font-bold text-xs uppercase rounded">TAX INVOICE</span>
                <p class="text-sm font-bold font-mono text-slate-900 mt-2">{{ $sale->invoice_no }}</p>
                <p class="text-xs text-slate-500">Date: {{ $sale->sale_date->format('d/m/Y h:i A') }}</p>
            </div>
        </div>

        <!-- Bill To -->
        <div class="grid grid-cols-2 gap-4 py-3 border-b border-slate-200 text-xs">
            <div>
                <p class="font-bold text-slate-700 uppercase text-[10px]">Customer Details</p>
                <p class="font-semibold text-slate-900">{{ $sale->customer ? $sale->customer->name : 'Walk-in Customer' }}</p>
                @if($sale->customer && $sale->customer->mobile)
                    <p class="text-slate-500">Mobile: {{ $sale->customer->mobile }}</p>
                @endif
                @if($sale->customer && $sale->customer->address)
                    <p class="text-slate-500">{{ $sale->customer->address }}</p>
                @endif
            </div>
            <div class="text-right">
                <p class="font-bold text-slate-700 uppercase text-[10px]">Payment Details</p>
                <p class="capitalize">Method: <strong>{{ $sale->payment_method }}</strong></p>
                <p class="capitalize">Status: <strong class="{{ $sale->payment_status === 'paid' ? 'text-emerald-700' : 'text-red-700' }}">{{ $sale->payment_status }}</strong></p>
                <p>Cashier: {{ $sale->user ? $sale->user->name : 'Admin' }}</p>
            </div>
        </div>

        <!-- Items Table -->
        <table class="w-full text-left text-xs my-4 border-collapse">
            <thead class="bg-slate-100 text-slate-700 border-y border-slate-300">
                <tr>
                    <th class="py-2 px-2 font-semibold">#</th>
                    <th class="py-2 px-2 font-semibold">Item Description</th>
                    <th class="py-2 px-2 font-semibold font-mono">Barcode</th>
                    <th class="py-2 px-2 font-semibold text-center">Qty</th>
                    <th class="py-2 px-2 font-semibold text-right">Rate</th>
                    <th class="py-2 px-2 font-semibold text-right">GST</th>
                    <th class="py-2 px-2 font-semibold text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($sale->items as $idx => $item)
                    <tr>
                        <td class="py-2 px-2 font-mono text-slate-400">{{ $idx + 1 }}</td>
                        <td class="py-2 px-2 font-medium text-slate-900">{{ $item->product_name }}</td>
                        <td class="py-2 px-2 font-mono text-slate-500 text-[11px]">{{ $item->barcode ?: '-' }}</td>
                        <td class="py-2 px-2 text-center font-mono">{{ (float)$item->quantity }} {{ $item->unit }}</td>
                        <td class="py-2 px-2 text-right font-mono">₹{{ number_format($item->unit_price, 2) }}</td>
                        <td class="py-2 px-2 text-right font-mono text-slate-500">{{ (float)$item->tax_rate }}%</td>
                        <td class="py-2 px-2 text-right font-mono font-bold text-slate-900">₹{{ number_format($item->total_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Summary & Totals -->
        <div class="border-t border-slate-300 pt-3 flex justify-end">
            <div class="w-64 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal:</span>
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
                    <span>CGST / SGST:</span>
                    <span class="font-mono">₹{{ number_format($sale->tax_amount / 2, 2) }} + ₹{{ number_format($sale->tax_amount / 2, 2) }}</span>
                </div>
                @endif
                @if($sale->additional_charges > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Charges:</span>
                    <span class="font-mono">₹{{ number_format($sale->additional_charges, 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between text-sm font-bold text-slate-900 border-t border-slate-300 pt-1.5">
                    <span>Grand Total:</span>
                    <span class="font-mono text-emerald-800">₹{{ number_format($sale->grand_total, 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Amount Paid:</span>
                    <span class="font-mono">₹{{ number_format($sale->paid_amount, 2) }}</span>
                </div>
                @if($sale->due_amount > 0)
                <div class="flex justify-between font-bold text-red-600 border-t border-slate-200 pt-1">
                    <span>Balance Due (Udhaar):</span>
                    <span class="font-mono">₹{{ number_format($sale->due_amount, 2) }}</span>
                </div>
                @endif
            </div>
        </div>

        @php
            $mrpSavings = 0.0;
            foreach ($sale->items as $it) {
                if ((float) $it->mrp > (float) $it->unit_price) {
                    $mrpSavings += ((float) $it->mrp - (float) $it->unit_price) * (float) $it->quantity;
                }
                $mrpSavings += (float) $it->discount_amount;
            }
            $mrpSavings += (float) $sale->discount_amount;
        @endphp
        @if($mrpSavings > 0.01)
            <div class="mt-4 p-2 bg-emerald-50 border border-emerald-200 rounded text-center text-xs font-bold text-emerald-800">
                Total Customer Savings on MRP: ₹{{ number_format($mrpSavings, 2) }}
            </div>
        @endif

        <!-- Footer -->
        <div class="mt-8 pt-4 border-t border-slate-200 text-center text-xs text-slate-500">
            <p>{{ \App\Models\Setting::get('invoice_footer', 'Thank you for your business!') }}</p>
        </div>
    </div>
</body>
</html>
