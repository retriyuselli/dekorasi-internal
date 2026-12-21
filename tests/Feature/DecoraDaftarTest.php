<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Prospect;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecoraDaftarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_daftar_pages_require_login(): void
    {
        $this->get('/prospek')->assertRedirect();
        $this->get('/produk')->assertRedirect();
        $this->get('/vendor')->assertRedirect();
    }

    public function test_daftar_pages_show_data_for_admin(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $prospek = Prospect::query()->firstOrFail();
        $produk = Product::query()->firstOrFail();
        $vendor = Vendor::query()->firstOrFail();

        $this->actingAs($admin)->get('/prospek')->assertOk()->assertSee($prospek->name);
        $this->actingAs($admin)->get('/produk')->assertOk()->assertSee($produk->name);
        $this->actingAs($admin)->get('/vendor')->assertOk()->assertSee($vendor->name);
    }

    public function test_search_filters_the_list(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/vendor?q=zzz-tidak-ada')
            ->assertOk()
            ->assertSee('Belum ada data untuk pencarian ini');
    }

    public function test_sidebar_points_to_the_decora_pages(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)->get('/profil')
            ->assertSee('href="'.route('decora.prospek.index').'"', false)
            ->assertSee('href="'.route('decora.produk.index').'"', false)
            ->assertSee('href="'.route('decora.vendor.index').'"', false);
    }

    public function test_vendor_page_switches_between_table_and_grid(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $vendor = Vendor::query()->firstOrFail();

        $this->actingAs($admin)->get('/vendor')->assertOk()->assertSee('class="dd-table"', false)->assertDontSee('class="dd-grid"', false);
        $this->actingAs($admin)->get('/vendor?view=grid')->assertOk()->assertSee('class="dd-grid"', false)->assertSee($vendor->name);
    }

    public function test_vendor_detail_shows_contact_and_items(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $vendor = Vendor::query()->has('items')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('decora.vendor.show', $vendor))
            ->assertOk()
            ->assertSee($vendor->name)
            ->assertSee('Barang dari vendor ini')
            ->assertSee($vendor->items->first()->name);

        $this->actingAs($admin)->get('/vendor?view=grid')
            ->assertSee(route('decora.vendor.show', $vendor), false);
    }

    public function test_penawaran_page_switches_between_table_and_grid(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)->get('/penawaran')->assertOk()->assertSee('class="pq-table"', false)->assertDontSee('class="pq-grid"', false);
        $this->actingAs($admin)->get('/penawaran?view=grid')->assertOk()->assertSee('class="pq-grid"', false)->assertDontSee('class="pq-table"', false);
    }

    public function test_proyek_page_switches_between_table_and_grid(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)->get('/daftar-proyek')->assertOk()->assertSee('class="pr-table"', false)->assertDontSee('class="pr-grid"', false);
        $this->actingAs($admin)->get('/daftar-proyek?view=grid')->assertOk()->assertSee('class="pr-grid"', false)->assertDontSee('class="pr-table"', false);
    }

    public function test_produk_page_switches_between_table_and_grid(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)->get('/produk')->assertOk()->assertSee('class="dd-table"', false)->assertDontSee('class="dd-grid"', false);
        $this->actingAs($admin)->get('/produk?view=grid')->assertOk()->assertSee('class="dd-grid"', false)->assertDontSee('class="dd-table"', false);
    }

    public function test_prospek_page_switches_between_table_and_grid(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)->get('/prospek')->assertOk()->assertSee('class="dd-table"', false)->assertDontSee('class="dd-grid"', false);
        $this->actingAs($admin)->get('/prospek?view=grid')->assertOk()->assertSee('class="dd-grid"', false)->assertDontSee('class="dd-table"', false);
    }
}
