<div class="lg:h-[calc(100dvh-80px)] flex flex-col gap-3 min-w-0 max-w-full" x-data="{ quickAddCustomer: false }">
    <!-- Top Messages -->
    @if (session('pos_error'))
        <div class="p-2.5 bg-red-50 border border-red-200 text-red-800 rounded text-xs flex items-center justify-between">
            <span class="flex items-center gap-1.5 font-medium">
                <svg class="w-4 h-4 text-red-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                {{ session('pos_error') }}
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-800 text-sm">&times;</button>
        </div>
    @endif

    @if (session('pos_success'))
        <div class="p-2.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded text-xs flex items-center justify-between">
            <span class="flex items-center gap-1.5 font-medium">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                {{ session('pos_success') }}
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 text-sm">&times;</button>
        </div>
    @endif

    <!-- Held Bills Quick Banner if any -->
    @if(count($heldBills) > 0)
        <div class="bg-amber-50 border border-amber-200 rounded px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900">
            <div class="flex items-center gap-2">
                <span class="font-bold uppercase text-[10px] bg-amber-200 px-1.5 py-0.5 rounded">Held Bills ({{ count($heldBills) }})</span>
                <span class="hidden sm:inline">You have parked bills waiting to be resumed.</span>
            </div>
            <div class="flex items-center gap-1.5 overflow-x-auto max-w-full">
                @foreach($heldBills as $hb)
                    <div class="inline-flex items-center gap-1 bg-white border border-amber-300 rounded px-2 py-1 text-xs shadow-xs shrink-0">
                        <span class="font-semibold">{{ $hb['time'] }} (₹{{ number_format($hb['total'], 0) }})</span>
                        <button wire:click="resumeBill('{{ $hb['id'] }}')" class="text-emerald-700 hover:underline font-bold text-[11px] ml-1">Resume</button>
                        <button wire:click="cancelHeldBill('{{ $hb['id'] }}')" class="text-red-500 hover:text-red-700 text-xs ml-1">&times;</button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Main Two-Column POS Layout -->
    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-3 min-h-0 min-w-0">
        <!-- LEFT COLUMN: Barcode Search & Cart (Col 7) -->
        <div class="lg:col-span-7 min-w-0 flex flex-col bg-white border border-slate-200 rounded shadow-sm overflow-visible lg:overflow-hidden min-h-0">
            <!-- Search & Barcode Scan Bar -->
            <div class="p-2.5 sm:p-3 border-b border-slate-200 bg-slate-50/50">
                <form wire:submit.prevent="barcodeScan" class="relative">
                    <div class="flex items-center gap-1.5">
                        <div class="relative flex-1 min-w-0">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                            </span>
                            <input type="text"
                                   wire:model.live.debounce.150ms="search"
                                   placeholder="Scan barcode or search item..."
                                   id="posSearchInput"
                                   autofocus
                                   autocomplete="off"
                                   class="w-full pl-9 pr-16 py-2.5 sm:py-2 border border-slate-300 rounded text-xs font-medium focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 bg-white shadow-xs">
                            <button type="submit"
                                    class="absolute right-1 top-1/2 -translate-y-1/2 px-2.5 py-1.5 sm:py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs sm:text-[11px] font-semibold transition-colors">
                                Add
                            </button>
                        </div>
                        <button type="button"
                                onclick="openPosCameraScanner()"
                                title="Scan Barcode with Phone Camera"
                                aria-label="Scan Barcode with Phone Camera"
                                class="shrink-0 px-3 py-2.5 sm:py-2 bg-slate-800 hover:bg-slate-900 active:bg-slate-700 text-white rounded text-xs font-semibold flex items-center gap-1.5 shadow-xs transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span class="hidden sm:inline">Scan</span>
                        </button>
                    </div>

                    <!-- Live search dropdown results -->
                    @if(count($products) > 0)
                        <div class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded shadow-lg z-30 max-h-56 overflow-y-auto divide-y divide-slate-100">
                            @foreach($products as $p)
                                <div wire:click="addProductToCart({{ $p->id }})"
                                     class="p-2 hover:bg-emerald-50 cursor-pointer flex items-center justify-between text-xs transition-colors">
                                    <div class="overflow-hidden">
                                        <p class="font-bold text-slate-800 truncate">{{ $p->name }}</p>
                                        <p class="text-[10px] text-slate-400 font-mono">
                                            SKU: {{ $p->sku }} &bull; Barcode: {{ $p->barcode }} &bull; Stock: <span class="{{ $p->current_stock <= $p->min_stock_alert ? 'text-amber-600 font-bold' : 'text-slate-600' }}">{{ $p->current_stock }} {{ $p->unit }}</span>
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-mono font-bold text-emerald-700">₹{{ number_format($p->selling_price, 2) }}</span>
                                        @if($p->hasBargainLimit())
                                            <span class="block text-[10px] text-amber-700 font-mono">Min: ₹{{ number_format($p->min_selling_price, 2) }} (Off ≤ ₹{{ number_format($p->maxBargainDiscount(), 0) }})</span>
                                        @endif
                                        <span class="block text-[10px] text-slate-400 line-through">₹{{ number_format($p->mrp, 2) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif(preg_match('/^[0-9]{6,18}$/', trim($search)))
                        <div class="absolute left-0 right-0 top-full mt-1 bg-white border border-emerald-200 rounded shadow-lg z-30 p-2">
                            <button type="button"
                                    wire:click="barcodeScan"
                                    class="w-full text-left px-2.5 py-2 rounded bg-emerald-50 hover:bg-emerald-100 text-xs text-emerald-900 flex items-center justify-between gap-2">
                                <span>New barcode <strong class="font-mono">{{ trim($search) }}</strong> — Auto Lookup &amp; Quick Add</span>
                                <span class="shrink-0 px-2 py-0.5 bg-emerald-600 text-white rounded text-[11px] font-semibold">Lookup</span>
                            </button>
                        </div>
                    @endif
                </form>

                <!-- Quick Tap Loose / Favorite Items Bar -->
                @if(count($quickProducts) > 0)
                    <div class="mt-2 flex items-center gap-1.5 overflow-x-auto pb-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 shrink-0">Quick:</span>
                        @foreach($quickProducts as $qp)
                            <button type="button" wire:click="addProductToCart({{ $qp->id }})"
                                    class="shrink-0 px-2 py-1 rounded border border-slate-200 bg-white hover:bg-emerald-50 hover:border-emerald-300 text-[11px] font-medium text-slate-700 transition-colors flex items-center gap-1">
                                <span class="truncate max-w-[120px]">{{ $qp->name }}</span>
                                <span class="font-mono font-bold text-emerald-700">₹{{ number_format($qp->selling_price, 0) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Cart Items: Mobile Cards (< md) + Desktop Table (>= md) -->
            <div class="flex-1 lg:overflow-y-auto min-h-0">
                <!-- Mobile Cart Cards (Android & iOS friendly) -->
                <div class="md:hidden divide-y divide-slate-100">
                    @forelse($cart as $index => $item)
                        @php
                            $minBargainPrice = $item['min_selling_price'] ?? null;
                            $baseUnitPrice = (float) ($item['base_selling_price'] ?? $item['unit_price']);
                            $itemQty = max(0.001, (float) $item['quantity']);
                            $effectiveUnitPrice = (float) $item['unit_price'] - ((float) $item['discount'] / $itemQty);
                            $maxUnitOff = $minBargainPrice !== null ? max(0, round($baseUnitPrice - (float) $minBargainPrice, 2)) : 0;
                            $remainingUnitOff = $minBargainPrice !== null ? max(0, round($effectiveUnitPrice - (float) $minBargainPrice, 2)) : 0;
                        @endphp
                        <div wire:key="mobile-cart-card-{{ $item['product_id'] }}-{{ $index }}" class="p-3 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 text-sm leading-snug">{{ $item['name'] }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                        Stock: <span class="{{ $item['quantity'] > $item['stock'] ? 'text-red-600 font-bold' : '' }}">{{ $item['stock'] }} {{ $item['unit'] }}</span>
                                        @if($item['quantity'] > $item['stock'])
                                            <span class="ml-1 px-1 py-0.2 rounded bg-red-100 text-red-700 font-sans font-semibold text-[10px]">Low Stock</span>
                                        @endif
                                        @if($item['tax_rate'] > 0)
                                            &bull; GST {{ $item['tax_rate'] }}%
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-mono font-extrabold text-sm text-emerald-700">₹{{ number_format($item['total_price'], 2) }}</span>
                                    <button type="button" wire:click="removeFromCart({{ $index }})"
                                            aria-label="Remove item"
                                            class="p-1.5 text-slate-400 hover:text-red-600 active:bg-red-50 rounded">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </div>

                            @if($minBargainPrice !== null)
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                    <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-mono font-semibold">
                                        Min ₹{{ number_format($minBargainPrice, 2) }} &bull; Max off ₹{{ number_format($maxUnitOff, 2) }}
                                    </span>
                                    @if($remainingUnitOff <= 0.01)
                                        <span class="px-2 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 font-semibold">Last Price</span>
                                    @else
                                        <span class="text-slate-500 font-mono">Left: ₹{{ number_format($remainingUnitOff, 2) }}</span>
                                    @endif
                                </div>
                                @if($maxUnitOff > 0)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach([10, 20, 50] as $quickOff)
                                            @if($quickOff < $maxUnitOff)
                                                <button type="button" wire:click="applyBargainOff({{ $index }}, {{ $quickOff }})"
                                                        class="px-2.5 py-1 rounded border border-slate-200 bg-white active:bg-emerald-50 text-slate-700 font-mono text-xs font-medium">
                                                    -₹{{ $quickOff }}
                                                </button>
                                            @endif
                                        @endforeach
                                        <button type="button" wire:click="applyBargainOff({{ $index }}, {{ $maxUnitOff }})"
                                                class="px-2.5 py-1 rounded border border-amber-300 bg-amber-50 active:bg-amber-100 text-amber-900 font-mono text-xs font-semibold">
                                            Last ₹{{ number_format($minBargainPrice, 0) }}
                                        </button>
                                        @if((float) $item['unit_price'] < $baseUnitPrice || (float) $item['discount'] > 0)
                                            <button type="button" wire:click="applyBargainOff({{ $index }}, 0)"
                                                    class="px-2.5 py-1 rounded border border-slate-200 bg-slate-50 text-slate-600 text-xs">
                                                Reset
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            @endif

                            <div class="grid grid-cols-12 gap-2 items-end">
                                <div class="col-span-4">
                                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Price (₹)</label>
                                    <input type="number" step="0.5" inputmode="decimal"
                                           @if($minBargainPrice !== null) min="{{ $minBargainPrice }}" @else min="0" @endif
                                           wire:key="m-cart-price-{{ $index }}-{{ $item['unit_price'] }}"
                                           wire:change="updateItemPrice({{ $index }}, $event.target.value)"
                                           value="{{ $item['unit_price'] }}"
                                           class="w-full px-2 py-1.5 text-center font-mono border border-slate-300 rounded text-sm focus:ring-1 focus:ring-emerald-500">
                                </div>
                                <div class="col-span-5">
                                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Qty ({{ $item['unit'] }})</label>
                                    <div class="flex items-center border border-slate-300 rounded bg-white overflow-hidden">
                                        <button type="button" wire:click="updateQuantity({{ $index }}, {{ max(0, $item['quantity'] - 1) }})"
                                                class="px-2.5 py-1.5 text-slate-700 active:bg-slate-100 font-bold text-sm">-</button>
                                        <input type="number" step="0.05" min="0.05" inputmode="decimal"
                                               wire:change="updateQuantity({{ $index }}, $event.target.value)"
                                               value="{{ $item['quantity'] }}"
                                               class="w-full min-w-0 px-1 py-1.5 text-center font-mono font-bold text-slate-800 text-sm border-x border-slate-200 focus:outline-none">
                                        <button type="button" wire:click="updateQuantity({{ $index }}, {{ $item['quantity'] + 1 }})"
                                                class="px-2.5 py-1.5 text-slate-700 active:bg-slate-100 font-bold text-sm">+</button>
                                    </div>
                                </div>
                                <div class="col-span-3">
                                    <label class="block text-[10px] font-medium text-slate-500 mb-0.5">Disc (₹)</label>
                                    <input type="number" step="1" min="0" inputmode="decimal"
                                           wire:key="m-cart-disc-{{ $index }}-{{ $item['discount'] }}"
                                           wire:change="updateItemDiscount({{ $index }}, $event.target.value)"
                                           value="{{ $item['discount'] }}"
                                           class="w-full px-1.5 py-1.5 text-center font-mono border border-slate-300 rounded text-sm focus:ring-1 focus:ring-emerald-500">
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-slate-400 px-4">
                            <p class="font-medium text-slate-600 text-sm">Cart is empty</p>
                            <p class="text-xs text-slate-400 mt-0.5">Search product above to start billing</p>
                        </div>
                    @endforelse
                </div>

                <!-- Desktop Cart Table (>= md) -->
                <table class="hidden md:table w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-600 sticky top-0 border-b border-slate-200 z-10">
                        <tr>
                            <th class="px-3 py-2 font-semibold">#</th>
                            <th class="px-3 py-2 font-semibold">Item & Details</th>
                            <th class="px-3 py-2 font-semibold text-center w-24">Price</th>
                            <th class="px-3 py-2 font-semibold text-center w-28">Quantity</th>
                            <th class="px-3 py-2 font-semibold text-center w-16">Disc</th>
                            <th class="px-3 py-2 font-semibold text-right w-20">Total</th>
                            <th class="px-2 py-2 text-center w-8"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($cart as $index => $item)
                            @php
                                $minBargainPrice = $item['min_selling_price'] ?? null;
                                $baseUnitPrice = (float) ($item['base_selling_price'] ?? $item['unit_price']);
                                $itemQty = max(0.001, (float) $item['quantity']);
                                $effectiveUnitPrice = (float) $item['unit_price'] - ((float) $item['discount'] / $itemQty);
                                $maxUnitOff = $minBargainPrice !== null ? max(0, round($baseUnitPrice - (float) $minBargainPrice, 2)) : 0;
                                $remainingUnitOff = $minBargainPrice !== null ? max(0, round($effectiveUnitPrice - (float) $minBargainPrice, 2)) : 0;
                            @endphp
                            <tr wire:key="cart-row-{{ $item['product_id'] }}-{{ $index }}" class="hover:bg-slate-50/70">
                                <td class="px-3 py-2 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-bold text-slate-900 leading-tight">{{ $item['name'] }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                        {{ $item['barcode'] ?: $item['sku'] }} &bull; Stock: {{ $item['stock'] }} {{ $item['unit'] }}
                                        @if($item['tax_rate'] > 0)
                                            &bull; GST {{ $item['tax_rate'] }}%
                                        @endif
                                    </div>
                                    @if($minBargainPrice !== null)
                                        <div class="mt-1 flex flex-wrap items-center gap-1 text-[10px]">
                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-mono font-semibold">
                                                Min ₹{{ number_format($minBargainPrice, 2) }} &bull; Max off ₹{{ number_format($maxUnitOff, 2) }}
                                            </span>
                                            @if($remainingUnitOff <= 0.01)
                                                <span class="px-1.5 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 font-semibold">Last Price</span>
                                            @else
                                                <span class="text-slate-500 font-mono">Left: ₹{{ number_format($remainingUnitOff, 2) }}</span>
                                            @endif
                                            @if($maxUnitOff > 0)
                                                @foreach([10, 20, 50] as $quickOff)
                                                    @if($quickOff < $maxUnitOff)
                                                        <button type="button" wire:click="applyBargainOff({{ $index }}, {{ $quickOff }})"
                                                                class="px-1.5 py-0.5 rounded border border-slate-200 bg-white hover:bg-emerald-50 text-slate-700 font-mono">
                                                            -₹{{ $quickOff }}
                                                        </button>
                                                    @endif
                                                @endforeach
                                                <button type="button" wire:click="applyBargainOff({{ $index }}, {{ $maxUnitOff }})"
                                                        class="px-1.5 py-0.5 rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 font-mono font-semibold">
                                                    Last ₹{{ number_format($minBargainPrice, 0) }}
                                                </button>
                                                @if((float) $item['unit_price'] < $baseUnitPrice || (float) $item['discount'] > 0)
                                                    <button type="button" wire:click="applyBargainOff({{ $index }}, 0)"
                                                            class="px-1.5 py-0.5 rounded border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600">
                                                        Reset
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <input type="number" step="0.5"
                                           @if($minBargainPrice !== null) min="{{ $minBargainPrice }}" @else min="0" @endif
                                           wire:key="cart-price-{{ $index }}-{{ $item['unit_price'] }}"
                                           wire:change="updateItemPrice({{ $index }}, $event.target.value)"
                                           value="{{ $item['unit_price'] }}"
                                           class="w-20 px-1 py-1 text-center font-mono border border-slate-200 rounded text-xs focus:ring-1 focus:ring-emerald-500">
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <div class="inline-flex items-center border border-slate-200 rounded bg-white overflow-hidden shadow-xs">
                                        <button type="button" wire:click="updateQuantity({{ $index }}, {{ max(0, $item['quantity'] - 1) }})"
                                                class="px-2 py-1 text-slate-600 hover:bg-slate-100 font-bold text-xs">-</button>
                                        <input type="number" step="0.05" min="0.05"
                                               wire:change="updateQuantity({{ $index }}, $event.target.value)"
                                               value="{{ $item['quantity'] }}"
                                               class="w-14 px-1 py-1 text-center font-mono font-bold text-slate-800 text-xs border-x border-slate-200 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        <button type="button" wire:click="updateQuantity({{ $index }}, {{ $item['quantity'] + 1 }})"
                                                class="px-2 py-1 text-slate-600 hover:bg-slate-100 font-bold text-xs">+</button>
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <input type="number" step="1" min="0"
                                           wire:key="cart-disc-{{ $index }}-{{ $item['discount'] }}"
                                           wire:change="updateItemDiscount({{ $index }}, $event.target.value)"
                                           value="{{ $item['discount'] }}"
                                           class="w-14 px-1 py-1 text-center font-mono border border-slate-200 rounded text-xs focus:ring-1 focus:ring-emerald-500">
                                </td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">
                                    ₹{{ number_format($item['total_price'], 2) }}
                                </td>
                                <td class="px-2 py-2 text-center">
                                    <button type="button" wire:click="removeFromCart({{ $index }})"
                                            title="Remove item"
                                            class="text-slate-300 hover:text-red-600 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-16 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                        </div>
                                        <p class="font-medium text-slate-600">Cart is empty</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Scan a product barcode or type the name to add</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Cart Table Footer Summary -->
            <div class="p-2.5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                <div class="flex items-center gap-3 font-medium">
                    <span>Items: <strong class="text-slate-900">{{ count($cart) }}</strong></span>
                    <span>Qty: <strong class="text-slate-900">{{ array_sum(array_column($cart, 'quantity')) }}</strong></span>
                </div>
                <div class="flex items-center gap-3">
                    @if(count($cart) > 0)
                        <button type="button" wire:click="clearCart"
                                wire:confirm="Are you sure you want to clear the entire cart?"
                                class="text-red-600 hover:text-red-800 font-medium text-xs py-1 px-1.5">
                            Clear Cart
                        </button>
                        <a href="#posCheckoutSection"
                           class="lg:hidden px-3 py-1.5 bg-emerald-600 text-white rounded font-semibold text-xs shadow-xs">
                            Pay ₹{{ number_format($this->grandTotal, 0) }} &darr;
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Customer, Payment & Checkout (Col 5) -->
        <div id="posCheckoutSection" class="lg:col-span-5 min-w-0 flex flex-col bg-white border border-slate-200 rounded shadow-sm overflow-visible lg:overflow-hidden min-h-0">
            <div class="p-3 border-b border-slate-200 bg-slate-50/50">
                <!-- Customer Selection -->
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Customer / Khata</label>
                    <button type="button" @click="quickAddCustomer = true" class="text-emerald-700 hover:underline text-[11px] font-semibold flex items-center gap-1">
                        + New Customer
                    </button>
                </div>
                <div class="flex items-center gap-2 min-w-0">
                    <select wire:model.live="customerId"
                            class="w-full min-w-0 flex-1 px-2.5 py-1.5 border border-slate-300 rounded text-xs bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">
                                {{ $c->name }} ({{ $c->mobile }}) {{ $c->current_balance > 0 ? '• Udhaar: ₹' . number_format($c->current_balance, 0) : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Scrollable Billing Details -->
            <div class="flex-1 lg:overflow-y-auto p-3 sm:p-4 space-y-3 min-h-0">
                <!-- Subtotal and Discounts -->
                <div class="space-y-2 text-xs border-b border-slate-100 pb-3">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Items Subtotal:</span>
                        <span class="font-mono font-semibold text-slate-900">₹{{ number_format($this->subtotal, 2) }}</span>
                    </div>

                    <div class="flex items-center justify-between text-slate-600">
                        <span class="flex items-center gap-1">
                            Bill Discount:
                            <select wire:model.live="discountType" class="text-[10px] border border-slate-200 rounded px-1 py-0.5 bg-slate-50">
                                <option value="fixed">₹ (Flat)</option>
                                <option value="percent">% (Pct)</option>
                            </select>
                        </span>
                        <div class="w-24">
                            <input type="number" step="1" min="0" inputmode="decimal" wire:model.live="billDiscount"
                                   class="w-full text-right px-2 py-1 sm:py-0.5 border border-slate-300 rounded text-xs font-mono">
                        </div>
                    </div>

                    @if($this->minAllowedSubtotal > 0)
                        <div class="flex items-center justify-between text-[11px] text-amber-700">
                            <span>Max Bill Bargain Room:</span>
                            <span class="font-mono font-semibold">₹{{ number_format(max(0, $this->subtotal - $this->minAllowedSubtotal), 2) }}</span>
                        </div>
                    @endif

                    @if($this->calculatedDiscount > 0)
                        <div class="flex items-center justify-between text-emerald-700 font-medium">
                            <span>Discount Applied:</span>
                            <span class="font-mono">- ₹{{ number_format($this->calculatedDiscount, 2) }}</span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between text-slate-600">
                        <span>Total GST ({{ $gstMode === 'inclusive' ? 'Included' : 'Added' }}):</span>
                        <span class="font-mono font-medium text-slate-700">₹{{ number_format($this->taxTotal, 2) }}</span>
                    </div>

                    <div class="flex items-center justify-between text-slate-600">
                        <span>Extra / Packaging:</span>
                        <div class="w-24">
                            <input type="number" step="1" min="0" inputmode="decimal" wire:model.live="additionalCharges"
                                   class="w-full text-right px-2 py-1 sm:py-0.5 border border-slate-300 rounded text-xs font-mono">
                        </div>
                    </div>
                </div>

                <!-- Grand Total Display (Big & Compact) -->
                <div class="bg-slate-50 border border-slate-200 rounded p-3 text-center">
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Grand Total (Net Payable)</div>
                    <div class="text-3xl font-extrabold text-emerald-700 font-mono mt-0.5">
                        ₹{{ number_format($this->grandTotal, 2) }}
                    </div>
                </div>

                <!-- Payment Method Selection -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Payment Method
                    </label>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button type="button" wire:click="$set('paymentMethod', 'cash')"
                                class="py-2.5 sm:py-1.5 px-2 rounded text-xs font-semibold border text-center transition-colors {{ $paymentMethod === 'cash' ? 'bg-emerald-600 border-emerald-600 text-white shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                            💵 Cash
                        </button>
                        <button type="button" wire:click="$set('paymentMethod', 'upi')"
                                class="py-2.5 sm:py-1.5 px-2 rounded text-xs font-semibold border text-center transition-colors {{ $paymentMethod === 'upi' ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                            📱 UPI / QR
                        </button>
                        <button type="button" wire:click="$set('paymentMethod', 'credit')"
                                class="py-2.5 sm:py-1.5 px-2 rounded text-xs font-semibold border text-center transition-colors {{ $paymentMethod === 'credit' ? 'bg-red-600 border-red-600 text-white shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                            📒 Udhaar
                        </button>
                        <button type="button" wire:click="$set('paymentMethod', 'card')"
                                class="py-2.5 sm:py-1.5 px-2 rounded text-xs font-semibold border text-center transition-colors {{ $paymentMethod === 'card' ? 'bg-blue-600 border-blue-600 text-white shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                            💳 Card
                        </button>
                        <button type="button" wire:click="$set('paymentMethod', 'bank')"
                                class="py-2.5 sm:py-1.5 px-2 rounded text-xs font-semibold border text-center transition-colors {{ $paymentMethod === 'bank' ? 'bg-cyan-600 border-cyan-600 text-white shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                            🏦 Bank
                        </button>
                        <button type="button" wire:click="$set('paymentMethod', 'split')"
                                class="py-2.5 sm:py-1.5 px-2 rounded text-xs font-semibold border text-center transition-colors {{ $paymentMethod === 'split' ? 'bg-amber-600 border-amber-600 text-white shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                            ⚖️ Split
                        </button>
                    </div>
                </div>

                <!-- If Split Payment: Inputs for each -->
                @if($paymentMethod === 'split')
                    <div class="bg-amber-50/60 border border-amber-200 rounded p-2.5 space-y-1.5 text-xs">
                        <div class="text-[10px] font-bold text-amber-900 uppercase">Split Amounts Breakdown</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-[10px] text-slate-600">Cash ₹</label>
                                <input type="number" step="1" inputmode="decimal" wire:model.live="splitCash" class="w-full px-2 py-1 border border-slate-300 rounded font-mono text-xs">
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-600">UPI ₹</label>
                                <input type="number" step="1" inputmode="decimal" wire:model.live="splitUpi" class="w-full px-2 py-1 border border-slate-300 rounded font-mono text-xs">
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-600">Card ₹</label>
                                <input type="number" step="1" inputmode="decimal" wire:model.live="splitCard" class="w-full px-2 py-1 border border-slate-300 rounded font-mono text-xs">
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-600">Balance as Udhaar ₹</label>
                                <div class="px-2 py-1 bg-white border border-slate-200 rounded font-mono text-xs font-bold text-red-600">
                                    ₹{{ number_format(max(0, $this->grandTotal - ((float)$splitCash + (float)$splitUpi + (float)$splitCard)), 2) }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Dynamic UPI Payment QR Code -->
                @php
                    $upiPayAmount = $paymentMethod === 'upi' ? $this->grandTotal : ($paymentMethod === 'split' ? (float) $splitUpi : 0);
                @endphp
                @if(($paymentMethod === 'upi' || ($paymentMethod === 'split' && $upiPayAmount > 0)) && $upiPayAmount > 0)
                    @if(!empty($shopUpiId))
                        @php
                            $upiUri = 'upi://pay?pa=' . rawurlencode($shopUpiId) . '&pn=' . rawurlencode($shopName) . '&am=' . number_format($upiPayAmount, 2, '.', '') . '&cu=INR&tn=' . rawurlencode('Kirana Bill');
                        @endphp
                        <div wire:key="upi-qr-{{ md5($upiUri) }}"
                             x-data="{
                                init() {
                                    if (!window.qrcode) return;
                                    const qr = window.qrcode(0, 'M');
                                    qr.addData(@js($upiUri));
                                    qr.make();
                                    this.$refs.qrBox.innerHTML = qr.createSvgTag(4, 2);
                                }
                             }"
                             class="bg-indigo-50/70 border border-indigo-200 rounded p-3 text-center space-y-1.5">
                            <div class="text-[10px] font-bold text-indigo-900 uppercase tracking-wider">Scan & Pay via UPI (GPay / PhonePe / Paytm)</div>
                            <div x-ref="qrBox" class="bg-white p-1.5 rounded border border-indigo-200 inline-block"></div>
                            <div class="text-xs font-mono font-bold text-indigo-800">₹{{ number_format($upiPayAmount, 2) }} &bull; {{ $shopUpiId }}</div>
                        </div>
                    @else
                        <div class="bg-indigo-50/60 border border-indigo-200 rounded p-2.5 text-[11px] text-indigo-800 text-center">
                            Tip: Add your <strong>Shop UPI ID</strong> in <a href="{{ route('settings.index') }}" class="underline font-semibold">Shop Settings</a> to show instant payment QR here.
                        </div>
                    @endif
                @endif

                <!-- Cash Tender & Change Return (for Cash payments) -->
                @if($paymentMethod === 'cash')
                    <div class="bg-slate-50 border border-slate-200 rounded p-2.5 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <label class="font-medium text-slate-700">Cash Received ₹:</label>
                            <input type="number" step="1" inputmode="decimal" wire:model.live="paidAmount"
                                   class="w-28 text-right px-2 py-1.5 sm:py-1 border border-slate-300 rounded font-mono font-bold text-xs">
                        </div>

                        <!-- Quick Cash Note Pills -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @foreach([100, 200, 500, 1000, 2000] as $note)
                                <button type="button" wire:click="$set('paidAmount', {{ $note }})"
                                        class="px-2.5 py-1.5 sm:px-2 sm:py-0.5 bg-white hover:bg-slate-100 border border-slate-200 rounded text-xs sm:text-[11px] font-mono text-slate-700">
                                    +₹{{ $note }}
                                </button>
                            @endforeach
                            <button type="button" wire:click="$set('paidAmount', {{ $this->grandTotal }})"
                                    class="px-2.5 py-1.5 sm:px-2 sm:py-0.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-800 rounded text-xs sm:text-[11px] font-semibold">
                                Exact
                            </button>
                        </div>

                        <!-- Return Change Calculator -->
                        @if((float) $paidAmount > $this->grandTotal)
                            <div class="flex items-center justify-between pt-1 border-t border-slate-200 text-xs">
                                <span class="text-slate-600 font-medium">Return Change:</span>
                                <span class="font-mono font-extrabold text-blue-700 text-sm">
                                    ₹{{ number_format((float) $paidAmount - $this->grandTotal, 2) }}
                                </span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Bottom Checkout Actions -->
            <div class="p-3 border-t border-slate-200 bg-slate-50 flex items-center gap-2">
                <button type="button" wire:click="holdBill"
                        title="Park this bill and start another"
                        class="px-3.5 py-3 sm:py-2 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs font-semibold transition-colors flex items-center gap-1 shadow-xs">
                    Hold
                </button>

                <button type="button" wire:click="completeSale"
                        class="flex-1 py-3 sm:py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-bold transition-all shadow-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                    Complete & Print Bill (F9)
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Customer Creation Modal -->
    <div x-show="quickAddCustomer"
         x-cloak
         class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-sm w-full p-4 border border-slate-200" @click.away="quickAddCustomer = false">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <h4 class="text-xs font-bold text-slate-900 uppercase">Quick Add Customer</h4>
                <button type="button" @click="quickAddCustomer = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form wire:submit.prevent="quickCreateCustomer" class="space-y-3 mt-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Customer Name *</label>
                    <input type="text" wire:model="newCustomerName" required
                           class="w-full px-2.5 py-1.5 border border-slate-300 rounded text-xs focus:ring-1 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Mobile Number *</label>
                    <input type="tel" wire:model="newCustomerMobile" required
                           class="w-full px-2.5 py-1.5 border border-slate-300 rounded text-xs focus:ring-1 focus:ring-emerald-500">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="quickAddCustomer = false" class="px-3 py-1.5 border border-slate-200 text-slate-600 rounded text-xs">Cancel</button>
                    <button type="submit" @click="quickAddCustomer = false" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold">Save Customer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Quick Add Scanned Product Modal -->
    @if($showQuickProductModal)
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-3">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-4 border border-slate-200 space-y-3">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 uppercase">Quick Add Scanned Product</h4>
                        <p class="text-[11px] text-emerald-700 font-medium mt-0.5">{{ $quickProductSourceHint }}</p>
                    </div>
                    <button type="button" wire:click="closeQuickProductModal" class="text-slate-400 hover:text-slate-600 text-base font-bold">&times;</button>
                </div>

                <form wire:submit.prevent="saveQuickScannedProduct" class="space-y-2.5 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Barcode *</label>
                        <input type="text" wire:model="quickProductBarcode" readonly
                               class="w-full px-2.5 py-1.5 border border-slate-200 bg-slate-50 rounded font-mono text-slate-700">
                        @error('quickProductBarcode') <span class="text-[10px] text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Product Name *</label>
                        <input type="text" wire:model="quickProductName" required placeholder="e.g. Maggi Tomato Sauce 200g"
                               class="w-full px-2.5 py-1.5 border border-slate-300 rounded focus:ring-1 focus:ring-emerald-500">
                        @error('quickProductName') <span class="text-[10px] text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Category</label>
                            <select wire:model="quickProductCategoryId" class="w-full px-2 py-1.5 border border-slate-300 rounded bg-white">
                                <option value="">-- Category --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Brand</label>
                            <select wire:model="quickProductBrandId" class="w-full px-2 py-1.5 border border-slate-300 rounded bg-white">
                                <option value="">-- Brand --</option>
                                @foreach($brands as $br)
                                    <option value="{{ $br->id }}">{{ $br->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Unit *</label>
                            <select wire:model="quickProductUnit" class="w-full px-2 py-1.5 border border-slate-300 rounded bg-white">
                                <option value="pc">Piece (pc)</option>
                                <option value="pkt">Packet (pkt)</option>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="g">Gram (g)</option>
                                <option value="l">Litre (l)</option>
                                <option value="ml">Millilitre (ml)</option>
                                <option value="box">Box (box)</option>
                                <option value="dz">Dozen (dz)</option>
                                <option value="bdl">Bundle (bdl)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Selling Price (₹) *</label>
                            <input type="number" step="0.5" min="0.01" wire:model="quickProductSellingPrice" required
                                   class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono font-bold text-emerald-700">
                            @error('quickProductSellingPrice') <span class="text-[10px] text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">MRP (₹) *</label>
                            <input type="number" step="0.5" min="0" wire:model="quickProductMrp" required
                                   class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
                            @error('quickProductMrp') <span class="text-[10px] text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Purchase Cost (₹)</label>
                            <input type="number" step="0.5" min="0" wire:model="quickProductPurchasePrice" required
                                   class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Opening Stock *</label>
                            <input type="number" step="0.05" min="0" wire:model="quickProductOpeningStock" required
                                   class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" wire:click="closeQuickProductModal" class="px-3 py-1.5 border border-slate-200 text-slate-600 rounded text-xs">Cancel</button>
                        <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-bold">
                            Save &amp; Add to Bill
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Bill Completed & Instant Receipt Modal -->
    @if($showSuccessModal && $lastSaleId)
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-5 border border-slate-200 text-center space-y-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Sale Completed Successfully!</h3>
                    <p class="text-xs text-slate-500 font-mono mt-1">Invoice: <strong>{{ $lastInvoiceNo }}</strong></p>
                </div>

                <!-- Print Options -->
                <div class="grid grid-cols-2 gap-2 pt-2">
                    <a href="{{ route('sales.receipt', ['id' => $lastSaleId, 'format' => 'thermal']) }}"
                       target="_blank"
                       class="py-2.5 px-3 bg-slate-800 hover:bg-slate-900 text-white rounded text-xs font-semibold flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        80mm Thermal Print
                    </a>
                    <a href="{{ route('sales.receipt', ['id' => $lastSaleId, 'format' => 'a4']) }}"
                       target="_blank"
                       class="py-2.5 px-3 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded text-xs font-semibold flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        A4 Standard Invoice
                    </a>
                </div>

                <div class="pt-2">
                    <button type="button" wire:click="closeSuccessModal"
                            class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-bold transition-colors">
                        + Start Next Sale (Enter)
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Phone Camera Barcode Scanner Modal -->
    <div id="posCameraModal" wire:ignore
         class="fixed inset-0 bg-slate-900/75 backdrop-blur-xs hidden items-center justify-center z-50 p-3">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full overflow-hidden border border-slate-200">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <h4 class="text-xs font-bold text-slate-900 uppercase">Scan Product Barcode</h4>
                </div>
                <button type="button" onclick="closePosCameraScanner()" class="px-2 py-1 text-slate-500 hover:text-slate-900 text-base font-bold">&times;</button>
            </div>

            <div class="p-4 space-y-3">
                <div id="posCameraReader" class="w-full rounded overflow-hidden bg-slate-900 min-h-[200px] flex items-center justify-center text-xs text-slate-300">
                    Starting camera...
                </div>

                <div id="posCameraStatus" class="text-xs text-slate-600 text-center"></div>

                <!-- Always-available Camera Photo Scan (works on Android & iOS even over HTTP Wi-Fi) -->
                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <input type="file" id="posBarcodePhotoInput" accept="image/*" capture="environment" class="hidden" onchange="scanBarcodeFromPhoto(this)">
                    <button type="button" onclick="document.getElementById('posBarcodePhotoInput').click()"
                            class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white rounded text-xs font-bold flex items-center justify-center gap-2 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        Take Photo of Barcode (HTTP / iOS / Android)
                    </button>
                    <p class="text-[11px] text-slate-400 text-center">
                        Tip: Live video scan needs HTTPS; "Take Photo of Barcode" works directly on Wi-Fi HTTP.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/qrcode.min.js') }}"></script>
    <script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
    <script>
        let posHtml5Scanner = null;
        let posScannerRunning = false;

        function playScanBeep() {
            try {
                if (navigator.vibrate) navigator.vibrate(80);
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1040, ctx.currentTime);
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.09);
            } catch (e) {}
        }

        function handleDecodedBarcode(decodedText) {
            playScanBeep();
            const statusEl = document.getElementById('posCameraStatus');
            if (statusEl) {
                statusEl.textContent = 'Scanned: ' + decodedText;
                statusEl.className = 'text-xs text-emerald-700 font-bold text-center';
            }
            const modal = document.getElementById('posCameraModal');
            const wireRoot = modal ? modal.closest('[wire\\:id]') : document.querySelector('[wire\\:id]');
            closePosCameraScanner();
            if (wireRoot && window.Livewire) {
                window.Livewire.find(wireRoot.getAttribute('wire:id')).call('scanBarcodeValue', decodedText);
            }
        }

        async function openPosCameraScanner() {
            const modal = document.getElementById('posCameraModal');
            const readerEl = document.getElementById('posCameraReader');
            const statusEl = document.getElementById('posCameraStatus');
            if (!modal || !readerEl) return;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            statusEl.className = 'text-xs text-slate-600 text-center';

            if (!window.Html5Qrcode) {
                readerEl.innerHTML = '<div class="p-4 text-center text-red-300">Scanner script failed to load.</div>';
                return;
            }

            if (!window.isSecureContext) {
                readerEl.innerHTML = '<div class="p-4 text-center text-amber-200 space-y-1"><p class="font-bold">Live camera blocked on HTTP</p><p class="text-[11px] text-slate-300">Tap "Take Photo of Barcode" below to scan with your phone camera over Wi-Fi.</p></div>';
                statusEl.textContent = 'Ready for camera photo scan.';
                return;
            }

            try {
                readerEl.innerHTML = '';
                posHtml5Scanner = new Html5Qrcode('posCameraReader');
                statusEl.textContent = 'Point camera at barcode...';
                await posHtml5Scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 250, height: 140 } },
                    (decodedText) => {
                        handleDecodedBarcode(decodedText);
                    },
                    () => {}
                );
                posScannerRunning = true;
            } catch (err) {
                readerEl.innerHTML = '<div class="p-4 text-center text-amber-200 space-y-1"><p class="font-bold">Live camera unavailable</p><p class="text-[11px] text-slate-300">Allow camera permission or use "Take Photo of Barcode" below.</p></div>';
                statusEl.textContent = (err && err.message) ? err.message : 'Could not start live camera.';
            }
        }

        async function closePosCameraScanner() {
            const modal = document.getElementById('posCameraModal');
            if (posHtml5Scanner && posScannerRunning) {
                try {
                    await posHtml5Scanner.stop();
                    await posHtml5Scanner.clear();
                } catch (e) {}
            }
            posScannerRunning = false;
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        async function scanBarcodeFromPhoto(input) {
            const file = input.files && input.files[0];
            if (!file) return;

            const statusEl = document.getElementById('posCameraStatus');
            statusEl.textContent = 'Reading barcode from photo...';
            statusEl.className = 'text-xs text-slate-700 font-medium text-center';

            try {
                // Use native BarcodeDetector first if available (fast on Android Chrome)
                if ('BarcodeDetector' in window) {
                    const bitmap = await createImageBitmap(file);
                    const detector = new BarcodeDetector({
                        formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf', 'qr_code']
                    });
                    const barcodes = await detector.detect(bitmap);
                    if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                        input.value = '';
                        handleDecodedBarcode(barcodes[0].rawValue);
                        return;
                    }
                }

                // Universal fallback (works on iOS Safari & Android)
                const tempScanner = new Html5Qrcode('posCameraReader');
                const decodedText = await tempScanner.scanFile(file, true);
                input.value = '';
                handleDecodedBarcode(decodedText);
            } catch (err) {
                input.value = '';
                statusEl.textContent = 'Could not detect barcode. Try a clearer, closer photo with good lighting.';
                statusEl.className = 'text-xs text-red-600 font-semibold text-center';
            }
        }
    </script>
</div>
