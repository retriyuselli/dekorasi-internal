<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_sales_admin_pages_render_for_admin(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $this->actingAs($admin);

        foreach (['prospects', 'projects', 'quotations', 'invoices', 'products', 'vendors'] as $resource) {
            $this->get("/admin/{$resource}")->assertOk();
        }

        $records = [
            'prospects' => Prospect::query()->firstOrFail(),
            'projects' => Project::query()->firstOrFail(),
            'quotations' => Quotation::query()->firstOrFail(),
            'invoices' => Invoice::query()->firstOrFail(),
            'products' => Product::query()->firstOrFail(),
        ];

        foreach ($records as $resource => $record) {
            $this->get("/admin/{$resource}/{$record->getKey()}")->assertOk();

            if ($resource !== 'invoices') {
                $this->get("/admin/{$resource}/{$record->getKey()}/edit")->assertOk();
            }
        }
    }
}
