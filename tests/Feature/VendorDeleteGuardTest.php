<?php

namespace Tests\Feature;

use App\Filament\Resources\Vendors\Pages\ListVendors;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VendorDeleteGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_vendor_used_by_a_product_cannot_be_deleted(): void
    {
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $vendor = $item->vendor;

        $product = Product::query()->create(['company_id' => $item->company_id, 'name' => 'Uji hapus vendor', 'sell_price' => 0]);
        $product->components()->create(['vendor_item_id' => $item->id, 'quantity' => 1]);

        $this->assertTrue($vendor->isUsedByProducts());
        $this->assertFalse($vendor->delete());
        $this->assertNotNull(Vendor::query()->find($vendor->id));
    }

    public function test_vendor_without_products_can_be_deleted(): void
    {
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $vendor = Vendor::query()->create([
            'company_id' => $item->company_id,
            'name' => 'Vendor uji',
            'category' => 'sewa',
        ]);

        $this->assertFalse($vendor->isUsedByProducts());
        $this->assertTrue($vendor->delete());
        $this->assertSoftDeleted($vendor);
    }

    public function test_vendor_used_by_a_product_shows_a_disabled_delete_with_reason(): void
    {
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $product = Product::query()->create(['company_id' => $item->company_id, 'name' => 'Uji tombol vendor', 'sell_price' => 0]);
        $product->components()->create(['vendor_item_id' => $item->id, 'quantity' => 1]);
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ListVendors::class)
            ->assertTableActionDisabled('delete', $item->vendor);
    }

    public function test_bulk_delete_reports_vendors_that_are_used_by_products(): void
    {
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $used = $item->vendor;
        $product = Product::query()->create(['company_id' => $item->company_id, 'name' => 'Uji bulk vendor', 'sell_price' => 0]);
        $product->components()->create(['vendor_item_id' => $item->id, 'quantity' => 1]);
        $free = Vendor::query()->create(['company_id' => $item->company_id, 'name' => 'Vendor bebas', 'category' => 'sewa']);
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ListVendors::class)
            ->callTableBulkAction('delete', [$used, $free])
            ->assertNotified('Sebagian vendor tidak bisa dihapus');

        $this->assertNotNull(Vendor::query()->find($used->id));
        $this->assertSoftDeleted($free);
    }
}
