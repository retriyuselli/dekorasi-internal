<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\QuotationItem;
use App\Models\User;
use App\Models\VendorItem;
use App\Modules\Sales\Actions\CalculateDocumentTotals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_product_cost_and_sell_come_from_its_vendor_components(): void
    {
        $tent = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $flowers = VendorItem::query()->where('name', 'Rangkaian bunga meja tamu')->firstOrFail();

        $product = Product::query()->firstOrCreate(
            ['name' => 'Uji paket'],
            ['company_id' => $tent->company_id, 'sell_price' => 0],
        );
        $product->components()->create(['vendor_item_id' => $tent->id, 'quantity' => 1]);
        $product->components()->create(['vendor_item_id' => $flowers->id, 'quantity' => 10]);
        $product->refresh();

        $expectedCost = (float) $tent->cost_price + 10 * (float) $flowers->cost_price;
        $expectedSell = (float) $tent->sell_price + 10 * (float) $flowers->sell_price;

        $this->assertSame(number_format($expectedCost, 2, '.', ''), $product->costTotal());
        $this->assertSame(number_format($expectedSell, 2, '.', ''), Product::totalsFor(
            $product->components->map(fn (ProductItem $c): array => ['vendor_item_id' => $c->vendor_item_id, 'quantity' => $c->quantity]),
            'sell',
        ));
    }

    public function test_product_code_is_generated_and_numbered_per_month(): void
    {
        $company = VendorItem::query()->firstOrFail()->company_id;

        $first = Product::query()->create(['company_id' => $company, 'name' => 'A', 'sell_price' => 0]);
        $second = Product::query()->create(['company_id' => $company, 'name' => 'B', 'sell_price' => 0]);

        $this->assertMatchesRegularExpression('/^PRD-\d{6}-\d{4}$/', $first->code);
        $this->assertSame(
            (int) substr($first->code, -4) + 1,
            (int) substr($second->code, -4),
        );
    }

    public function test_quotation_line_from_a_product_uses_the_product_prices(): void
    {
        $product = Product::query()->orderBy('id')->firstOrFail();

        $totals = CalculateDocumentTotals::execute([
            [
                'product_id' => $product->id,
                'description' => $product->name,
                'quantity' => 2,
                'unit_price' => (float) $product->sell_price,
                'cost_price' => (float) $product->costTotal(),
            ],
        ], 0, 0);

        $this->assertSame($product->id, $totals['lines'][0]['product_id']);
        $this->assertSame(round(2 * (float) $product->sell_price, 2), $totals['subtotal']);
    }

    public function test_sales_can_create_a_product_with_components(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $vendorItem = VendorItem::query()->orderBy('id')->firstOrFail();

        Livewire::actingAs($sales)
            ->test(CreateProduct::class)
            ->fillForm([
                'name' => 'Paket Uji Livewire',
                'components' => [
                    ['vendor_item_id' => $vendorItem->id, 'quantity' => 2],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('name', 'Paket Uji Livewire')->firstOrFail();

        $this->assertSame(
            (float) Product::totalsFor([['vendor_item_id' => $vendorItem->id, 'quantity' => 2]], 'sell'),
            (float) $product->sell_price,
        );
        $this->assertSame(1, $product->components()->count());
        $this->assertSame(2.0, (float) $product->components()->first()->quantity);
    }

    public function test_warehouse_can_see_the_product_catalog_read_only(): void
    {
        $warehouse = User::query()->where('email', 'gudang.agus@dekorasi.local')->firstOrFail();

        $this->actingAs($warehouse)->get('/admin/products')->assertOk();
    }

    public function test_product_used_in_a_quotation_cannot_be_deleted(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $used = QuotationItem::query()->whereNotNull('product_id')->firstOrFail()->product;

        Livewire::actingAs($admin)
            ->test(ListProducts::class)
            ->assertTableActionDisabled('delete', $used)
            ->callTableBulkAction('delete', [$used])
            ->assertNotified('Sebagian produk tidak bisa dihapus');

        $this->assertNotSoftDeleted($used);
    }
}
