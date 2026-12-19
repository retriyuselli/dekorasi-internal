<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Prospects\Pages\ListProspects;
use App\Filament\Resources\Quotations\Pages\ListQuotations;
use App\Filament\Resources\Vendors\Pages\ListVendors;
use App\Models\Product;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ForceDeleteGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
    }

    public function test_prospect_with_quotation_cannot_be_force_deleted(): void
    {
        $prospect = Prospect::query()->whereHas('quotations')->firstOrFail();
        $prospect->delete();

        Livewire::actingAs($this->admin())
            ->test(ListProspects::class)
            ->filterTable('trashed', '0')
            ->assertTableBulkActionVisible('forceDelete', [$prospect])
            ->callTableBulkAction('forceDelete', [$prospect])
            ->assertNotified('Sebagian prospek tidak bisa dihapus permanen');

        $this->assertDatabaseHas('prospects', ['id' => $prospect->id]);
    }

    public function test_quotation_linked_to_project_cannot_be_force_deleted(): void
    {
        $quotation = Quotation::query()->whereNotNull('project_id')->firstOrFail();
        $quotation->delete();

        Livewire::actingAs($this->admin())
            ->test(ListQuotations::class)
            ->filterTable('trashed', '0')
            ->assertTableBulkActionVisible('forceDelete', [$quotation])
            ->callTableBulkAction('forceDelete', [$quotation])
            ->assertNotified('Sebagian penawaran tidak bisa dihapus permanen');

        $this->assertDatabaseHas('quotations', ['id' => $quotation->id]);
    }

    public function test_product_used_in_a_quotation_cannot_be_force_deleted(): void
    {
        $product = Product::query()->whereIn('id', QuotationItem::query()->whereNotNull('product_id')->select('product_id'))->firstOrFail();
        $product->delete();

        Livewire::actingAs($this->admin())
            ->test(ListProducts::class)
            ->filterTable('trashed', '0')
            ->assertTableBulkActionVisible('forceDelete', [$product])
            ->callTableBulkAction('forceDelete', [$product])
            ->assertNotified('Sebagian produk tidak bisa dihapus permanen');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_vendor_used_by_a_product_cannot_be_force_deleted(): void
    {
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $product = Product::query()->create(['company_id' => $item->company_id, 'name' => 'Uji force vendor', 'sell_price' => 0]);
        $product->components()->create(['vendor_item_id' => $item->id, 'quantity' => 1]);
        $vendor = $item->vendor;
        // Model menolak hapus vendor yang dipakai produk, jadi tandai terhapus langsung di basis data.
        Vendor::query()->whereKey($vendor->id)->update(['deleted_at' => now()]);

        Livewire::actingAs($this->admin())
            ->test(ListVendors::class)
            ->filterTable('trashed', '0')
            ->assertTableBulkActionVisible('forceDelete', [$vendor])
            ->callTableBulkAction('forceDelete', [$vendor])
            ->assertNotified('Sebagian vendor tidak bisa dihapus permanen');

        $this->assertDatabaseHas('vendors', ['id' => $vendor->id]);
    }

    public function test_unlinked_vendor_is_force_deleted_from_trash(): void
    {
        $item = VendorItem::query()->firstOrFail();
        $vendor = Vendor::query()->create(['company_id' => $item->company_id, 'name' => 'Vendor hapus permanen', 'category' => 'sewa']);
        $vendor->delete();

        Livewire::actingAs($this->admin())
            ->test(ListVendors::class)
            ->filterTable('trashed', '0')
            ->assertTableBulkActionVisible('forceDelete', [$vendor])
            ->callTableBulkAction('forceDelete', [$vendor]);

        $this->assertDatabaseMissing('vendors', ['id' => $vendor->id]);
    }
}
