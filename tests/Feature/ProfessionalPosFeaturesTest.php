<?php

namespace Tests\Feature;

use App\Livewire\PosBilling;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ProfessionalPosFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_role_based_route_access_enforced_for_cashier_manager_and_admin(): void
    {
        $cashier = User::where('email', 'cashier@kirana.com')->firstOrFail();
        $manager = User::where('email', 'manager@kirana.com')->firstOrFail();
        $admin = User::where('email', 'admin@kirana.com')->firstOrFail();

        $this->actingAs($cashier);
        $this->get('/pos')->assertStatus(200);
        $this->get('/shifts')->assertStatus(200);
        $this->get('/users')->assertForbidden();
        $this->get('/settings')->assertForbidden();
        $this->get('/settings/backup')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->get('/products')->assertForbidden();
        $this->get('/purchases')->assertForbidden();
        $this->get('/expenses')->assertForbidden();
        $this->get('/payments')->assertForbidden();

        $sale = Sale::firstOrFail();
        $this->post(route('sales.cancel', $sale->id))->assertForbidden();

        $this->actingAs($manager);
        $this->get('/products')->assertStatus(200);
        $this->get('/reports')->assertStatus(200);
        $this->get('/shifts')->assertStatus(200);
        $this->get('/users')->assertForbidden();
        $this->get('/settings')->assertForbidden();

        $this->actingAs($admin);
        $this->get('/users')->assertStatus(200);
        $this->get('/settings')->assertStatus(200);
        $this->get('/products/import')->assertStatus(200);

        $product = Product::firstOrFail();
        $this->get(route('products.label', $product->id))->assertStatus(200);
    }

    public function test_pos_blocks_negative_stock_and_split_udhaar_on_walkin_customer(): void
    {
        $cashier = User::where('email', 'cashier@kirana.com')->firstOrFail();
        $walkIn = Customer::where('name', 'Walk-in Customer')->firstOrFail();
        $this->actingAs($cashier);

        Setting::set('allow_negative_stock', '0');

        $product = Product::create([
            'name' => 'Limited Stock Oil 1L',
            'sku' => 'OIL-LIM-1',
            'barcode' => '8901999111222',
            'additional_barcodes' => ['8901999111333'],
            'unit' => 'l',
            'purchase_price' => 120,
            'selling_price' => 150,
            'mrp' => 165,
            'gst_rate' => 0,
            'opening_stock' => 2,
            'current_stock' => 2,
            'min_stock_alert' => 1,
            'is_active' => true,
        ]);

        // Multi-barcode scan matches additional_barcodes
        $component = Livewire::test(PosBilling::class)
            ->call('scanBarcodeValue', '8901999111333')
            ->assertCount('cart', 1)
            ->call('updateQuantity', 0, 5)
            ->set('paymentMethod', 'cash')
            ->call('completeSale')
            ->assertSet('showSuccessModal', false);

        $product->refresh();
        $this->assertEquals(2.0, (float) $product->current_stock);

        // Split payment with due > 0 on Walk-in Customer is blocked
        $component
            ->call('updateQuantity', 0, 1)
            ->set('customerId', $walkIn->id)
            ->set('paymentMethod', 'split')
            ->set('splitCash', 50)
            ->set('splitUpi', 0)
            ->set('splitCard', 0)
            ->call('completeSale')
            ->assertSet('showSuccessModal', false);
    }

    public function test_gst_inclusive_mode_and_receipt_savings_work_correctly(): void
    {
        $cashier = User::where('email', 'cashier@kirana.com')->firstOrFail();
        $this->actingAs($cashier);

        Setting::set('gst_mode', 'inclusive');

        $product = Product::create([
            'name' => 'Inclusive GST Biscuits',
            'sku' => 'BIS-INC-1',
            'unit' => 'pkt',
            'purchase_price' => 80,
            'selling_price' => 105,
            'min_selling_price' => 95,
            'mrp' => 120,
            'gst_rate' => 5,
            'opening_stock' => 20,
            'current_stock' => 20,
            'min_stock_alert' => 2,
            'is_active' => true,
        ]);

        Livewire::test(PosBilling::class)
            ->call('addProductToCart', $product->id)
            ->assertSet('cart.0.tax_amount', 5.0)
            ->assertSet('cart.0.total_price', 105.0)
            ->set('paymentMethod', 'cash')
            ->call('completeSale')
            ->assertSet('showSuccessModal', true);

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertEquals(105.00, (float) $sale->grand_total);
        $this->assertEquals(5.00, (float) $sale->tax_amount);

        // Thermal & A4 receipts render savings & CGST/SGST
        $this->get(route('sales.receipt', ['id' => $sale->id, 'format' => 'thermal']))
            ->assertStatus(200)
            ->assertSee('YOU SAVED')
            ->assertSee('CGST + SGST');

        $this->get(route('sales.receipt', ['id' => $sale->id, 'format' => 'a4']))
            ->assertStatus(200)
            ->assertSee('Total Customer Savings on MRP');
    }

    public function test_cash_shift_open_live_galla_and_close_tally(): void
    {
        $cashier = User::where('email', 'cashier@kirana.com')->firstOrFail();
        $this->actingAs($cashier);

        $this->post(route('shifts.open'), [
            'opening_cash' => 1000,
            'notes' => 'Morning shift',
        ])->assertRedirect();

        $shift = CashShift::where('user_id', $cashier->id)->where('status', 'open')->firstOrFail();
        $this->assertEquals(1000.00, (float) $shift->opening_cash);

        Payment::create([
            'payment_no' => 'PAY-SHIFT-TEST-1',
            'type' => 'sale_direct',
            'payment_date' => now(),
            'user_id' => $cashier->id,
            'amount' => 300,
            'payment_method' => 'cash',
            'notes' => 'Shift test cash sale',
        ]);

        $this->post(route('shifts.close', $shift->id), [
            'actual_cash' => 1280,
            'notes' => 'Closing tally',
        ])->assertRedirect();

        $shift->refresh();
        $this->assertEquals('closed', $shift->status);
        $this->assertEquals(300.00, (float) $shift->cash_sales);
        $this->assertEquals(1300.00, (float) $shift->expected_cash);
        $this->assertEquals(1280.00, (float) $shift->actual_cash);
        $this->assertEquals(-20.00, (float) $shift->difference);
    }

    public function test_bulk_csv_import_and_database_backup_download(): void
    {
        $admin = User::where('email', 'admin@kirana.com')->firstOrFail();
        $this->actingAs($admin);

        $csvContent = "name,sku,barcode,category,brand,unit,purchase_price,selling_price,min_selling_price,mrp,gst_rate,opening_stock,min_stock_alert,is_quick_item\n"
            ."Bulk Test Dal 1kg,DAL-BULK-1,8901112223334,Pulses and Dal,Tata Sampann,kg,110,140,125,155,0,30,5,1\n";

        $file = UploadedFile::fake()->createWithContent('products.csv', $csvContent);

        $this->post(route('products.import.store'), [
            'csv_file' => $file,
        ])->assertRedirect(route('products.index'));

        $imported = Product::where('sku', 'DAL-BULK-1')->firstOrFail();
        $this->assertEquals(140.00, (float) $imported->selling_price);
        $this->assertEquals(125.00, (float) $imported->min_selling_price);
        $this->assertEquals(30.0, (float) $imported->current_stock);
        $this->assertTrue($imported->is_quick_item);

        // Database backup response succeeds
        $this->get(route('settings.backup'))->assertStatus(200);
    }
}
