<?php

namespace Tests\Feature;

use App\Enums\OtherIncomeCategory;
use App\Filament\Pages\Income;
use App\Filament\Resources\OtherIncomes\Pages\CreateOtherIncome;
use App\Filament\Resources\PaymentMethodAccounts\Pages\CreatePaymentMethodAccount;
use App\Filament\Resources\PaymentMethodAccounts\Widgets\PaymentMethodAccountStats;
use App\Models\IncomeEntry;
use App\Models\OtherIncome;
use App\Models\PaymentMethodAccount;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Models\User;
use App\Support\Money;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IncomeTest extends TestCase
{
    use RefreshDatabase;

    private PaymentMethodAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->account = PaymentMethodAccount::query()->create([
            'name' => 'BCA Operasional', 'bank_name' => 'BCA', 'account_number' => '123', 'account_name' => 'Decora',
        ]);
    }

    private function admin(): User
    {
        return User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
    }

    private function otherIncome(array $attributes = []): OtherIncome
    {
        return OtherIncome::query()->create($attributes + [
            'received_on' => '2026-12-10',
            'amount' => 750000,
            'payment_method_account_id' => $this->account->id,
            'category' => OtherIncomeCategory::Rental,
            'description' => 'Sewa kursi',
        ]);
    }

    public function test_other_income_gets_a_number_and_recorder(): void
    {
        $this->actingAs($this->admin());

        $income = $this->otherIncome();

        $this->assertMatchesRegularExpression('/^PLL-\d{6}-0001$/', $income->number);
        $this->assertSame($this->admin()->id, $income->recorded_by);
    }

    public function test_income_combines_project_payments_and_other_income_without_trashed(): void
    {
        $project = Project::query()->firstOrFail();
        ProjectPayment::query()->create([
            'project_id' => $project->id, 'paid_on' => '2026-12-05', 'amount' => 2000000,
            'payment_method_account_id' => $this->account->id, 'name' => 'Klien',
        ]);
        $this->otherIncome();
        $this->otherIncome(['amount' => 999])->delete();

        $this->assertSame(2, IncomeEntry::query()->count());
        $this->assertEquals(2750000, IncomeEntry::query()->sum('amount'));
        $this->assertEquals(2750000, IncomeEntry::query()->where('payment_method_account_id', $this->account->id)->sum('amount'));
        $this->assertSame(1, IncomeEntry::query()->where('source', IncomeEntry::SOURCE_OTHER)->count());
    }

    public function test_payment_method_widget_sums_money_through_accounts(): void
    {
        $this->actingAs($this->admin());
        $this->otherIncome();
        $this->otherIncome(['amount' => 999])->delete();

        Livewire::test(PaymentMethodAccountStats::class)
            ->assertSee('Total masuk')
            ->assertSee(Money::rupiah(750000))
            ->assertDontSee(Money::rupiah(750999))
            ->assertSee('Rekening aktif')
            ->assertSee(Income::getUrl());
    }

    public function test_payment_method_widget_on_edit_page_counts_only_that_account_and_links_filtered(): void
    {
        $this->actingAs($this->admin());
        $other = PaymentMethodAccount::query()->create([
            'name' => 'Mandiri', 'bank_name' => 'Mandiri', 'account_number' => '456', 'account_name' => 'Decora',
        ]);
        $this->otherIncome();
        $this->otherIncome(['amount' => 1000000, 'payment_method_account_id' => $other->id, 'description' => 'Sewa lampu']);

        Livewire::test(PaymentMethodAccountStats::class, ['record' => $other])
            ->assertSee(Money::rupiah(1000000))
            ->assertDontSee(Money::rupiah(1750000))
            ->assertDontSee('Rekening aktif');

        $this->get(Income::getUrl(['filters' => ['payment_method_account_id' => ['value' => $other->id]]]))
            ->assertOk()->assertSee('Sewa lampu')->assertDontSee('Sewa kursi');
    }

    public function test_opening_balance_is_saved_from_form_and_added_to_balance(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreatePaymentMethodAccount::class)
            ->fillForm(['name' => 'BRI', 'bank_name' => 'BRI', 'account_number' => '789', 'account_name' => 'Decora', 'opening_balance' => '1.500.000'])
            ->call('create')
            ->assertHasNoFormErrors();

        $bri = PaymentMethodAccount::query()->where('name', 'BRI')->firstOrFail();
        $this->assertEquals(1500000, $bri->opening_balance);

        Livewire::test(PaymentMethodAccountStats::class, ['record' => $bri])
            ->assertSee('Termasuk saldo awal '.Money::rupiah(1500000));
    }

    public function test_income_page_is_for_finance_not_staff(): void
    {
        $this->otherIncome();

        $finance = User::factory()->create();
        $finance->assignRole(Roles::FINANCE);
        $this->actingAs($finance)->get(Income::getUrl())->assertOk()->assertSee('Sewa kursi');

        $staff = User::factory()->create();
        $staff->assignRole(Roles::STAFF);
        $this->actingAs($staff)->get(Income::getUrl())->assertForbidden();
    }

    public function test_other_income_form_rejects_zero_amount(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateOtherIncome::class)
            ->fillForm([
                'received_on' => '2026-12-10',
                'amount' => '0',
                'payment_method_account_id' => $this->account->id,
                'category' => OtherIncomeCategory::Service->value,
                'description' => 'Jasa',
            ])
            ->call('create')
            ->assertHasFormErrors(['amount']);

        Livewire::test(CreateOtherIncome::class)
            ->fillForm([
                'received_on' => '2026-12-10',
                'amount' => '1.500.000',
                'payment_method_account_id' => $this->account->id,
                'category' => OtherIncomeCategory::Service->value,
                'description' => 'Jasa',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(1500000, OtherIncome::query()->sum('amount'));
    }
}
