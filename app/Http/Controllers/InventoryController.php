<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->get('filter') === 'low_stock') {
            $query->whereColumn('current_stock', '<=', 'min_stock_alert');
        } elseif ($request->get('filter') === 'out_of_stock') {
            $query->where('current_stock', '<=', 0);
        } elseif ($request->get('filter') === 'expired') {
            $query->where('expiry_date', '<', today());
        } elseif ($request->get('filter') === 'nearing_expiry') {
            $query->whereBetween('expiry_date', [today(), today()->addDays(30)]);
        }

        $products = $query->orderBy('name')->paginate(20)->withQueryString();

        // Stock valuation and counts in a single aggregated query
        $todayStr = today()->toDateString();
        $next30Str = today()->addDays(30)->toDateString();

        $inventoryStats = Product::where('is_active', true)
            ->selectRaw(
                'coalesce(sum(current_stock * purchase_price), 0) as total_valuation,
                 sum(case when current_stock <= min_stock_alert then 1 else 0 end) as low_stock_count,
                 sum(case when current_stock <= 0 then 1 else 0 end) as out_of_stock_count,
                 sum(case when expiry_date is not null and expiry_date < ? then 1 else 0 end) as expired_count,
                 sum(case when expiry_date is not null and expiry_date between ? and ? then 1 else 0 end) as expiring_count',
                [$todayStr, $todayStr, $next30Str]
            )
            ->first();

        $totalValuation = (float) ($inventoryStats->total_valuation ?? 0);
        $lowStockCount = (int) ($inventoryStats->low_stock_count ?? 0);
        $outOfStockCount = (int) ($inventoryStats->out_of_stock_count ?? 0);
        $expiredCount = (int) ($inventoryStats->expired_count ?? 0);
        $nearingExpiryCount = (int) ($inventoryStats->expiring_count ?? 0);
        $expiringCount = $nearingExpiryCount;

        // Recent stock movements
        $recentMovements = StockMovement::with('product', 'user')->latest('movement_date')->take(15)->get();

        return view('inventory.index', compact(
            'products',
            'totalValuation',
            'lowStockCount',
            'outOfStockCount',
            'expiredCount',
            'nearingExpiryCount',
            'expiringCount',
            'recentMovements'
        ));
    }

    public function adjust(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:correction_add,correction_sub,damaged,expired',
            'quantity' => 'required|numeric|min:0.001',
            'reason' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $product = Product::lockForUpdate()->findOrFail($request->product_id);
            $stockBefore = (float) $product->current_stock;
            $qty = (float) $request->quantity;

            if (in_array($request->type, ['correction_sub', 'damaged', 'expired'])) {
                $qtyChange = -$qty;
                $stockAfter = max(0, $stockBefore - $qty);
            } else {
                $qtyChange = $qty;
                $stockAfter = $stockBefore + $qty;
            }

            $product->current_stock = $stockAfter;
            $product->save();

            $adjNo = 'ADJ-'.strtoupper(uniqid());

            StockAdjustment::create([
                'adjustment_no' => $adjNo,
                'user_id' => Auth::id() ?? 1,
                'product_id' => $product->id,
                'type' => $request->type,
                'quantity' => $qty,
                'cost_per_unit' => $product->purchase_price,
                'total_cost' => $qty * (float) $product->purchase_price,
                'reason' => $request->reason,
                'adjustment_date' => now(),
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => Auth::id() ?? 1,
                'type' => $request->type,
                'reference_type' => StockAdjustment::class,
                'reference_id' => null,
                'quantity_before' => $stockBefore,
                'quantity_change' => $qtyChange,
                'quantity_after' => $stockAfter,
                'unit_cost' => $product->purchase_price,
                'total_value' => abs($qtyChange) * (float) $product->purchase_price,
                'batch_number' => $product->batch_number,
                'movement_date' => now(),
                'notes' => $request->type.': '.$request->reason,
            ]);

            DB::commit();

            return back()->with('success', "Stock adjusted for '{$product->name}'. New stock: {$stockAfter} {$product->unit}");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to adjust stock: '.$e->getMessage());
        }
    }

    public function movements(Request $request)
    {
        $query = StockMovement::with('product', 'user');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $movements = $query->latest('movement_date')->paginate(30)->withQueryString();
        $products = Product::where('is_active', true)->orderBy('name')->get();

        return view('inventory.movements', compact('movements', 'products'));
    }

    public function ledger(Request $request)
    {
        return $this->movements($request);
    }
}
