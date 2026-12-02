<?php

namespace Tests\Feature;

use App\Livewire\PosBilling;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ProductBargainLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_product_can_store_min_selling_price_and_rejects_above_selling_price(): void
    {
        $admin = User::where('email', 'admin@kirana.com')->firstOrFail();
        $this->actingAs($admin);

        $this->post(route('products.store'), [
            'name' => 'Test Chakki Atta 5kg',
            'sku' => 'BARGAIN-ATT-1',
            'unit' => 'pkt',
            'purchase_price' => 250,
            'selling_price' => 300,
            'min_selling_price' => 270,
            'mrp' => 320,
            'gst_rate' => 0,
            'opening_stock' => 20,
            'min_stock_alert' => 5,
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'BARGAIN-ATT-1')->firstOrFail();
        $this->assertEquals(270.00, (float) $product->min_selling_price);
        $this->assertEquals(30.00, $product->maxBargainDiscount());

        $this->put(route('products.update', $product->id), [
            'name' => 'Test Chakki Atta 5kg',
            'sku' => 'BARGAIN-ATT-1',
            'unit' => 'pkt',
            'purchase_price' => 250,
            'selling_price' => 300,
            'min_selling_price' => 310,
            'mrp' => 320,
            'gst_rate' => 0,
            'min_stock_alert' => 5,
        ])->assertSessionHasErrors('min_selling_price');
    }

    public function test_pos_allows_bargain_up_to_min_price_and_clamps_excess_discount(): void
    {
        $cashier = User::where('email', 'cashier@kirana.com')->firstOrFail();
        $this->actingAs($cashier);

        $product = Product::create([
            'name' => 'Chakki Atta 5kg',
            'sku' => 'BARGAIN-ATT-2',
            'unit' => 'pkt',
            'purchase_price' => 250.00,
            'selling_price' => 300.00,
            'min_selling_price' => 270.00,
            'mrp' => 320.00,
            'gst_rate' => 0.00,
            'opening_stock' => 10.000,
            'current_stock' => 10.000,
            'min_stock_alert' => 2.000,
            'is_active' => true,
        ]);

        // Test 10 off (290), 20 off (280), 30 off (270), and clamping below 270
        $component = Livewire::test(PosBilling::class)
            ->call('addProductToCart', $product->id)
            ->call('applyBargainOff', 0, 10)
            ->assertSet('cart.0.unit_price', 290.00)
            ->call('applyBargainOff', 0, 20)
            ->assertSet('cart.0.unit_price', 280.00)
            ->call('applyBargainOff', 0, 30)
            ->assertSet('cart.0.unit_price', 270.00)
            ->call('updateItemPrice', 0, 250)
            ->assertSet('cart.0.unit_price', 270.00);

        // Reset to 300, test line discount up to 30 and clamping above 30
        $component
            ->call('applyBargainOff', 0, 0)
            ->assertSet('cart.0.unit_price', 300.00)
            ->call('updateItemDiscount', 0, 20)
            ->assertSet('cart.0.discount', 20.00)
            ->call('updateItemDiscount', 0, 45)
            ->assertSet('cart.0.discount', 30.00);

        // Increase qty to 2 -> max discount 60, then reduce back to 1 -> clamps back to 30
        $component
            ->call('updateQuantity', 0, 2)
            ->call('updateItemDiscount', 0, 60)
            ->assertSet('cart.0.discount', 60.00)
            ->call('updateQuantity', 0, 1)
            ->assertSet('cart.0.discount', 30.00);

        // Complete sale at last allowed price 270
        $component
            ->set('paymentMethod', 'cash')
            ->call('completeSale')
            ->assertSet('showSuccessModal', true);

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertEquals(270.00, (float) $sale->grand_total);
    }

    public function test_pos_caps_bill_discount_at_minimum_bargain_floor(): void
    {
        $cashier = User::where('email', 'cashier@kirana.com')->firstOrFail();
        $this->actingAs($cashier);

        $product = Product::create([
            'name' => 'Chakki Atta 5kg',
            'sku' => 'BARGAIN-ATT-3',
            'unit' => 'pkt',
            'purchase_price' => 250.00,
            'selling_price' => 300.00,
            'min_selling_price' => 270.00,
            'mrp' => 320.00,
            'gst_rate' => 0.00,
            'opening_stock' => 10.000,
            'current_stock' => 10.000,
            'min_stock_alert' => 2.000,
            'is_active' => true,
        ]);

        Livewire::test(PosBilling::class)
            ->call('addProductToCart', $product->id)
            ->set('billDiscount', 50)
            ->assertSet('billDiscount', 30.00)
            ->call('completeSale')
            ->assertSet('showSuccessModal', true);

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertEquals(270.00, (float) $sale->grand_total);
    }

    public function test_pos_camera_barcode_scan_adds_matching_product_to_cart(): void
    {
        $cashier = User::where('email', 'cashier@kirana.com')->firstOrFail();
        $product = Product::where('sku', 'ATT-001')->firstOrFail();
        $this->actingAs($cashier);

        Livewire::test(PosBilling::class)
            ->call('scanBarcodeValue', $product->barcode)
            ->assertCount('cart', 1)
            ->assertSet('cart.0.product_id', $product->id);
    }

    public function test_product_barcode_lookup_checks_local_store_first_and_online_fallback(): void
    {
        $admin = User::where('email', 'admin@kirana.com')->firstOrFail();
        $existing = Product::where('sku', 'ATT-001')->firstOrFail();
        $this->actingAs($admin);

        // 1. Existing store product lookup
        $this->getJson(route('products.barcode-lookup', ['barcode' => $existing->barcode]))
            ->assertOk()
            ->assertJson([
                'found_local' => true,
                'found_online' => false,
                'product' => [
                    'id' => $existing->id,
                    'name' => $existing->name,
                ],
            ]);

        // 2. Online Open Food Facts lookup for a brand new barcode + unknown barcode
        $brand = Brand::firstOrCreate(['name' => 'Maggi'], ['is_active' => true]);

        Http::fake([
            'world.openfoodfacts.org/api/v2/product/8901058851234.json*' => Http::response([
                'status' => 1,
                'product' => [
                    'product_name' => 'Masala Noodles',
                    'brands' => 'Maggi',
                    'quantity' => '70 g',
                ],
            ], 200),
            'world.openfoodfacts.org/api/v2/product/9999999999999.json*' => Http::response(['status' => 0], 200),
        ]);

        $this->getJson(route('products.barcode-lookup', ['barcode' => '8901058851234']))
            ->assertOk()
            ->assertJson([
                'found_local' => false,
                'found_online' => true,
                'suggestion' => [
                    'name' => 'Maggi Masala Noodles 70 g',
                    'brand_id' => $brand->id,
                    'suggested_unit' => 'g',
                ],
            ]);

        // 3. Unknown barcode / API failure degrades cleanly
        $this->getJson(route('products.barcode-lookup', ['barcode' => '9999999999999']))
            ->assertOk()
            ->assertJson([
                'found_local' => false,
                'found_online' => false,
            ]);
    }
}
