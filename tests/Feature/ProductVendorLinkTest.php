<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Vendors\VendorResource;
use App\Models\User;
use App\Models\VendorItem;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductVendorLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_component_action_links_to_its_vendor(): void
    {
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();

        $component = Livewire::actingAs($user)->test(CreateProduct::class)
            ->fillForm(['name' => 'Uji tautan vendor', 'sell_price' => 0, 'components' => [
                ['vendor_item_id' => $item->id, 'quantity' => 1],
            ]]);

        $url = VendorResource::getUrl('view', ['record' => $item->vendor_id]);
        $component->assertSee($url, false);
        $component->assertSee('Modal <strong>'.Money::rupiah($item->cost_price), false);
    }
}
