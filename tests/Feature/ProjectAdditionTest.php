<?php

namespace Tests\Feature;

use App\Models\PaymentMethodAccount;
use App\Models\Project;
use App\Models\ProjectAddition;
use App\Models\ProjectPayment;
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

    public function test_project_payment_stores_amount_bank_name_and_notes(): void
    {
        $project = Project::query()->firstOrFail();

        $payment = ProjectPayment::query()->create([
            'project_id' => $project->id,
            'paid_on' => '2026-12-18',
            'amount' => 2500000,
            'payment_method_account_id' => PaymentMethodAccount::query()->create([
                'name' => 'BCA Operasional',
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_name' => 'Glamour Dekorasi',
            ])->id,
            'name' => 'Nadia Kusuma',
            'notes' => 'DP 50%',
        ]);

        $this->assertSame(1, $project->payments()->count());
        $this->assertSame('2500000.00', $payment->amount);
        $this->assertSame('BCA Operasional', $payment->paymentMethodAccount->name);
    }

    public function test_profit_loss_counts_additions_and_reductions_on_top_of_approved_quotations(): void
    {
        $project = Project::query()->firstOrFail();

        ProjectAddition::query()->create([
            'project_id' => $project->id,
            'description' => 'Panggung tambahan',
            'quantity' => 2,
            'cost_price' => 1000000,
            'sell_price' => 1500000,
        ]);
        ProjectReduction::query()->create([
            'project_id' => $project->id,
            'description' => 'Potongan',
            'amount' => 500000,
        ]);
        ProjectPayment::query()->create([
            'project_id' => $project->id,
            'paid_on' => '2026-12-18',
            'amount' => 1000000,
        ]);

        $pl = $project->profitLoss();

        $this->assertSame(3000000.0, $pl['revenue_additions']);
        $this->assertSame(2000000.0, $pl['cost_additions']);
        $this->assertSame(500000.0, $pl['reductions']);
        $this->assertSame(1000000.0, $pl['paid']);
        $this->assertSame($pl['revenue'] - $pl['cost'], $pl['gross_profit']);
        $this->assertSame($pl['revenue'] - 1000000.0, $pl['outstanding']);
    }
}
