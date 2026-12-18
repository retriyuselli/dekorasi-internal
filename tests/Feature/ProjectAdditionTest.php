<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectAddition;
use App\Models\ProjectReduction;
use App\Models\VendorItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAdditionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_addition_takes_its_prices_from_the_vendor_item_and_counts_gross_profit(): void
    {
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $project = Project::query()->firstOrFail();

        $addition = ProjectAddition::query()->create([
            'project_id' => $project->id,
            'vendor_item_id' => $item->id,
            'description' => $item->name,
            'quantity' => 2,
            'cost_price' => 1000000,
            'sell_price' => 1500000,
        ]);

        $this->assertSame(1, $project->additions()->count());
        $this->assertSame($item->id, $addition->vendorItem->id);
        $this->assertSame(1000000.0, $addition->grossProfit());
    }

    public function test_reduction_is_entered_manually_with_an_amount(): void
    {
        $project = Project::query()->firstOrFail();

        $reduction = ProjectReduction::query()->create([
            'project_id' => $project->id,
            'description' => 'Potongan kesepakatan',
            'amount' => 500000,
        ]);

        $this->assertSame(1, $project->reductions()->count());
        $this->assertSame('500000.00', $reduction->amount);
    }
}
