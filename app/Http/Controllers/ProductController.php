<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category', 'brand');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->get('filter') === 'low_stock') {
            $query->whereColumn('current_stock', '<=', 'min_stock_alert');
        }

        $products = $query->orderBy('name')->paginate(20)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'brands'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();

        return view('products.create', compact('categories', 'brands'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => 'nullable|string|max:60|unique:products,sku',
            'barcode' => 'nullable|string|max:80|unique:products,barcode',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'unit' => 'required|string|max:20',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'min_selling_price' => 'nullable|numeric|min:0|lte:selling_price',
            'mrp' => 'required|numeric|min:0',
            'gst_rate' => 'required|numeric|min:0|max:100',
            'opening_stock' => 'required|numeric|min:0',
            'min_stock_alert' => 'required|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'description' => 'nullable|string',
            'additional_barcodes_text' => 'nullable|string|max:1000',
        ], [
            'min_selling_price.lte' => 'Minimum bargain price cannot be greater than selling price.',
        ]);

        unset($validated['additional_barcodes_text']);
        $validated['additional_barcodes'] = $this->parseAdditionalBarcodes($request->input('additional_barcodes_text'));
        $validated['current_stock'] = $validated['opening_stock'];
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_quick_item'] = $request->boolean('is_quick_item', false);

        $product = Product::create($validated);

        if ($product->opening_stock > 0) {
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => Auth::id() ?? 1,
                'type' => 'opening',
                'quantity_before' => 0,
                'quantity_change' => $product->opening_stock,
                'quantity_after' => $product->opening_stock,
                'unit_cost' => $product->purchase_price,
                'total_value' => $product->opening_stock * $product->purchase_price,
                'movement_date' => now(),
                'notes' => 'Initial opening stock',
            ]);
        }

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' created successfully.");
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();

        return view('products.edit', compact('product', 'categories', 'brands'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => 'nullable|string|max:60|unique:products,sku,'.$product->id,
            'barcode' => 'nullable|string|max:80|unique:products,barcode,'.$product->id,
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'unit' => 'required|string|max:20',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'min_selling_price' => 'nullable|numeric|min:0|lte:selling_price',
            'mrp' => 'required|numeric|min:0',
            'gst_rate' => 'required|numeric|min:0|max:100',
            'min_stock_alert' => 'required|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'description' => 'nullable|string',
            'additional_barcodes_text' => 'nullable|string|max:1000',
        ], [
            'min_selling_price.lte' => 'Minimum bargain price cannot be greater than selling price.',
        ]);

        unset($validated['additional_barcodes_text']);
        $validated['additional_barcodes'] = $this->parseAdditionalBarcodes($request->input('additional_barcodes_text'));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_quick_item'] = $request->boolean('is_quick_item', false);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' updated successfully.");
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => false]);

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' deactivated.");
    }

    public function lookupBarcode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => 'required|string|max:80',
        ]);

        $barcode = trim($validated['barcode']);

        $existing = Product::findByAnyBarcode($barcode, false);

        if ($existing) {
            return response()->json([
                'found_local' => true,
                'found_online' => false,
                'product' => [
                    'id' => $existing->id,
                    'name' => $existing->name,
                    'sku' => $existing->sku,
                    'barcode' => $existing->barcode,
                    'selling_price' => number_format((float) $existing->selling_price, 2, '.', ''),
                    'min_selling_price' => $existing->min_selling_price !== null
                        ? number_format((float) $existing->min_selling_price, 2, '.', '')
                        : null,
                    'purchase_price' => number_format((float) $existing->purchase_price, 2, '.', ''),
                    'mrp' => number_format((float) $existing->mrp, 2, '.', ''),
                    'current_stock' => (float) $existing->current_stock,
                    'unit' => $existing->unit,
                    'edit_url' => route('products.edit', $existing->id),
                ],
            ]);
        }

        $suggestion = $this->fetchOnlineProductSuggestion($barcode);

        return response()->json([
            'found_local' => false,
            'found_online' => $suggestion !== null,
            'suggestion' => $suggestion,
        ]);
    }

    /**
     * @return array{name: string, brand_name: ?string, brand_id: ?int, quantity_label: ?string, suggested_unit: ?string}|null
     */
    private function fetchOnlineProductSuggestion(string $barcode): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'WeBotAppKiranaPOS/1.0 (barcode-lookup)',
            ])->timeout(4)->get("https://world.openfoodfacts.org/api/v2/product/{$barcode}.json", [
                'fields' => 'product_name,product_name_en,generic_name,brands,quantity',
            ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();
            if (($payload['status'] ?? 0) !== 1 || empty($payload['product']) || ! is_array($payload['product'])) {
                return null;
            }

            $data = $payload['product'];
            $rawName = trim((string) ($data['product_name'] ?? $data['product_name_en'] ?? $data['generic_name'] ?? ''));
            $rawBrand = trim((string) ($data['brands'] ?? ''));
            $brandName = $rawBrand !== '' ? trim(explode(',', $rawBrand)[0]) : null;
            $quantityLabel = trim((string) ($data['quantity'] ?? '')) ?: null;

            if ($rawName === '' && $brandName === null) {
                return null;
            }

            $parts = [];
            if ($brandName !== null && ($rawName === '' || stripos($rawName, $brandName) === false)) {
                $parts[] = $brandName;
            }
            if ($rawName !== '') {
                $parts[] = $rawName;
            }
            if ($quantityLabel !== null && stripos(implode(' ', $parts), $quantityLabel) === false) {
                $parts[] = $quantityLabel;
            }

            $matchedBrandId = null;
            if ($brandName !== null) {
                $matchedBrandId = Brand::where('is_active', true)
                    ->where('name', 'like', $brandName)
                    ->value('id');
            }

            return [
                'name' => implode(' ', $parts),
                'brand_name' => $brandName,
                'brand_id' => $matchedBrandId ? (int) $matchedBrandId : null,
                'quantity_label' => $quantityLabel,
                'suggested_unit' => $this->suggestUnitFromQuantity($quantityLabel),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function suggestUnitFromQuantity(?string $quantityLabel): ?string
    {
        if ($quantityLabel === null) {
            return null;
        }

        $q = strtolower(trim($quantityLabel));
        if (preg_match('/\b(kg|kilogram)\b/', $q)) {
            return 'kg';
        }
        if (preg_match('/\b(g|gm|gms|gram|grams)\b/', $q)) {
            return 'g';
        }
        if (preg_match('/\b(l|ltr|litre|liters)\b/', $q)) {
            return 'l';
        }
        if (preg_match('/\b(ml|millilitre)\b/', $q)) {
            return 'ml';
        }

        return null;
    }

    public function showImport()
    {
        return view('products.import');
    }

    public function downloadImportTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="kirana_products_template.csv"',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'name', 'sku', 'barcode', 'category', 'brand', 'unit',
                'purchase_price', 'selling_price', 'min_selling_price', 'mrp',
                'gst_rate', 'opening_stock', 'min_stock_alert', 'is_quick_item',
            ]);
            fputcsv($handle, [
                'Sample Atta 5kg', 'ATT-SAMPLE', '8901030999999', 'Rice and Grains', 'Aashirvaad', 'pkt',
                '250', '300', '270', '320', '0', '25', '5', '1',
            ]);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Could not read the uploaded CSV file.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return back()->with('error', 'CSV file is empty.');
        }

        $header = array_map(fn ($col) => strtolower(trim((string) $col)), $header);
        $created = 0;
        $updated = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $data = [];
            foreach ($header as $idx => $key) {
                $data[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            $name = $data['name'] ?? '';
            if ($name === '') {
                continue;
            }

            $categoryId = ! empty($data['category'])
                ? Category::firstOrCreate(
                    ['slug' => Str::slug($data['category'])],
                    ['name' => $data['category'], 'is_active' => true]
                )->id
                : null;

            $brandId = ! empty($data['brand'])
                ? Brand::firstOrCreate(['name' => $data['brand']], ['is_active' => true])->id
                : null;

            $sellPrice = max(0, (float) ($data['selling_price'] ?? 0));
            $minSellRaw = $data['min_selling_price'] ?? '';
            $minSellPrice = $minSellRaw !== '' ? min($sellPrice, max(0, (float) $minSellRaw)) : null;

            $sku = ($data['sku'] ?? '') !== '' ? $data['sku'] : null;
            $barcode = ($data['barcode'] ?? '') !== '' ? $data['barcode'] : null;

            $existing = null;
            if ($sku !== null) {
                $existing = Product::where('sku', $sku)->first();
            }
            if (! $existing && $barcode !== null) {
                $existing = Product::where('barcode', $barcode)->first();
            }

            $attrs = [
                'name' => $name,
                'sku' => $sku,
                'barcode' => $barcode,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'unit' => ($data['unit'] ?? '') !== '' ? $data['unit'] : 'pc',
                'purchase_price' => max(0, (float) ($data['purchase_price'] ?? 0)),
                'selling_price' => $sellPrice,
                'min_selling_price' => $minSellPrice,
                'mrp' => max($sellPrice, (float) ($data['mrp'] ?? $sellPrice)),
                'gst_rate' => max(0, min(100, (float) ($data['gst_rate'] ?? 0))),
                'min_stock_alert' => max(0, (float) ($data['min_stock_alert'] ?? 5)),
                'is_quick_item' => in_array(strtolower($data['is_quick_item'] ?? ''), ['1', 'yes', 'true'], true),
                'is_active' => true,
            ];

            if ($existing) {
                $existing->update($attrs);
                $updated++;
            } else {
                $openingStock = max(0, (float) ($data['opening_stock'] ?? 0));
                $attrs['opening_stock'] = $openingStock;
                $attrs['current_stock'] = $openingStock;
                $product = Product::create($attrs);

                if ($openingStock > 0) {
                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => Auth::id() ?? 1,
                        'type' => 'opening',
                        'quantity_before' => 0,
                        'quantity_change' => $openingStock,
                        'quantity_after' => $openingStock,
                        'unit_cost' => $product->purchase_price,
                        'total_value' => $openingStock * (float) $product->purchase_price,
                        'movement_date' => now(),
                        'notes' => 'CSV bulk import opening stock',
                    ]);
                }
                $created++;
            }
        }

        fclose($handle);

        return redirect()->route('products.index')
            ->with('success', "Bulk import finished: {$created} created, {$updated} updated.");
    }

    public function printLabel(Product $product, Request $request)
    {
        $copies = max(1, min(60, (int) $request->query('copies', 1)));
        $barcodeValue = $product->barcode ?: ($product->sku ?: 'PROD-'.$product->id);

        return view('products.label', compact('product', 'copies', 'barcodeValue'));
    }

    /**
     * @return array<int, string>|null
     */
    private function parseAdditionalBarcodes(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $codes = array_values(array_unique(array_filter(array_map(
            fn (string $item) => trim($item),
            preg_split('/[\s,]+/', $raw) ?: []
        ))));

        return count($codes) > 0 ? $codes : null;
    }
}
