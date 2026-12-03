<?php

namespace App\Livewire;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Services\BarcodeCatalogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PosBilling extends Component
{
    public string $search = '';

    public array $cart = [];

    public ?int $customerId = null;

    public string $newCustomerName = '';

    public string $newCustomerMobile = '';

    public string $discountType = 'fixed'; // fixed or percent

    public float $billDiscount = 0.00;

    public float $additionalCharges = 0.00;

    public string $paymentMethod = 'cash'; // cash, upi, card, bank, credit, split

    public float $paidAmount = 0.00;

    public float $splitCash = 0.00;

    public float $splitUpi = 0.00;

    public float $splitCard = 0.00;

    public float $splitCredit = 0.00;

    public ?int $lastSaleId = null;

    public ?string $lastInvoiceNo = null;

    public bool $showSuccessModal = false;

    public string $receiptType = 'thermal'; // thermal or a4

    // Park / Held bills in cache so cookie sessions stay small
    public array $heldBills = [];

    // Quick add scanned product modal when barcode is not yet in store
    public bool $showQuickProductModal = false;

    public string $quickProductBarcode = '';

    public string $quickProductName = '';

    public ?int $quickProductCategoryId = null;

    public ?int $quickProductBrandId = null;

    public string $quickProductUnit = 'pc';

    public float $quickProductPurchasePrice = 0.00;

    public float $quickProductSellingPrice = 0.00;

    public float $quickProductMrp = 0.00;

    public float $quickProductOpeningStock = 1.00;

    public string $quickProductSourceHint = '';

    public function mount()
    {
        $walkIn = Customer::where('name', 'Walk-in Customer')->first();
        if ($walkIn) {
            $this->customerId = $walkIn->id;
        }

        $this->heldBills = Cache::get($this->heldBillsCacheKey(), []);
        $this->receiptType = Setting::get('receipt_format', 'thermal');
    }

    public function updatedSearch()
    {
        // If search looks like full barcode or SKU entered
        if (strlen(trim($this->search)) >= 8) {
            $exactProduct = Product::findByAnyBarcode(trim($this->search));

            if ($exactProduct) {
                $this->addProductToCart($exactProduct);
                $this->search = '';
            }
        }
    }

    public function barcodeScan(): void
    {
        $code = trim($this->search);
        if (empty($code)) {
            return;
        }

        $this->scanBarcodeValue($code);
    }

    public function scanBarcodeValue(string $code): void
    {
        $code = trim($code);
        if (empty($code)) {
            return;
        }

        $product = Product::findByAnyBarcode($code) ?? Product::where('is_active', true)
            ->where('name', 'like', "%{$code}%")
            ->first();

        if ($product) {
            $this->addProductToCart($product);
            $this->search = '';

            return;
        }

        $suggestion = app(BarcodeCatalogService::class)->lookup($code);
        $isBarcodeLike = preg_match('/^[0-9]{6,18}$/', $code) === 1;

        if ($suggestion !== null || $isBarcodeLike) {
            $this->openQuickProductModal($code, $suggestion);
            $this->search = '';

            return;
        }

        session()->flash('pos_error', "No product found matching '{$code}'");
    }

    /**
     * @param  array<string, mixed>|null  $suggestion
     */
    private function openQuickProductModal(string $barcode, ?array $suggestion): void
    {
        $this->resetValidation();
        $this->quickProductBarcode = $barcode;
        $this->quickProductName = (string) ($suggestion['name'] ?? '');
        $this->quickProductCategoryId = isset($suggestion['category_id']) ? (int) $suggestion['category_id'] : null;
        $this->quickProductBrandId = isset($suggestion['brand_id']) ? (int) $suggestion['brand_id'] : null;
        $this->quickProductUnit = (string) ($suggestion['suggested_unit'] ?? 'pc');
        $this->quickProductPurchasePrice = 0.00;
        $this->quickProductSellingPrice = 0.00;
        $this->quickProductMrp = 0.00;
        $this->quickProductOpeningStock = 1.00;

        if ($suggestion !== null) {
            $source = ($suggestion['source'] ?? '') === 'india_catalog'
                ? 'Matched in India Barcode Catalog'
                : 'Matched in Open Food Facts Online';
            $extras = array_filter([
                ! empty($suggestion['brand_name']) ? 'Brand: '.$suggestion['brand_name'] : null,
                ! empty($suggestion['category_name']) ? 'Category: '.$suggestion['category_name'] : null,
            ]);
            $this->quickProductSourceHint = $source.(! empty($extras) ? ' • '.implode(' • ', $extras) : '');
        } else {
            $this->quickProductSourceHint = 'New barcode not in catalog — enter name & selling price to save and bill immediately.';
        }

        $this->showQuickProductModal = true;
    }

