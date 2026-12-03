<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\Request;

class UdhaarController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::where('current_balance', '>', 0);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderByDesc('current_balance')->paginate(20)->withQueryString();
        $udhaarStats = Customer::where('current_balance', '>', 0)
            ->selectRaw('coalesce(sum(current_balance), 0) as total_udhaar, count(*) as customer_count')
            ->first();
        $totalUdhaar = (float) ($udhaarStats->total_udhaar ?? 0);
        $customerCount = (int) ($udhaarStats->customer_count ?? 0);

        return view('udhaar.index', compact('customers', 'totalUdhaar', 'customerCount'));
    }

    public function statement($id)
    {
        $customer = Customer::with(['ledgers' => function ($q) {
            $q->orderBy('date', 'asc')->orderBy('id', 'asc');
        }])->findOrFail($id);

        return view('udhaar.statement', compact('customer'));
    }

    public function whatsappLink($id)
    {
        $customer = Customer::findOrFail($id);
        $cleanPhone = preg_replace('/[^0-9]/', '', $customer->mobile);
        if (strlen($cleanPhone) === 10) {
            $cleanPhone = '91'.$cleanPhone;
        }

        $template = Setting::get('whatsapp_template', 'Dear {customer_name}, your outstanding udhaar balance at {shop_name} is ₹{balance}. Please pay via UPI or at the shop. Thank you!');
        $shopName = Setting::get('shop_name', 'Kirana Store');

        $message = str_replace(
            ['{customer_name}', '{shop_name}', '{balance}'],
            [$customer->name, $shopName, number_format($customer->current_balance, 2)],
            $template
        );

        $url = 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($message);

        return redirect()->away($url);
    }
}
