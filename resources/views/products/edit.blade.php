@extends('layouts.app', ['header' => 'Edit Product: ' . $product->name])

@section('content')
<div class="max-w-3xl mx-auto bg-white p-5 rounded border border-slate-200 shadow-sm space-y-4">
    <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-900 uppercase">Edit Product Details</h3>
            <p class="text-xs text-slate-500">Update pricing, barcode or alert levels</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs text-slate-500 hover:text-slate-800">&larr; Back</a>
    </div>

    @if ($errors->any())
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 rounded text-xs space-y-1">
            @foreach ($errors->all() as $err)
                <p>&bull; {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('products.update', $product->id) }}" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2">
                <label class="block font-medium text-slate-700 mb-1">Product Name *</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded focus:ring-1 focus:ring-emerald-500">
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Barcode</label>
                <div class="flex items-center gap-1.5">
                    <input type="text" name="barcode" id="barcodeInput" value="{{ old('barcode', $product->barcode) }}"
                           class="w-full min-w-0 flex-1 px-2.5 py-1.5 border border-slate-300 rounded font-mono">
                    <button type="button" onclick="openProductCameraScanner()"
                            class="shrink-0 px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded text-xs font-semibold flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <span>Scan</span>
                    </button>
                </div>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">SKU / Code</label>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}"
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Category</label>
                <select name="category_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white">
                    <option value="">-- Select Category --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ old('category_id', $product->category_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Brand</label>
                <select name="brand_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white">
                    <option value="">-- Select Brand --</option>
                    @foreach($brands as $b)
                        <option value="{{ $b->id }}" {{ old('brand_id', $product->brand_id) == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Unit *</label>
                <select name="unit" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white">
                    @foreach(['pc' => 'Piece (pc)', 'pkt' => 'Packet (pkt)', 'kg' => 'Kilogram (kg)', 'g' => 'Gram (g)', 'l' => 'Litre (l)', 'ml' => 'Millilitre (ml)', 'box' => 'Box', 'dz' => 'Dozen'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('unit', $product->unit) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">GST Rate % *</label>
                <select name="gst_rate" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white">
                    @foreach([0, 5, 12, 18, 28] as $rate)
                        <option value="{{ $rate }}" {{ old('gst_rate', (int)$product->gst_rate) == $rate ? 'selected' : '' }}>{{ $rate }}%</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Purchase Cost Price (₹) *</label>
                <input type="number" step="0.5" min="0" name="purchase_price" value="{{ old('purchase_price', $product->purchase_price) }}" required
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Selling Price (₹) *</label>
                <input type="number" step="0.5" min="0" name="selling_price" id="sellingPriceInput" value="{{ old('selling_price', $product->selling_price) }}" required
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono font-bold text-emerald-700">
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Min Bargain Price (₹) <span class="text-[10px] text-slate-400 font-normal">(optional)</span></label>
                <input type="number" step="0.5" min="0" name="min_selling_price" id="minSellingPriceInput" value="{{ old('min_selling_price', $product->min_selling_price) }}" placeholder="e.g. 270 (leave blank for no limit)"
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono text-amber-700">
                <p id="bargainPreviewText" class="text-[10px] text-slate-500 mt-1"></p>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">MRP Printed (₹) *</label>
                <input type="number" step="0.5" min="0" name="mrp" value="{{ old('mrp', $product->mrp) }}" required
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Minimum Alert Threshold *</label>
                <input type="number" step="1" min="0" name="min_stock_alert" value="{{ old('min_stock_alert', (int)$product->min_stock_alert) }}" required
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Expiry Date</label>
                <input type="date" name="expiry_date" value="{{ old('expiry_date', $product->expiry_date ? $product->expiry_date->format('Y-m-d') : '') }}"
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
            </div>

            <div class="sm:col-span-2">
                <label class="block font-medium text-slate-700 mb-1">Additional Barcodes <span class="text-[10px] text-slate-400 font-normal">(optional, comma-separated)</span></label>
                <input type="text" name="additional_barcodes_text"
                       value="{{ old('additional_barcodes_text', is_array($product->additional_barcodes) ? implode(', ', $product->additional_barcodes) : '') }}"
                       placeholder="e.g. 890103000002, 890103000003"
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
            </div>

            <div class="sm:col-span-2 space-y-2">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}
                           class="rounded text-emerald-600 focus:ring-emerald-500">
                    <span class="font-medium text-slate-800">Product is active and available in POS</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_quick_item" value="1" {{ old('is_quick_item', $product->is_quick_item) ? 'checked' : '' }}
                           class="rounded text-emerald-600 focus:ring-emerald-500">
                    <span class="font-medium text-slate-800">Pin to POS Quick Tap Bar (for loose / fast-moving items)</span>
                </label>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
            <a href="{{ route('products.index') }}" class="px-3 py-1.5 border border-slate-300 text-slate-700 rounded font-medium">Cancel</a>
            <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold shadow-sm">
                Update Product
            </button>
        </div>
    </form>
</div>

<script>
    (function () {
        const sellEl = document.getElementById('sellingPriceInput');
        const minEl = document.getElementById('minSellingPriceInput');
        const previewEl = document.getElementById('bargainPreviewText');
        if (!sellEl || !minEl || !previewEl) return;

        function updatePreview() {
            const sell = parseFloat(sellEl.value);
            const rawMin = minEl.value.trim();
            if (rawMin === '') {
                previewEl.textContent = 'No bargain floor set.';
                previewEl.className = 'text-[10px] text-slate-400 mt-1';
                return;
            }
            const min = parseFloat(rawMin);
            if (!isNaN(sell) && !isNaN(min)) {
                if (min > sell) {
                    previewEl.textContent = 'Min bargain price cannot exceed selling price.';
                    previewEl.className = 'text-[10px] text-red-600 font-semibold mt-1';
                } else {
                    const maxOff = Math.max(0, sell - min).toFixed(2);
                    previewEl.textContent = `Max bargain off allowed: ₹${maxOff} per unit`;
                    previewEl.className = 'text-[10px] text-amber-700 font-semibold mt-1';
                }
            }
        }

        sellEl.addEventListener('input', updatePreview);
        minEl.addEventListener('input', updatePreview);
        updatePreview();
    })();
</script>
@include('products._barcode-scanner', ['enableLookup' => false])
@endsection