    public function closeQuickProductModal(): void
    {
        $this->showQuickProductModal = false;
        $this->resetValidation();
    }

    public function saveQuickScannedProduct(): void
    {
        $validated = $this->validate([
            'quickProductBarcode' => 'required|string|max:80',
            'quickProductName' => 'required|string|max:255',
            'quickProductCategoryId' => 'nullable|exists:categories,id',
            'quickProductBrandId' => 'nullable|exists:brands,id',
            'quickProductUnit' => 'required|in:pc,pkt,kg,g,l,ml,box,dz,bdl',
            'quickProductPurchasePrice' => 'required|numeric|min:0',
            'quickProductSellingPrice' => 'required|numeric|min:0.01',
            'quickProductMrp' => 'required|numeric|min:0',
            'quickProductOpeningStock' => 'required|numeric|min:0',
        ]);

        $barcode = trim($validated['quickProductBarcode']);
        $existing = Product::findByAnyBarcode($barcode, false);

        if ($existing) {
            if (! $existing->is_active) {
                $existing->update(['is_active' => true]);
            }
            $this->addProductToCart($existing);
            $this->showQuickProductModal = false;
            session()->flash('pos_success', "Loaded '{$existing->name}' into bill.");

            return;
        }

        $product = DB::transaction(function () use ($validated, $barcode): Product {
            $sku = 'BAR-'.strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $barcode), -8) ?: uniqid());
            while (Product::where('sku', $sku)->exists()) {
                $sku = 'BAR-'.strtoupper(substr(uniqid(), -8));
            }

