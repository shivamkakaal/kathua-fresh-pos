<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'shop_name' => Setting::get('shop_name', 'Kirana Super Store'),
            'shop_tagline' => Setting::get('shop_tagline', 'Fresh Groceries'),
            'shop_address' => Setting::get('shop_address', ''),
            'shop_mobile' => Setting::get('shop_mobile', ''),
            'shop_email' => Setting::get('shop_email', ''),
            'shop_gstin' => Setting::get('shop_gstin', ''),
            'shop_upi_id' => Setting::get('shop_upi_id', ''),
            'invoice_prefix' => Setting::get('invoice_prefix', 'KIR-'),
            'invoice_footer' => Setting::get('invoice_footer', 'Thank you for shopping with us!'),
            'currency_symbol' => Setting::get('currency_symbol', '₹'),
            'receipt_format' => Setting::get('receipt_format', 'thermal'),
            'gst_mode' => Setting::get('gst_mode', 'exclusive'),
            'allow_negative_stock' => Setting::get('allow_negative_stock', '0'),
            'low_stock_threshold' => Setting::get('low_stock_threshold', '10'),
            'whatsapp_template' => Setting::get('whatsapp_template', 'Dear {customer_name}, your outstanding udhaar balance at {shop_name} is ₹{balance}. Please pay via UPI or at the shop. Thank you!'),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $fields = [
            'shop_name', 'shop_tagline', 'shop_address', 'shop_mobile',
            'shop_email', 'shop_gstin', 'shop_upi_id', 'invoice_prefix', 'invoice_footer',
            'currency_symbol', 'receipt_format', 'gst_mode', 'allow_negative_stock',
            'low_stock_threshold', 'whatsapp_template',
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                Setting::set($field, $request->input($field));
            }
        }

        return back()->with('success', 'Shop settings saved successfully.');
    }

    public function backupDatabase(): Response
    {
        $connection = config('database.default');
        $dbPath = config("database.connections.{$connection}.database");
        $timestamp = now()->format('Y-m-d_H-i-s');

        if ($connection === 'sqlite' && is_string($dbPath) && file_exists($dbPath)) {
            return response()->download($dbPath, "kirana_pos_backup_{$timestamp}.sqlite");
        }

        $tables = ['settings', 'categories', 'brands', 'products', 'customers', 'suppliers', 'sales', 'sale_items', 'purchases', 'purchase_items', 'payments', 'expenses', 'cash_shifts'];
        $dump = ['exported_at' => now()->toIso8601String(), 'tables' => []];

        foreach ($tables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                $dump['tables'][$table] = DB::table($table)->get();
            }
        }

        return response(json_encode($dump, JSON_PRETTY_PRINT), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"kirana_pos_backup_{$timestamp}.json\"",
        ]);
    }

    public function profile()
    {
        $user = Auth::user();

        return view('settings.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:20',
        ]);

        $user->update($request->only('name', 'email', 'phone'));

        return back()->with('success', 'Profile information updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required|current_password',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user->password = Hash::make($request->new_password);
        $user->save();

        return back()->with('success', 'Password updated successfully.');
    }
}
