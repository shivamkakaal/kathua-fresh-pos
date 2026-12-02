<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use App\Models\Expense;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $openShift = CashShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $liveStats = $openShift
            ? $this->computeShiftFigures($openShift->user_id, $openShift->opened_at, now(), (float) $openShift->opening_cash)
            : null;

        $historyQuery = CashShift::with('user')->latest('opened_at');
        if (! $user->isManager()) {
            $historyQuery->where('user_id', $user->id);
        }
        $shifts = $historyQuery->paginate(15);

        return view('shifts.index', compact('openShift', 'liveStats', 'shifts'));
    }

    public function open(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opening_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $existing = CashShift::where('user_id', Auth::id())
            ->where('status', 'open')
            ->first();

        if ($existing) {
            return back()->with('error', 'You already have an open shift. Please close it first.');
        }

        CashShift::create([
            'user_id' => Auth::id(),
            'opened_at' => now(),
            'opening_cash' => (float) $validated['opening_cash'],
            'expected_cash' => (float) $validated['opening_cash'],
            'status' => 'open',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Cash register shift opened successfully.');
    }

    public function close(Request $request, CashShift $shift): RedirectResponse
    {
        $user = Auth::user();
        if ($shift->user_id !== $user->id && ! $user->isManager()) {
            abort(403, 'You cannot close another cashier\'s shift.');
        }

        if ($shift->status !== 'open') {
            return back()->with('error', 'This shift is already closed.');
        }

        $validated = $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $closedAt = now();
        $stats = $this->computeShiftFigures($shift->user_id, $shift->opened_at, $closedAt, (float) $shift->opening_cash);
        $actualCash = round((float) $validated['actual_cash'], 2);
        $difference = round($actualCash - $stats['expected_cash'], 2);

        $shift->update([
            'closed_at' => $closedAt,
            'cash_sales' => $stats['cash_sales'],
            'udhaar_cash_collected' => $stats['udhaar_cash_collected'],
            'cash_expenses' => $stats['cash_expenses'],
            'cash_refunds' => $stats['cash_refunds'],
            'expected_cash' => $stats['expected_cash'],
            'actual_cash' => $actualCash,
            'difference' => $difference,
            'status' => 'closed',
            'notes' => $validated['notes'] ?? $shift->notes,
        ]);

        return back()->with('success', 'Shift closed & Galla tallied successfully.');
    }

    /**
     * @return array{cash_sales: float, udhaar_cash_collected: float, cash_refunds: float, cash_expenses: float, upi_total: float, card_total: float, expected_cash: float}
     */
    private function computeShiftFigures(int $userId, Carbon $from, Carbon $to, float $openingCash): array
    {
        $cashSales = (float) Payment::where('user_id', $userId)
            ->where('type', 'sale_direct')
            ->where('payment_method', 'cash')
            ->whereBetween('payment_date', [$from, $to])
            ->sum('amount');

        $udhaarCash = (float) Payment::where('user_id', $userId)
            ->where('type', 'customer_collection')
            ->where('payment_method', 'cash')
            ->whereBetween('payment_date', [$from, $to])
            ->sum('amount');

        $cashRefunds = (float) Payment::where('user_id', $userId)
            ->where('type', 'sale_refund')
            ->where('payment_method', 'cash')
            ->whereBetween('payment_date', [$from, $to])
            ->sum('amount');

        $cashExpenses = (float) Expense::where('user_id', $userId)
            ->where('payment_method', 'cash')
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $to->toDateString())
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount');

        $upiTotal = (float) Payment::where('user_id', $userId)
            ->whereIn('type', ['sale_direct', 'customer_collection'])
            ->where('payment_method', 'upi')
            ->whereBetween('payment_date', [$from, $to])
            ->sum('amount');

        $cardTotal = (float) Payment::where('user_id', $userId)
            ->whereIn('type', ['sale_direct', 'customer_collection'])
            ->where('payment_method', 'card')
            ->whereBetween('payment_date', [$from, $to])
            ->sum('amount');

        $expectedCash = round($openingCash + $cashSales + $udhaarCash - $cashRefunds - $cashExpenses, 2);

        return [
            'cash_sales' => round($cashSales, 2),
            'udhaar_cash_collected' => round($udhaarCash, 2),
            'cash_refunds' => round($cashRefunds, 2),
            'cash_expenses' => round($cashExpenses, 2),
            'upi_total' => round($upiTotal, 2),
            'card_total' => round($cardTotal, 2),
            'expected_cash' => $expectedCash,
        ];
    }
}
