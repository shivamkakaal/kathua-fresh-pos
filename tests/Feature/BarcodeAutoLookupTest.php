<?php

namespace Tests\Feature;

use App\Livewire\PosBilling;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\BarcodeCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class BarcodeAutoLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_india_catalog_service_finds_products_via_binary_search(): void
    {
        $brand = Brand::create(['name' => 'Maggi', 'slug' => 'maggi', 'is_active' => true]);
        $category = Category::create(['name' => 'Packaged Foods', 'slug' => 'packaged-foods', 'is_active' => true]);

        $service = app(BarcodeCatalogService::class);

        $maggi = $service->lookup('89000717', allowOnlineFallback: false);
        $this->assertNotNull($maggi);
        $this->assertSame('india_catalog', $maggi['source']);
        $this->assertStringContainsString('Maggi rich tomato sauce', $maggi['name']);
        $this->assertSame('g', $maggi['suggested_unit']);
        $this->assertSame($brand->id, $maggi['brand_id']);
        $this->assertSame($category->id, $maggi['category_id']);

        $firstBound = $service->lookup('00000723', allowOnlineFallback: false);
        $this->assertNotNull($firstBound);
        $this->assertStringContainsString('KAJU KATLI', $firstBound['name']);
        $this->assertSame('g', $firstBound['suggested_unit']);

        // Also test leading-zero/UPC-to-EAN padding match
        $padded = $service->lookup('101403165', allowOnlineFallback: false);
        $this->assertNotNull($padded);
        $this->assertStringContainsString('Onion', $padded['name']);
    }

    public function test_barcode_lookup_endpoint_checks_local_store_then_india_catalog(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $brand = Brand::create(['name' => 'Maggi', 'slug' => 'maggi', 'is_active' => true]);
        $category = Category::create(['name' => 'Packaged Foods', 'slug' => 'packaged-foods', 'is_active' => true]);

        Http::fake();

        $res = $this->actingAs($user)->getJson('/products/barcode-lookup?barcode=89000717');
        $res->assertOk()
            ->assertJson([
                'found_local' => false,
                'found_online' => true,
                'suggestion' => [
                    'source' => 'india_catalog',
                    'brand_id' => $brand->id,
                    'category_id' => $category->id,
                    'suggested_unit' => 'g',
                ],
            ]);

        Http::assertNothingSent();

        // Create local product and verify found_local takes priority
        $product = Product::create([
            'name' => 'Store Maggi Sauce 200g',
            'sku' => 'MAG-200',
            'barcode' => '89000717',
            'unit' => 'g',
            'gst_rate' => 12,
            'purchase_price' => 70,
            'selling_price' => 85,
            'mrp' => 95,
            'opening_stock' => 10,
            'current_stock' => 10,
            'min_stock_alert' => 2,
            'is_active' => true,
        ]);

        $localRes = $this->actingAs($user)->getJson('/products/barcode-lookup?barcode=89000717');
        $localRes->assertOk()
            ->assertJson([
                'found_local' => true,
                'found_online' => false,
                'product' => [
                    'id' => $product->id,
                    'name' => 'Store Maggi Sauce 200g',
                ],
            ]);
    }

    public function test_pos_scanner_opens_quick_add_modal_with_india_catalog_details_and_adds_to_cart(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $brand = Brand::create(['name' => 'Maggi', 'slug' => 'maggi', 'is_active' => true]);
        $category = Category::create(['name' => 'Packaged Foods', 'slug' => 'packaged-foods', 'is_active' => true]);

        Http::fake();

        Livewire::actingAs($user)
            ->test(PosBilling::class)
            ->call('scanBarcodeValue', '89000717')
            ->assertSet('showQuickProductModal', true)
            ->assertSet('quickProductBarcode', '89000717')
            ->assertSet('quickProductUnit', 'g')
            ->assertSet('quickProductBrandId', $brand->id)
            ->assertSet('quickProductCategoryId', $category->id)
            ->set('quickProductPurchasePrice', 65)
            ->set('quickProductSellingPrice', 82)
            ->set('quickProductMrp', 90)
            ->set('quickProductOpeningStock', 12)
            ->call('saveQuickScannedProduct')
            ->assertSet('showQuickProductModal', false)
            ->assertCount('cart', 1);

        $created = Product::where('barcode', '89000717')->first();
        $this->assertNotNull($created);
        $this->assertSame(82.0, (float) $created->selling_price);
        $this->assertSame(12.0, (float) $created->current_stock);
    }
}
