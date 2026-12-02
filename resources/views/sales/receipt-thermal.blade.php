<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - {{ $sale->invoice_no }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 2mm;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            color: #000;
            background: #fff;
            width: 76mm;
            margin: 0 auto;
            padding: 4px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .dashed-border { border-top: 1px dashed #000; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 2px 0; font-size: 11px; }
        @media print {
            .no-print { display: none !important; }
            body { width: 100%; margin: 0; padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 10px; text-align: center;">
        <button onclick="window.print()" style="padding: 5px 12px; font-weight: bold; background: #059669; color: white; border: none; cursor: pointer; border-radius: 3px;">Print Receipt</button>
        <button onclick="window.close()" style="padding: 5px 12px; background: #64748b; color: white; border: none; cursor: pointer; border-radius: 3px; margin-left: 5px;">Close</button>
    </div>

    <!-- Header -->
    <div class="text-center">
        <div class="font-bold" style="font-size: 14px;">{{ \App\Models\Setting::get('shop_name', 'Kirana Store') }}</div>
        <div>{{ \App\Models\Setting::get('shop_address', 'Main Market') }}</div>
        <div>Mob: {{ \App\Models\Setting::get('shop_mobile', '9876543210') }}</div>
        @if(\App\Models\Setting::get('shop_gstin'))
            <div>GSTIN: {{ \App\Models\Setting::get('shop_gstin') }}</div>
        @endif
    </div>

    <div class="dashed-border"></div>

    <!-- Invoice Details -->
    <div>
        <div><strong>Inv #:</strong> {{ $sale->invoice_no }}</div>
        <div><strong>Date:</strong> {{ $sale->sale_date->format('d/m/Y h:i A') }}</div>
        <div><strong>Customer:</strong> {{ $sale->customer ? $sale->customer->name : 'Walk-in' }}</div>
        @if($sale->customer && $sale->customer->mobile)
            <div><strong>Mobile:</strong> {{ $sale->customer->mobile }}</div>
        @endif
        <div><strong>Cashier:</strong> {{ $sale->user ? $sale->user->name : 'Admin' }}</div>
    </div>

    <div class="dashed-border"></div>

    <!-- Items -->
    <table>
        <thead>
            <tr>
                <th class="text-left" style="width: 45%;">Item</th>
                <th class="text-center" style="width: 15%;">Qty</th>
                <th class="text-right" style="width: 20%;">Rate</th>
                <th class="text-right" style="width: 20%;">Amt</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
                <tr>
                    <td class="text-left">
                        {{ $item->product_name }}
                        @if($item->unit) <span style="font-size: 9px;">({{ $item->unit }})</span> @endif
                    </td>
                    <td class="text-center">{{ (float)$item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right">{{ number_format($item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="dashed-border"></div>

    <!-- Totals -->
    <table>
        <tr>
            <td class="text-left">Subtotal:</td>
            <td class="text-right font-bold">₹{{ number_format($sale->subtotal, 2) }}</td>
        </tr>
        @if($sale->discount_amount > 0)
            <tr>
                <td class="text-left">Discount:</td>
                <td class="text-right">-₹{{ number_format($sale->discount_amount, 2) }}</td>
            </tr>
        @endif
        @if($sale->tax_amount > 0)
            <tr>
                <td class="text-left">CGST + SGST:</td>
                <td class="text-right">₹{{ number_format($sale->tax_amount / 2, 2) }} + ₹{{ number_format($sale->tax_amount / 2, 2) }}</td>
            </tr>
        @endif
        @if($sale->additional_charges > 0)
            <tr>
                <td class="text-left">Extra / Delivery:</td>
                <td class="text-right">₹{{ number_format($sale->additional_charges, 2) }}</td>
            </tr>
        @endif
        <tr style="font-size: 13px;">
            <td class="text-left font-bold">GRAND TOTAL:</td>
            <td class="text-right font-bold">₹{{ number_format($sale->grand_total, 2) }}</td>
        </tr>
        <tr>
            <td class="text-left">Paid ({{ strtoupper($sale->payment_method) }}):</td>
            <td class="text-right">₹{{ number_format($sale->paid_amount, 2) }}</td>
        </tr>
        @if($sale->due_amount > 0)
            <tr style="color: #dc2626;">
                <td class="text-left font-bold">Due / Udhaar:</td>
                <td class="text-right font-bold">₹{{ number_format($sale->due_amount, 2) }}</td>
            </tr>
            @if($sale->customer)
                <tr>
                    <td class="text-left">Total Khata Balance:</td>
                    <td class="text-right font-bold">₹{{ number_format($sale->customer->current_balance, 2) }}</td>
                </tr>
            @endif
        @endif
    </table>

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
        <div class="dashed-border"></div>
        <div class="text-center font-bold" style="font-size: 11px; padding: 2px 0;">
            ** YOU SAVED ₹{{ number_format($mrpSavings, 2) }} ON MRP **
        </div>
    @endif

    <div class="dashed-border"></div>

    <!-- Footer -->
    <div class="text-center" style="font-size: 10px; margin-top: 6px;">
        <div>{{ \App\Models\Setting::get('invoice_footer', 'Thank you! Visit again.') }}</div>
        <div style="margin-top: 4px;">Powered by WeBotApp Kirana Manager</div>
    </div>
</body>
</html>
