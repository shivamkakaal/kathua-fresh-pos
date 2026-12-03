<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with('customer', 'supplier', 'sale', 'expense', 'user');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('date')) {
            $query->whereDate('payment_date', $request->date);
        }

        $payments = $query->latest('payment_date')->paginate(20)->withQueryString();

        // Today's summary
        $today = Carbon::today();
        $todaySummary = Payment::whereDate('payment_date', $today)
            ->selectRaw("
                coalesce(sum(case when payment_method = 'cash' and type in ('sale_direct', 'customer_collection') then amount else 0 end), 0) as cash_in,
                coalesce(sum(case when payment_method = 'upi' and type in ('sale_direct', 'customer_collection') then amount else 0 end), 0) as upi_in,
                coalesce(sum(case when type in ('sale_direct', 'customer_collection') then amount else 0 end), 0) as total_in,
                coalesce(sum(case when type in ('supplier_payout', 'purchase_direct', 'expense_payment', 'sale_refund') then amount else 0 end), 0) as total_out
            ")
            ->first();

        $todayCashIn = (float) ($todaySummary->cash_in ?? 0);
        $todayUpiIn = (float) ($todaySummary->upi_in ?? 0);
        $todayTotalIn = (float) ($todaySummary->total_in ?? 0);
        $todayTotalOut = (float) ($todaySummary->total_out ?? 0);

        return view('payments.index', compact(
            'payments',
            'todayCashIn',
            'todayUpiIn',
            'todayTotalIn',
            'todayTotalOut'
        ));
    }
}
