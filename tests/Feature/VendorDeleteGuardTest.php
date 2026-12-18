<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
