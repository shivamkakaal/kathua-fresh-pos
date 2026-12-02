@extends('layouts.app', ['header' => 'Bulk Product Import (CSV)'])

@section('content')
<div class="max-w-2xl mx-auto bg-white p-5 rounded border border-slate-200 shadow-sm space-y-4 text-xs">
    <div class="border-b border-slate-100 pb-3 flex items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-bold text-slate-900 uppercase">Import Products from CSV / Excel</h3>
            <p class="text-xs text-slate-500">Upload a CSV file to bulk create or update products by SKU / Barcode.</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs text-slate-500 hover:text-slate-800 shrink-0">&larr; Back</a>
    </div>

    <div class="p-3 bg-slate-50 border border-slate-200 rounded space-y-2">
        <div class="font-bold text-slate-800">Step 1: Download Sample CSV Format</div>
        <p class="text-slate-600">
            Columns: <code class="font-mono text-[11px]">name, sku, barcode, category, brand, unit, purchase_price, selling_price, min_selling_price, mrp, gst_rate, opening_stock, min_stock_alert, is_quick_item</code>
        </p>
        <a href="{{ route('products.import.template') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 rounded font-semibold">
            Download Sample CSV Template
        </a>
    </div>

    @if ($errors->any())
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 rounded space-y-1">
            @foreach ($errors->all() as $err)
                <p>&bull; {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('products.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div>
            <label class="block font-medium text-slate-700 mb-1">Step 2: Choose CSV File *</label>
            <input type="file" name="csv_file" accept=".csv,text/csv" required
                   class="w-full p-2 border border-slate-300 rounded bg-white">
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
            <a href="{{ route('products.index') }}" class="px-3 py-1.5 border border-slate-300 text-slate-700 rounded font-medium">Cancel</a>
            <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold shadow-sm">
                Upload &amp; Import Products
            </button>
        </div>
    </form>
</div>
@endsection
