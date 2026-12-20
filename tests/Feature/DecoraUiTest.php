<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecoraUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_dashboard_requires_login_and_uses_real_activity_and_empty_modules(): void
    {
        $this->get('/profil')->assertRedirect('/admin/login');

        $this->actingAs(User::query()->where('email', 'admin@dekorasi.local')->firstOrFail())
            ->get('/profil')
            ->assertOk()
            ->assertSee('DECORA ERP')
            ->assertSee('Proyek Aktif')
            ->assertSee('Penawaran Berjalan')
            ->assertSee('Pendapatan Bulan Ini')
            ->assertSee('Stok Tersedia')
            ->assertSee('Resepsi Rina & Andika')
            ->assertSee('Target vs realisasi per bulan')
            ->assertSee('Jadwal Event Mendatang')
            ->assertSee('Peringatan Inventory')
            ->assertSee('Aktivitas Terbaru')
            ->assertSee('Dibuat');
    }

    public function test_dashboard_hides_warehouse_count_and_activity_from_roles_without_permission(): void
    {
        $staff = User::query()->where('email', 'staf.putri@dekorasi.local')->firstOrFail();
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $director = User::query()->where('email', 'direktur@dekorasi.local')->firstOrFail();

        $this->actingAs($staff)
            ->get('/profil')
            ->assertOk()
            ->assertDontSee('lokasi gudang tercatat')
            ->assertDontSee('Dibuat')
            ->assertSee('Tidak tersedia untuk peran Anda');

        $this->actingAs($sales)
            ->get('/profil')
            ->assertOk()
            ->assertDontSee('lokasi gudang tercatat')
            ->assertDontSee('Dibuat');

        $this->actingAs($director)
            ->get('/profil')
            ->assertOk()
            ->assertSee('lokasi gudang tercatat')
            ->assertSee('Dibuat');
    }

    public function test_inventory_page_requires_login_and_shows_stock_figures(): void
    {
        $this->get('/gudang-inventaris')
            ->assertRedirect('/admin/login');

        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->actingAs($admin)->get('/gudang-inventaris')
            ->assertOk()
            ->assertSee('Gudang & Inventaris')
            ->assertSee('Perlu restock')
            ->assertSee('Stok per gudang')
            ->assertSee('Gudang Utama');
    }

    public function test_filament_dashboard_is_unchanged(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');

        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee('Modul proyek belum tersedia')
            ->assertDontSee('Gudang & Inventaris');
    }
}
