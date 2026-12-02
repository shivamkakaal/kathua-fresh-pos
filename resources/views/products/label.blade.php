<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barcode Label - {{ $product->name }}</title>
    <style>
        @page {
            size: 50mm 25mm;
            margin: 1mm;
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 12px;
            background: #f1f5f9;
        }
        .toolbar {
            max-width: 480px;
            margin: 0 auto 12px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 12px;
        }
        .labels-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: center;
        }
        .sticker {
            width: 50mm;
            height: 25mm;
            background: #fff;
            border: 1px dashed #cbd5e1;
            box-sizing: border-box;
            padding: 2mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            page-break-inside: avoid;
        }
        .shop { font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; }
        .prod { font-size: 8.5px; font-weight: bold; line-height: 1.1; max-width: 100%; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
        .prices { font-size: 8.5px; font-weight: bold; }
        .mrp { font-weight: normal; text-decoration: line-through; color: #555; font-size: 7.5px; margin-right: 4px; }
        svg.barcode-svg { max-width: 46mm; height: 10mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .labels-grid { display: block; }
            .sticker { border: none; page-break-after: always; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <form method="GET" style="display:flex; align-items:center; gap:6px;">
            <label for="copies">Copies:</label>
            <input type="number" id="copies" name="copies" min="1" max="60" value="{{ $copies }}" style="width:55px; padding:3px 6px;">
            <button type="submit" style="padding:4px 10px; cursor:pointer;">Update</button>
        </form>
        <div style="display:flex; gap:6px;">
            <button onclick="window.print()" style="padding:5px 12px; background:#059669; color:#fff; border:none; border-radius:4px; font-weight:bold; cursor:pointer;">Print Stickers</button>
            <a href="{{ route('products.index') }}" style="padding:5px 10px; background:#e2e8f0; color:#1e293b; text-decoration:none; border-radius:4px;">Back</a>
        </div>
    </div>

    <div class="labels-grid">
        @for($i = 0; $i < $copies; $i++)
            <div class="sticker">
                <div class="shop">{{ \App\Models\Setting::get('shop_name', 'Kirana Store') }}</div>
                <div class="prod">{{ $product->name }}</div>
                <svg class="barcode-svg" data-barcode="{{ $barcodeValue }}"></svg>
                <div class="prices">
                    @if((float)$product->mrp > (float)$product->selling_price)
                        <span class="mrp">MRP ₹{{ number_format($product->mrp, 0) }}</span>
                    @endif
                    <span>Price: ₹{{ number_format($product->selling_price, 2) }}/{{ $product->unit }}</span>
                </div>
            </div>
        @endfor
    </div>

    <script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
    <script>
        document.querySelectorAll('.barcode-svg').forEach(function (el) {
            JsBarcode(el, el.getAttribute('data-barcode'), {
                format: 'CODE128',
                width: 1.4,
                height: 28,
                displayValue: true,
                fontSize: 9,
                margin: 0
            });
        });
    </script>
</body>
</html>
