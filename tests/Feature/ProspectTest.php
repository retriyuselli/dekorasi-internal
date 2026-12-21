<?php

namespace Tests\Feature;

use App\Enums\ProspectStatus;
use App\Enums\ProspectType;
use App\Filament\Resources\Prospects\Pages\CreateProspect;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProspectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeded_prospects_include_clients_with_projects(): void
    {
        $this->assertGreaterThanOrEqual(4, Prospect::query()->whereHas('projects')->count());
        // Satu prospek hanya boleh punya satu penawaran.
        $this->assertSame(0, Prospect::query()->has('quotations', '>', 1)->count());
    }

    public function test_sales_can_record_a_prospect_and_staff_cannot_create_one(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $staff = User::factory()->create();
        $staff->assignRole(Roles::STAFF);

        $this->actingAs($staff)->get('/admin/prospects/create')->assertForbidden();

        Livewire::actingAs($sales)
            ->test(CreateProspect::class)
            ->fillForm([
                'name' => 'Calon Klien Uji',
                'type' => ProspectType::Individual->value,
                'phone' => '081200000111',
                'email' => 'calon@uji.test',
                'event_interest' => 'Pernikahan',
                'status' => ProspectStatus::New->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $prospect = Prospect::query()->where('email', 'calon@uji.test')->first();

        $this->assertNotNull($prospect);
        $this->assertSame(ProspectStatus::New, $prospect->status);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Prospect::class,
            'subject_id' => $prospect->id,
            'event' => 'created',
        ]);
    }

    public function test_creating_a_project_turns_the_prospect_into_a_deal(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $prospect = Prospect::factory()->create([
            'company_id' => $sales->company_id,
            'name' => 'Laras & Galih',
            'email' => 'laras.galih@uji.test',
            'event_interest' => 'Resepsi',
            'status' => ProspectStatus::Interested,
        ]);

        Project::factory()->create(['company_id' => $sales->company_id, 'prospect_id' => $prospect->id]);

        $this->assertSame(ProspectStatus::Deal, $prospect->fresh()->status);
        $this->assertTrue($prospect->fresh()->projects->isNotEmpty());
    }

    public function test_prospect_pages_render_for_admin(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $prospect = Prospect::query()->whereHas('projects')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/prospects/'.$prospect->id)
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/prospects/'.$prospect->id.'/edit')
            ->assertOk();
    }
}
