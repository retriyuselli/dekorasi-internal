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
}
