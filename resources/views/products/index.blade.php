@extends('layouts.app', ['header' => 'Product Catalog'])

@section('content')
<div class="space-y-4">
    <!-- Header with Action -->
    <div class="bg-white p-3.5 rounded border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-bold text-slate-900 uppercase">Products & Inventory Items</h3>
            <p class="text-xs text-slate-500">Manage grocery items, barcodes, prices and stock thresholds</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('products.import') }}" class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded text-xs font-semibold shadow-xs">
                Bulk CSV Import
            </a>
            <a href="{{ route('products.create') }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                + Add New Product
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-3 rounded border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 text-xs">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, barcode, SKU..."
                       class="w-full px-2.5 py-1.5 border border-slate-300 rounded focus:ring-1 focus:ring-emerald-500">
            </div>
            <div>
                <select name="category_id" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="filter" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white">
                    <option value="">All Stock Levels</option>
                    <option value="low_stock" {{ request('filter') === 'low_stock' ? 'selected' : '' }}>⚠️ Low Stock Only</option>
                </select>
            </div>
            <div class="flex items-center gap-1">
                <button type="submit" class="flex-1 py-1.5 px-3 bg-slate-800 hover:bg-slate-900 text-white rounded font-medium">Filter</button>
                <a href="{{ route('products.index') }}" class="py-1.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded text-center">Reset</a>
            </div>
        </form>
    </div>

    <!-- Products Table -->
    <div class="bg-white rounded border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 font-semibold">Product Name</th>
                        <th class="px-3 py-2.5 font-semibold font-mono">Barcode / SKU</th>
                        <th class="px-3 py-2.5 font-semibold">Category</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Buy Price</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Sell Price</th>
                        <th class="px-3 py-2.5 font-semibold text-right">MRP</th>
                        <th class="px-3 py-2.5 font-semibold text-center">Stock</th>
                        <th class="px-3 py-2.5 font-semibold text-center">GST</th>
                        <th class="px-3 py-2.5 font-semibold text-center">Status</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $p)
                        <tr class="hover:bg-slate-50/80 {{ $p->isLowStock() ? 'bg-amber-50/30' : '' }}">
                            <td class="px-3 py-2">
                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                @if($p->brand)
                                    <div class="text-[10px] text-slate-400">{{ $p->brand->name }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2 font-mono text-[11px] text-slate-600">
                                <div>{{ $p->barcode ?: '-' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $p->sku ?: '' }}</div>
                            </td>
                            <td class="px-3 py-2 text-slate-700">
                                {{ $p->category ? $p->category->name : '-' }}
                            </td>
                            <td class="px-3 py-2 text-right font-mono text-slate-600">
                                ₹{{ number_format($p->purchase_price, 2) }}
                            </td>
                            <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700">
                                <div>₹{{ number_format($p->selling_price, 2) }}</div>
                                @if($p->hasBargainLimit())
                                    <div class="text-[10px] font-normal text-amber-700">
                                        Min: ₹{{ number_format($p->min_selling_price, 2) }} (Off ≤ ₹{{ number_format($p->maxBargainDiscount(), 2) }})
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right font-mono text-slate-400">
                                ₹{{ number_format($p->mrp, 2) }}
                            </td>
                            <td class="px-3 py-2 text-center font-mono">
                                <span class="px-2 py-0.5 rounded font-bold {{ $p->isLowStock() ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-800' }}">
                                    {{ (float)$p->current_stock }} {{ $p->unit }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-center font-mono text-slate-500">
                                {{ (float)$p->gst_rate }}%
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold {{ $p->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $p->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <a href="{{ route('products.label', $p->id) }}" target="_blank" class="text-slate-600 hover:underline font-medium mr-2">Label</a>
                                <a href="{{ route('products.edit', $p->id) }}" class="text-blue-700 hover:underline font-medium">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 text-center text-slate-400">No products found matching criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="p-3 border-t border-slate-200 bg-slate-50">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
