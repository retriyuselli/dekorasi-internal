<?php

namespace Tests\Feature;

use App\Enums\EventType;
use App\Enums\ProjectStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\Customer;
use App\Models\Project;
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

    public function test_seeded_projects_are_linked_to_customers_and_managers(): void
    {
        $this->assertSame(4, Project::query()->count());
        $this->assertSame(4, Project::query()->whereNotNull('customer_id')->count());
        $this->assertSame(4, Project::query()->whereNotNull('project_manager_id')->count());
    }

    public function test_every_project_gets_a_sequential_code(): void
    {
        $customer = Customer::query()->firstOrFail();

        $first = Project::factory()->create(['company_id' => $customer->company_id, 'customer_id' => $customer->id]);
        $second = Project::factory()->create(['company_id' => $customer->company_id, 'customer_id' => $customer->id]);

        $prefix = 'PRJ-'.now()->format('Ym').'-';

        $this->assertStringStartsWith($prefix, $first->code);
        $this->assertStringStartsWith($prefix, $second->code);
        $this->assertNotSame($first->code, $second->code);
        $this->assertSame(
            (int) substr($first->code, -4) + 1,
            (int) substr($second->code, -4),
        );
    }

    public function test_sales_can_create_a_project_and_staff_cannot_open_the_form(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $customer = Customer::query()->where('name', 'Budi Santoso')->firstOrFail();
        $staff = User::factory()->create();
        $staff->assignRole(Roles::STAFF);

        $this->actingAs($staff)->get('/admin/projects/create')->assertForbidden();

        Livewire::actingAs($sales)
            ->test(CreateProject::class)
            ->fillForm([
                'name' => 'Syukuran Rumah Baru Budi',
                'customer_id' => $customer->id,
                'event_type' => EventType::Lainnya->value,
                'event_date' => now()->addMonth()->toDateString(),
                'venue' => 'Rumah Bekasi',
                'status' => ProjectStatus::New->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('name', 'Syukuran Rumah Baru Budi')->firstOrFail();

        $this->assertSame($customer->id, $project->customer_id);
        $this->assertStringStartsWith('PRJ-', $project->code);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'event' => 'created',
        ]);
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
            ->get('/dashboard')
            ->assertOk()
            ->assertSee($upcoming->name)
            ->assertDontSee($done->name);

        $this->actingAs($staff)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee($upcoming->name)
            ->assertSee('Jadwal acara hanya tampil bagi peran yang boleh membuka proyek.');
    }

    public function test_dashboard_counts_confirmed_and_running_projects(): void
    {
        $director = User::query()->where('email', 'direktur@dekorasi.local')->firstOrFail();

        // Seeder: satu Dikonfirmasi (Resepsi) dan satu Dikonfirmasi (Booth Bandung) = 2 aktif.
        $this->actingAs($director)
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Proyek Aktif', '2']);
    }
}