            $product = Product::create([
                'name' => trim($validated['quickProductName']),
                'sku' => $sku,
                'barcode' => $barcode,
                'category_id' => $validated['quickProductCategoryId'],
                'brand_id' => $validated['quickProductBrandId'],
                'unit' => $validated['quickProductUnit'],
                'gst_rate' => 0,
                'purchase_price' => (float) $validated['quickProductPurchasePrice'],
                'selling_price' => (float) $validated['quickProductSellingPrice'],
                'mrp' => max((float) $validated['quickProductMrp'], (float) $validated['quickProductSellingPrice']),
                'opening_stock' => (float) $validated['quickProductOpeningStock'],
                'current_stock' => (float) $validated['quickProductOpeningStock'],
                'min_stock_alert' => 5,
                'is_active' => true,
            ]);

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
                    'notes' => 'Quick-added via POS barcode lookup',
                ]);
            }

            return $product;
        });

        $this->addProductToCart($product);
        $this->showQuickProductModal = false;
        session()->flash('pos_success', "'{$product->name}' added to store and bill.");
    }

    public function addProductToCart(Product $product)
    {
        foreach ($this->cart as $index => $item) {
            if ($item['product_id'] === $product->id) {
                $this->cart[$index]['quantity'] += 1;
                $this->cart[$index]['stock'] = (float) $product->current_stock;
                $this->recalculateItem($index);
                $this->syncPaidAmount();

                return;
            }
        }

        $taxRate = (float) $product->gst_rate;
        $unitPrice = (float) $product->selling_price;
        $quantity = 1.000;
        $discount = 0.00;

        $lineBase = ($unitPrice * $quantity) - $discount;
        $calc = $this->calculateLineTaxAndTotal($lineBase, $taxRate);

        $this->cart[] = [
            'product_id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku ?? '',
            'barcode' => $product->barcode ?? '',
            'unit' => $product->unit ?? 'pc',
            'stock' => (float) $product->current_stock,
            'unit_price' => $unitPrice,
            'base_selling_price' => $unitPrice,
            'min_selling_price' => $product->min_selling_price !== null ? (float) $product->min_selling_price : null,
            'mrp' => (float) $product->mrp,
            'purchase_cost' => (float) $product->purchase_price,
            'quantity' => $quantity,
            'discount' => $discount,
            'tax_rate' => $taxRate,
            'tax_amount' => $calc['tax'],
            'total_price' => $calc['total'],
        ];

        $this->enforceBillDiscountLimit(false);
        $this->syncPaidAmount();
    }

    public function updateQuantity(int $index, mixed $qty): void
    {
        if (! isset($this->cart[$index])) {
            return;
        }

        $qty = (float) $qty;
        if ($qty <= 0) {
            $this->removeFromCart($index);

            return;
        }

        $this->cart[$index]['quantity'] = $qty;
        $this->enforceItemBargainLimit($index);
        $this->recalculateItem($index);
        $this->enforceBillDiscountLimit(false);
        $this->syncPaidAmount();
    }

    public function updateItemPrice(int $index, mixed $price): void
    {
        if (! isset($this->cart[$index])) {
            return;
        }

        $price = max(0, (float) $price);
        $this->cart[$index]['unit_price'] = round($price, 2);
        $this->enforceItemBargainLimit($index);
        $this->recalculateItem($index);
        $this->enforceBillDiscountLimit(false);
        $this->syncPaidAmount();
    }

    public function updateItemDiscount(int $index, mixed $disc): void
    {
        if (! isset($this->cart[$index])) {
            return;
        }

        $disc = max(0, (float) $disc);
        $this->cart[$index]['discount'] = round($disc, 2);
        $this->enforceItemBargainLimit($index);
        $this->recalculateItem($index);
        $this->enforceBillDiscountLimit(false);
        $this->syncPaidAmount();
    }

    public function applyBargainOff(int $index, float $offPerUnit): void
    {
        if (! isset($this->cart[$index])) {
            return;
        }

        $basePrice = (float) ($this->cart[$index]['base_selling_price'] ?? $this->cart[$index]['unit_price']);
        $targetPrice = max(0.0, round($basePrice - max(0.0, $offPerUnit), 2));

        $this->cart[$index]['unit_price'] = $targetPrice;
        $this->cart[$index]['discount'] = 0.00;
        $this->enforceItemBargainLimit($index);
        $this->recalculateItem($index);
        $this->enforceBillDiscountLimit(false);
        $this->syncPaidAmount();
    }

    private function enforceItemBargainLimit(int $index, bool $flashMessage = true): bool
    {
        if (! isset($this->cart[$index])) {
            return false;
        }

        $minPrice = $this->cart[$index]['min_selling_price'] ?? null;
        if ($minPrice === null) {
            return false;
        }

        $minPrice = (float) $minPrice;
        $qty = max(0.001, (float) $this->cart[$index]['quantity']);
        $basePrice = (float) ($this->cart[$index]['base_selling_price'] ?? $this->cart[$index]['unit_price']);
        $maxUnitOff = max(0.0, round($basePrice - $minPrice, 2));
        $unit = $this->cart[$index]['unit'] ?? 'pc';
        $adjusted = false;

        if ((float) $this->cart[$index]['unit_price'] < $minPrice) {
            $this->cart[$index]['unit_price'] = round($minPrice, 2);
            $adjusted = true;
            if ($flashMessage) {
                session()->flash(
                    'pos_error',
                    "Minimum bargain price for '{$this->cart[$index]['name']}' is ₹".number_format($minPrice, 2)
                    .' (Max ₹'.number_format($maxUnitOff, 2)." off/{$unit})."
                );
            }
        }

        $maxLineDiscount = max(0.0, round(((float) $this->cart[$index]['unit_price'] - $minPrice) * $qty, 2));
        if ((float) $this->cart[$index]['discount'] > $maxLineDiscount) {
            $this->cart[$index]['discount'] = $maxLineDiscount;
            $adjusted = true;
            if ($flashMessage) {
                session()->flash(
                    'pos_error',
                    "Max bargain off allowed for '{$this->cart[$index]['name']}' is ₹".number_format($maxLineDiscount, 2)
                    .' (Min price ₹'.number_format($minPrice, 2)."/{$unit})."
                );
            }
        }

        return $adjusted;
    }

    private function recalculateItem(int $index): void
    {
        if (! isset($this->cart[$index])) {
            return;
        }

        $qty = (float) $this->cart[$index]['quantity'];
        $price = (float) $this->cart[$index]['unit_price'];
        $discount = (float) $this->cart[$index]['discount'];
        $taxRate = (float) $this->cart[$index]['tax_rate'];

        $lineBase = ($price * $qty) - $discount;
        $calc = $this->calculateLineTaxAndTotal($lineBase, $taxRate);

        $this->cart[$index]['tax_amount'] = $calc['tax'];
        $this->cart[$index]['total_price'] = $calc['total'];
        $this->clearComputedCache();
    }

    private function clearComputedCache(): void
    {
        unset(
            $this->subtotal,
            $this->minAllowedSubtotal,
            $this->calculatedDiscount,
            $this->taxTotal,
            $this->grandTotal
        );
    }

    /**
     * @return array{tax: float, total: float}
     */
    private function calculateLineTaxAndTotal(float $lineBase, float $taxRate): array
    {
        $lineBase = max(0.0, $lineBase);
        if ($taxRate <= 0) {
            return ['tax' => 0.00, 'total' => round($lineBase, 2)];
        }

        if (Setting::get('gst_mode', 'exclusive') === 'inclusive') {
            $tax = $lineBase - ($lineBase / (1 + ($taxRate / 100)));

            return ['tax' => round(max(0.0, $tax), 2), 'total' => round($lineBase, 2)];
        }

        $tax = $lineBase * ($taxRate / 100);

        return ['tax' => round(max(0.0, $tax), 2), 'total' => round($lineBase + $tax, 2)];
    }

    public function removeFromCart(int $index): void
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
        $this->clearComputedCache();
        $this->enforceBillDiscountLimit(false);
        $this->syncPaidAmount();
    }

    public function clearCart()
    {
        $this->cart = [];
        $this->billDiscount = 0.00;
        $this->additionalCharges = 0.00;
        $this->clearComputedCache();
        $this->syncPaidAmount();
    }

    public function getSubtotalProperty(): float
    {
        return array_sum(array_column($this->cart, 'total_price'));
    }

    public function getMinAllowedSubtotalProperty(): float
    {
        $minTotal = 0.0;
        $isInclusive = Setting::get('gst_mode', 'exclusive') === 'inclusive';

        foreach ($this->cart as $item) {
            $minPrice = $item['min_selling_price'] ?? null;
            if ($minPrice === null) {
                continue;
            }

            $qty = (float) $item['quantity'];
            $taxRate = (float) ($item['tax_rate'] ?? 0);
            $minBase = (float) $minPrice * $qty;
            if ($isInclusive) {
                $minTotal += round($minBase, 2);
            } else {
                $minTax = ($taxRate > 0) ? ($minBase * ($taxRate / 100)) : 0.0;
                $minTotal += round($minBase + $minTax, 2);
            }
        }

        return round($minTotal, 2);
    }

    public function updatedBillDiscount(): void
    {
        $this->billDiscount = max(0.0, (float) $this->billDiscount);
        $this->clearComputedCache();
        $this->enforceBillDiscountLimit(true);
        $this->syncPaidAmount();
    }

    public function updatedDiscountType(): void
    {
        $this->clearComputedCache();
        $this->enforceBillDiscountLimit(true);
        $this->syncPaidAmount();
    }

    public function updatedAdditionalCharges(): void
    {
        $this->additionalCharges = max(0.0, (float) $this->additionalCharges);
        $this->clearComputedCache();
        $this->syncPaidAmount();
    }

    private function enforceBillDiscountLimit(bool $flashMessage = true): bool
    {
        if (empty($this->cart)) {
            return false;
        }

        $this->clearComputedCache();
        $subtotal = $this->subtotal;
        $maxAllowed = max(0.0, round($subtotal - $this->minAllowedSubtotal, 2));
        $currentDiscount = $this->calculatedDiscount;
        if ($currentDiscount <= $maxAllowed) {
            return false;
        }

        if ($this->discountType === 'percent') {
            $this->billDiscount = $subtotal > 0 ? round(($maxAllowed / $subtotal) * 100, 2) : 0.0;
        } else {
            $this->billDiscount = $maxAllowed;
        }

        $this->clearComputedCache();

        if ($flashMessage) {
            session()->flash(
                'pos_error',
                'Bill discount capped at ₹'.number_format($maxAllowed, 2).' to protect minimum bargain prices.'
            );
        }

        return true;
    }

    public function getCalculatedDiscountProperty(): float
    {
        $subtotal = $this->subtotal;
        if ($this->discountType === 'percent') {
            return round($subtotal * (min(100, $this->billDiscount) / 100), 2);
        }

        return min($subtotal, (float) $this->billDiscount);
    }

    public function getTaxTotalProperty(): float
    {
        return array_sum(array_column($this->cart, 'tax_amount'));
    }

    public function getGrandTotalProperty(): float
    {
        $subtotal = $this->subtotal;
        $discount = $this->calculatedDiscount;
        $total = ($subtotal - $discount) + (float) $this->additionalCharges;

        return max(0, round($total, 2));
    }

    public function syncPaidAmount()
    {
        if ($this->paymentMethod === 'credit') {
            $this->paidAmount = 0.00;
        } elseif ($this->paymentMethod !== 'split') {
            $this->paidAmount = $this->grandTotal;
        }
    }

    public function updatedPaymentMethod($val)
    {
        if ($val === 'credit') {
            $this->paidAmount = 0.00;
        } elseif ($val === 'split') {
            $this->splitCash = $this->grandTotal;
            $this->splitUpi = 0.00;
            $this->splitCard = 0.00;
            $this->splitCredit = 0.00;
            $this->paidAmount = $this->grandTotal;
        } else {
            $this->paidAmount = $this->grandTotal;
        }
    }

    public function holdBill()
    {
        if (empty($this->cart)) {
            session()->flash('pos_error', 'Cannot hold an empty bill.');

            return;
        }

        $held = Cache::get($this->heldBillsCacheKey(), []);
        $held[] = [
            'id' => uniqid('hold_'),
            'time' => now()->format('h:i A'),
            'cart' => $this->cart,
            'customerId' => $this->customerId,
            'billDiscount' => $this->billDiscount,
            'discountType' => $this->discountType,
            'total' => $this->grandTotal,
            'item_count' => count($this->cart),
        ];

        Cache::forever($this->heldBillsCacheKey(), $held);
        $this->heldBills = $held;
        $this->clearCart();
        session()->flash('pos_success', 'Bill held successfully.');
    }

    public function resumeBill(string $holdId)
    {
        $held = Cache::get($this->heldBillsCacheKey(), []);
        foreach ($held as $key => $bill) {
            if ($bill['id'] === $holdId) {
                $this->cart = $bill['cart'];
                $this->customerId = $bill['customerId'];
                $this->billDiscount = $bill['billDiscount'] ?? 0;
                $this->discountType = $bill['discountType'] ?? 'fixed';
                unset($held[$key]);
                break;
            }
        }

        $held = array_values($held);
        Cache::forever($this->heldBillsCacheKey(), $held);
        $this->heldBills = $held;
        $this->syncPaidAmount();
        session()->flash('pos_success', 'Held bill resumed.');
    }

    public function cancelHeldBill(string $holdId)
    {
        $held = Cache::get($this->heldBillsCacheKey(), []);
        foreach ($held as $key => $bill) {
            if ($bill['id'] === $holdId) {
                unset($held[$key]);
                break;
            }
        }
        $held = array_values($held);
        Cache::forever($this->heldBillsCacheKey(), $held);
        $this->heldBills = $held;
        session()->flash('pos_success', 'Held bill removed.');
    }

    private function heldBillsCacheKey(): string
    {
        return 'pos_held_bills_'.(Auth::id() ?? 'guest');
    }

    public function quickCreateCustomer()
    {
        $this->validate([
            'newCustomerName' => 'required|string|max:100',
            'newCustomerMobile' => 'required|string|max:20',
        ]);

        $customer = Customer::create([
            'name' => trim($this->newCustomerName),
            'mobile' => trim($this->newCustomerMobile),
            'customer_type' => 'retail',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
        ]);

        $this->customerId = $customer->id;
        $this->newCustomerName = '';
        $this->newCustomerMobile = '';
        session()->flash('pos_success', "Customer '{$customer->name}' added and selected.");
    }

    public function completeSale()
    {
        if (empty($this->cart)) {
            session()->flash('pos_error', 'Cart is empty. Please add products before checking out.');

            return;
        }

        $bargainAdjusted = false;
        foreach (array_keys($this->cart) as $index) {
            if ($this->enforceItemBargainLimit($index, false)) {
                $this->recalculateItem($index);
                $bargainAdjusted = true;
            }
        }
        if ($this->enforceBillDiscountLimit(false)) {
            $bargainAdjusted = true;
        }
        if ($bargainAdjusted) {
            $this->syncPaidAmount();
            session()->flash('pos_error', 'Prices/discounts were adjusted to the minimum allowed bargain price. Please review and confirm.');

            return;
        }

        if (Setting::get('allow_negative_stock', '0') !== '1') {
            foreach ($this->cart as $item) {
                $latestProduct = Product::find($item['product_id']);
                $available = $latestProduct ? (float) $latestProduct->current_stock : 0.0;
                if ((float) $item['quantity'] > $available) {
                    session()->flash(
                        'pos_error',
                        "Insufficient stock for '{$item['name']}'. Available: {$available} {$item['unit']}."
                    );

                    return;
                }
            }
        }

        $grandTotal = $this->grandTotal;
        $subtotal = $this->subtotal;
        $discountAmount = $this->calculatedDiscount;
        $taxAmount = $this->taxTotal;

        // Payment calculations
        $paid = 0.00;
        $due = 0.00;
        $paymentStatus = 'paid';
        $paymentDetails = null;

        if ($this->paymentMethod === 'credit') {
            $paid = 0.00;
            $due = $grandTotal;
            $paymentStatus = 'due';
        } elseif ($this->paymentMethod === 'split') {
            $splitTotalPaid = (float) $this->splitCash + (float) $this->splitUpi + (float) $this->splitCard;
            $paid = min($grandTotal, $splitTotalPaid);
            $due = max(0, round($grandTotal - $paid, 2));
            $paymentStatus = ($due <= 0) ? 'paid' : (($paid > 0) ? 'partial' : 'due');

            $paymentDetails = [
                'cash' => (float) $this->splitCash,
                'upi' => (float) $this->splitUpi,
                'card' => (float) $this->splitCard,
                'credit' => $due,
            ];
        } else {
            $paid = (float) $this->paidAmount;
            if ($paid >= $grandTotal) {
                $paid = $grandTotal;
                $due = 0.00;
                $paymentStatus = 'paid';
            } elseif ($paid > 0) {
                $due = round($grandTotal - $paid, 2);
                $paymentStatus = 'partial';
            } else {
                $due = $grandTotal;
                $paymentStatus = 'due';
            }
        }

        if ($due > 0) {
            $customer = Customer::find($this->customerId);
            if (! $customer || $customer->name === 'Walk-in Customer') {
                session()->flash('pos_error', 'Please select or create a registered customer for Credit / Udhaar / Partial due bills.');

                return;
            }
        }

        DB::beginTransaction();
        try {
            // Generate Invoice No
            $prefix = Setting::get('invoice_prefix', 'KIR-');
            $year = date('Y');
            $count = Sale::whereYear('sale_date', $year)->count() + 1;
            $invoiceNo = $prefix.$year.'-'.str_pad($count, 5, '0', STR_PAD_LEFT);

            // 1. Create Sale Record
            $sale = Sale::create([
                'invoice_no' => $invoiceNo,
                'user_id' => Auth::id() ?? 1,
                'customer_id' => $this->customerId,
                'sale_date' => now(),
                'subtotal' => $subtotal,
                'discount_type' => $this->discountType,
                'discount_rate' => ($this->discountType === 'percent') ? $this->billDiscount : 0.00,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'additional_charges' => (float) $this->additionalCharges,
                'round_off' => 0.00,
                'grand_total' => $grandTotal,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_status' => $paymentStatus,
                'payment_method' => $this->paymentMethod,
                'payment_details' => $paymentDetails,
                'status' => 'completed',
            ]);

            // 2. Create Sale Items and update Stock + Stock Movements
            foreach ($this->cart as $item) {
                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'sku' => $item['sku'],
                    'barcode' => $item['barcode'],
                    'unit' => $item['unit'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'mrp' => $item['mrp'],
                    'purchase_cost' => $item['purchase_cost'],
                    'discount_amount' => $item['discount'],
                    'tax_rate' => $item['tax_rate'],
                    'tax_amount' => $item['tax_amount'],
                    'total_price' => $item['total_price'],
                ]);

                // Stock deduction
                $product = Product::lockForUpdate()->find($item['product_id']);
                if ($product) {
                    $stockBefore = (float) $product->current_stock;
                    $stockChange = (float) $item['quantity'];
                    $stockAfter = $stockBefore - $stockChange;

                    $product->current_stock = $stockAfter;
                    $product->save();

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => Auth::id() ?? 1,
                        'type' => 'sale',
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'quantity_before' => $stockBefore,
                        'quantity_change' => -$stockChange,
                        'quantity_after' => $stockAfter,
                        'unit_cost' => $product->purchase_price,
                        'total_value' => $stockChange * (float) $product->purchase_price,
                        'batch_number' => $product->batch_number,
                        'movement_date' => now(),
                        'notes' => 'Sale POS Bill #'.$invoiceNo,
                    ]);
                }
            }

            // 3. Customer Ledger for Credit / Due amount
            if ($due > 0 && $this->customerId) {
                $customer = Customer::lockForUpdate()->find($this->customerId);
                if ($customer) {
                    $newBalance = (float) $customer->current_balance + $due;
                    $customer->current_balance = $newBalance;
                    $customer->save();

                    CustomerLedger::create([
                        'customer_id' => $customer->id,
                        'date' => now()->toDateString(),
                        'type' => 'sale_credit',
                        'reference_id' => $sale->id,
                        'debit' => $due,
                        'credit' => 0.00,
                        'balance' => $newBalance,
                        'payment_method' => $this->paymentMethod,
                        'description' => 'Invoice # '.$invoiceNo.' (Credit sale due amount)',
                    ]);
                }
            }

            // 4. Record Payment(s)
            if ($paid > 0) {
                if ($this->paymentMethod === 'split' && is_array($paymentDetails)) {
                    foreach ($paymentDetails as $m => $amt) {
                        if ($amt > 0 && $m !== 'credit') {
                            Payment::create([
                                'payment_no' => 'PAY-'.strtoupper(uniqid()),
                                'type' => 'sale_direct',
                                'payment_date' => now(),
                                'customer_id' => $this->customerId,
                                'sale_id' => $sale->id,
                                'user_id' => Auth::id() ?? 1,
                                'amount' => $amt,
                                'payment_method' => $m,
                                'notes' => 'Split payment via '.strtoupper($m).' for '.$invoiceNo,
                            ]);
                        }
                    }
                } else {
                    Payment::create([
                        'payment_no' => 'PAY-'.strtoupper(uniqid()),
                        'type' => 'sale_direct',
                        'payment_date' => now(),
                        'customer_id' => $this->customerId,
                        'sale_id' => $sale->id,
                        'user_id' => Auth::id() ?? 1,
                        'amount' => $paid,
                        'payment_method' => $this->paymentMethod,
                        'notes' => 'Direct payment for '.$invoiceNo,
                    ]);
                }
            }

            DB::commit();

            $this->lastSaleId = $sale->id;
            $this->lastInvoiceNo = $invoiceNo;
            $this->showSuccessModal = true;
            $this->clearCart();

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('pos_error', 'Failed to complete sale: '.$e->getMessage());
        }
    }

    public function closeSuccessModal()
    {
        $this->showSuccessModal = false;
        $this->lastSaleId = null;
        $this->lastInvoiceNo = null;
    }

    public function render()
    {
        $products = [];
        if (strlen(trim($this->search)) > 0) {
            $term = trim($this->search);
            $products = Product::with('category')
                ->where('is_active', true)
                ->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('barcode', 'like', "%{$term}%");
                })
                ->take(12)
                ->get();
        }

        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        $quickProducts = Product::where('is_active', true)
            ->where('is_quick_item', true)
            ->orderBy('name')
            ->take(10)
            ->get();

        if ($quickProducts->isEmpty()) {
            $quickProducts = Product::where('is_active', true)
                ->whereIn('unit', ['kg', 'g', 'l', 'ml'])
                ->orderBy('name')
                ->take(8)
                ->get();
        }

        return view('livewire.pos-billing', [
            'products' => $products,
            'customers' => $customers,
            'quickProducts' => $quickProducts,
            'categories' => $this->showQuickProductModal ? Category::where('is_active', true)->orderBy('name')->get() : collect(),
            'brands' => $this->showQuickProductModal ? Brand::where('is_active', true)->orderBy('name')->get() : collect(),
            'gstMode' => Setting::get('gst_mode', 'exclusive'),
            'shopUpiId' => Setting::get('shop_upi_id', ''),
            'shopName' => Setting::get('shop_name', 'Kirana Store'),
            'allowNegativeStock' => Setting::get('allow_negative_stock', '0') === '1',
        ])->layout('layouts.app', ['header' => 'POS Billing Counter', 'title' => 'POS Billing']);
    }
}
