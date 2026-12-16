<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\ProjectsRelationManager;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\QuotationsRelationManager;
use App\Models\Customer;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerProjectRelationTabsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function superAdmin(): User
    {
        return User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();
    }

    public function test_customer_page_lists_its_projects(): void
    {
        $user = $this->superAdmin();
        $customer = Customer::factory()->create();
        $project = Project::factory()->create(['customer_id' => $customer->id, 'name' => 'Resepsi Rina']);
        $otherProject = Project::factory()->create(['name' => 'Acara milik pelanggan lain']);

        Livewire::actingAs($user)
            ->test(ProjectsRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class])
            ->assertCanSeeTableRecords([$project])
            ->assertCanNotSeeTableRecords([$otherProject]);
    }

    public function test_project_page_lists_its_quotations(): void
    {
        $user = $this->superAdmin();
        $quotation = Quotation::query()->whereNotNull('project_id')->firstOrFail();
        $project = $quotation->project;
        $otherQuotation = Quotation::query()->where('project_id', '!=', $project->id)->firstOrFail();

        Livewire::actingAs($user)
            ->test(QuotationsRelationManager::class, ['ownerRecord' => $project, 'pageClass' => ViewProject::class])
            ->assertCanSeeTableRecords([$quotation])
            ->assertCanNotSeeTableRecords([$otherQuotation]);
    }
}
