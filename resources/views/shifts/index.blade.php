@extends('layouts.app', ['header' => 'Cash Drawer & Shift Closing (Galla Tally)'])

@section('content')
<div class="space-y-4">
    <!-- Active Shift Card -->
    @if($openShift && $liveStats)
        <div class="bg-white p-4 sm:p-5 rounded border border-emerald-200 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <span class="inline-block px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-[10px] font-bold uppercase tracking-wider">Shift Open</span>
                    <h3 class="text-sm font-bold text-slate-900 mt-1">
                        Opened {{ $openShift->opened_at->format('d M Y, h:i A') }} &bull; {{ $openShift->user->name }}
                    </h3>
                </div>
                <div class="text-right">
                    <div class="text-[11px] text-slate-500">Expected Cash in Galla</div>
                    <div class="text-2xl font-extrabold font-mono text-emerald-700">₹{{ number_format($liveStats['expected_cash'], 2) }}</div>
                </div>
            </div>

            <!-- Live Breakdown Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 text-xs">
                <div class="p-2.5 bg-slate-50 border border-slate-200 rounded">
                    <div class="text-[10px] text-slate-500 uppercase">Opening Cash</div>
                    <div class="font-mono font-bold text-slate-900 mt-0.5">₹{{ number_format($openShift->opening_cash, 2) }}</div>
                </div>
                <div class="p-2.5 bg-emerald-50/60 border border-emerald-200 rounded">
                    <div class="text-[10px] text-emerald-700 uppercase">+ Cash Sales</div>
                    <div class="font-mono font-bold text-emerald-800 mt-0.5">₹{{ number_format($liveStats['cash_sales'], 2) }}</div>
                </div>
                <div class="p-2.5 bg-emerald-50/60 border border-emerald-200 rounded">
                    <div class="text-[10px] text-emerald-700 uppercase">+ Udhaar Cash</div>
                    <div class="font-mono font-bold text-emerald-800 mt-0.5">₹{{ number_format($liveStats['udhaar_cash_collected'], 2) }}</div>
                </div>
                <div class="p-2.5 bg-rose-50/60 border border-rose-200 rounded">
                    <div class="text-[10px] text-rose-700 uppercase">- Cash Expenses</div>
                    <div class="font-mono font-bold text-rose-700 mt-0.5">₹{{ number_format($liveStats['cash_expenses'], 2) }}</div>
                </div>
                <div class="p-2.5 bg-rose-50/60 border border-rose-200 rounded">
                    <div class="text-[10px] text-rose-700 uppercase">- Cash Refunds</div>
                    <div class="font-mono font-bold text-rose-700 mt-0.5">₹{{ number_format($liveStats['cash_refunds'], 2) }}</div>
                </div>
                <div class="p-2.5 bg-indigo-50/60 border border-indigo-200 rounded">
                    <div class="text-[10px] text-indigo-700 uppercase">UPI Collected</div>
                    <div class="font-mono font-bold text-indigo-800 mt-0.5">₹{{ number_format($liveStats['upi_total'], 2) }}</div>
                </div>
            </div>

            <!-- Close Shift Form -->
            <form action="{{ route('shifts.close', $openShift->id) }}" method="POST" class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end text-xs">
                @csrf
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Actual Cash Counted in Drawer (₹) *</label>
                    <input type="number" step="0.5" min="0" inputmode="decimal" name="actual_cash" required value="{{ $liveStats['expected_cash'] }}"
                           class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono font-bold text-slate-900">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Closing Notes (optional)</label>
                    <input type="text" name="notes" placeholder="e.g. All tallied, ₹500 notes x4..."
                           class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                </div>
                <div>
                    <button type="submit" class="w-full py-2 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded font-bold shadow-sm">
                        Close Shift &amp; Save Tally
                    </button>
                </div>
            </form>
        </div>
    @else
        <!-- Open New Shift Card -->
        <div class="bg-white p-4 sm:p-5 rounded border border-slate-200 shadow-sm text-xs">
            <h3 class="text-sm font-bold text-slate-900 uppercase">Open Daily Cash Shift</h3>
            <p class="text-xs text-slate-500 mt-0.5 mb-3">Enter morning opening cash in your drawer to start tracking Galla tally.</p>

            <form action="{{ route('shifts.open') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Opening Cash in Drawer (₹) *</label>
                    <input type="number" step="1" min="0" inputmode="decimal" name="opening_cash" value="0" required
                           class="w-full px-2.5 py-1.5 border border-slate-300 rounded font-mono font-bold text-emerald-700">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Notes (optional)</label>
                    <input type="text" name="notes" placeholder="Morning shift"
                           class="w-full px-2.5 py-1.5 border border-slate-300 rounded">
                </div>
                <div>
                    <button type="submit" class="w-full py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold shadow-sm">
                        Start Shift
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Shift History Table -->
    <div class="bg-white rounded border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 border-b border-slate-200 bg-slate-50/50">
            <h4 class="text-xs font-bold text-slate-900 uppercase">Shift History &amp; Galla Audit</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 font-semibold">Cashier</th>
                        <th class="px-3 py-2.5 font-semibold">Opened / Closed</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Opening</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Cash In</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Cash Out</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Expected</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Actual</th>
                        <th class="px-3 py-2.5 font-semibold text-right">Diff</th>
                        <th class="px-3 py-2.5 font-semibold text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shifts as $s)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $s->user?->name ?? '-' }}</td>
                            <td class="px-3 py-2 font-mono text-[11px] text-slate-600">
                                <div>{{ $s->opened_at->format('d M, h:i A') }}</div>
                                @if($s->closed_at)
                                    <div class="text-slate-400">to {{ $s->closed_at->format('d M, h:i A') }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right font-mono">₹{{ number_format($s->opening_cash, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono text-emerald-700">₹{{ number_format((float)$s->cash_sales + (float)$s->udhaar_cash_collected, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono text-rose-700">₹{{ number_format((float)$s->cash_expenses + (float)$s->cash_refunds, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono font-bold">₹{{ number_format($s->expected_cash, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono font-bold">
                                {{ $s->actual_cash !== null ? '₹' . number_format($s->actual_cash, 2) : '-' }}
                            </td>
                            <td class="px-3 py-2 text-right font-mono font-bold {{ ($s->difference ?? 0) < 0 ? 'text-red-600' : (($s->difference ?? 0) > 0 ? 'text-blue-600' : 'text-emerald-700') }}">
                                @if($s->difference !== null)
                                    {{ $s->difference > 0 ? '+' : '' }}₹{{ number_format($s->difference, 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase {{ $s->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $s->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400">No shifts recorded yet. Open your first shift above!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($shifts->hasPages())
            <div class="p-3 border-t border-slate-200 bg-slate-50">
                {{ $shifts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
