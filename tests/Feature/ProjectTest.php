<?php

namespace Tests\Feature;

use App\Enums\QuotationStatus;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeded_projects_are_linked_to_prospects_and_managers(): void
    {
        // Riwayat penjualan contoh (Acara Riwayat …) tidak dihitung di sini.
        $demo = Project::query()->where('name', 'not like', 'Acara Riwayat%');

        $this->assertSame(4, (clone $demo)->count());
        $this->assertSame(4, (clone $demo)->whereNotNull('prospect_id')->count());
        $this->assertSame(4, (clone $demo)->whereNotNull('project_manager_id')->count());
    }

    public function test_every_project_gets_a_sequential_code(): void
    {
        $prospect = Prospect::query()->firstOrFail();

        $first = Project::factory()->create(['company_id' => $prospect->company_id, 'prospect_id' => $prospect->id]);
        $second = Project::factory()->create(['company_id' => $prospect->company_id, 'prospect_id' => $prospect->id]);

        $prefix = 'PRJ-'.now()->format('Ym').'-';

        $this->assertStringStartsWith($prefix, $first->code);
        $this->assertStringStartsWith($prefix, $second->code);
        $this->assertNotSame($first->code, $second->code);
        $this->assertSame(
            (int) substr($first->code, -4) + 1,
            (int) substr($second->code, -4),
        );
    }

    public function test_project_cannot_be_created_manually_even_for_sales(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $staff = User::factory()->create();
        $staff->assignRole(Roles::STAFF);

        // Proyek hanya lahir dari penawaran yang disetujui (Buat proyek).
        $this->actingAs($staff)->get('/admin/projects/create')->assertForbidden();
        $this->actingAs($sales)->get('/admin/projects/create')->assertRedirect();
        $this->actingAs($sales)->get('/admin/projects')->assertOk()->assertDontSee('>Tambah<');
    }

    public function test_warehouse_role_can_view_projects_but_not_change_them(): void
    {
        $warehouse = User::query()->where('email', 'gudang.agus@dekorasi.local')->firstOrFail();

        $this->actingAs($warehouse)->get('/admin/projects')->assertOk();
        $this->actingAs($warehouse)->get('/admin/projects/create')->assertForbidden();
    }

    public function test_dashboard_lists_only_open_upcoming_events_for_roles_with_project_access(): void
    {
        $upcoming = Project::query()->where('name', 'Resepsi Rina & Andika')->firstOrFail();
        $done = Project::query()->where('name', 'Dekor Ballroom Grand Melati')->firstOrFail();

        $staff = User::query()->where('email', 'staf.putri@dekorasi.local')->firstOrFail();
        $director = User::query()->where('email', 'direktur@dekorasi.local')->firstOrFail();

        $this->actingAs($director)
            ->get('/profil')
            ->assertOk()
            ->assertSee($upcoming->name)
            ->assertDontSee('<strong>'.e($done->name).'</strong>');

        $this->actingAs($staff)
            ->get('/profil')
            ->assertOk()
            ->assertDontSee($upcoming->name)
            ->assertSee('Jadwal acara hanya tampil bagi peran yang boleh membuka proyek.');
    }

    public function test_dashboard_counts_confirmed_and_running_projects(): void
    {
        $director = User::query()->where('email', 'direktur@dekorasi.local')->firstOrFail();

        // Seeder: Resepsi, Gathering, Booth Bandung berstatus Pending = 3 aktif.
        $this->actingAs($director)
            ->get('/profil')
            ->assertOk()
            ->assertSeeInOrder(['Proyek Aktif', '2']);
    }

    public function test_invoice_is_created_from_the_project_not_the_quotation(): void
    {
        $quotation = Quotation::query()
            ->where('status', QuotationStatus::Approved)
            ->whereNotNull('project_id')
            ->whereDoesntHave('invoice')
            ->firstOrFail();
        $project = $quotation->project;
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $this->assertSame($quotation->id, ProjectResource::invoiceableQuotation($project)->id);

        Livewire::actingAs($admin)
            ->test(ViewProject::class, ['record' => $project->getKey()])
            ->callAction('createInvoice');

        $this->assertTrue(Invoice::query()->where('quotation_id', $quotation->id)->where('project_id', $project->id)->exists());
        $this->assertNull(ProjectResource::invoiceableQuotation($project));
    }

    public function test_force_delete_only_appears_for_trashed_projects(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $project = Project::factory()->create();
        $project->delete();

        Livewire::actingAs($admin)
            ->test(ListProjects::class)
            ->assertTableBulkActionHidden('forceDelete', [$project])
            ->filterTable('trashed', '0')
            ->assertTableBulkActionVisible('forceDelete', [$project])
            ->callTableBulkAction('forceDelete', [$project]);

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_project_with_quotation_cannot_be_force_deleted(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $project = Project::query()->whereHas('quotations')->firstOrFail();
        $project->delete();

        Livewire::actingAs($admin)
            ->test(ListProjects::class)
            ->filterTable('trashed', '0')
            ->callTableBulkAction('forceDelete', [$project])
            ->assertNotified('Sebagian proyek tidak bisa dihapus permanen');

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_project_revenue_excludes_ppn_and_applies_discount(): void
    {
        $project = Project::factory()->create();
        $quotation = Quotation::query()->create([
            'prospect_id' => $project->prospect_id,
            'project_id' => $project->id,
            'status' => QuotationStatus::Approved,
            'issue_date' => now()->toDateString(),
            'discount' => 100000,
            'tax_percent' => 11,
            'subtotal' => 1000000,
            'tax_amount' => 99000,
            'total' => 999000,
        ]);
        $quotation->items()->create([
            'description' => 'Paket',
            'quantity' => 1,
            'unit_price' => 1000000,
            'cost_price' => 600000,
            'line_total' => 1000000,
            'sort_order' => 1,
        ]);

        $pl = $project->fresh()->profitLoss();

        $this->assertSame(900000.0, $pl['revenue_quotation']);
        $this->assertSame(900000.0, $pl['revenue']);
        $this->assertSame(300000.0, $pl['gross_profit']);
        $this->assertSame(300000.0, $quotation->fresh()->grossProfit());
    }
}
