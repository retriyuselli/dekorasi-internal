<?php

namespace Tests\Feature;

use App\Enums\NotaDinasCategory;
use App\Enums\NotaDinasStatus;
use App\Enums\OtherIncomeCategory;
use App\Filament\Pages\AccountMutations;
use App\Filament\Pages\Outgoing;
use App\Filament\Resources\Expenses\OperationalExpenseResource;
use App\Filament\Resources\Expenses\Pages\ManageProjectExpenses;
use App\Filament\Resources\Expenses\ProjectExpenseResource;
use App\Filament\Resources\NotaDinas\NotaDinasResource;
use App\Filament\Resources\NotaDinas\Pages\EditNotaDinas;
use App\Filament\Resources\NotaDinas\Pages\ListNotaDinas;
use App\Filament\Resources\NotaDinasDetails\NotaDinasDetailResource;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\ProjectExpensesRelationManager;
use App\Models\AccountMutation;
use App\Models\Expense;
use App\Models\NotaDinas;
use App\Models\OtherIncome;
use App\Models\PaymentMethodAccount;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Models\User;
use App\Support\Money;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class NotaDinasTest extends TestCase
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

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function nota(User $requester, NotaDinasCategory $category = NotaDinasCategory::Project, float $amount = 5000000): NotaDinas
    {
        $this->actingAs($requester);
        $nota = NotaDinas::query()->create(['date' => '2026-12-22', 'category' => $category, 'subject' => 'DP vendor tenda']);
        $nota->details()->create([
            'description' => 'DP tenda',
            'amount' => $amount,
            'project_id' => $category === NotaDinasCategory::Project ? Project::query()->value('id') : null,
        ]);

        return $nota->refresh();
    }

    private function approvedNota(NotaDinasCategory $category = NotaDinasCategory::Project, float $amount = 5000000): NotaDinas
    {
        $nota = $this->nota($this->user(Roles::STAFF), $category, $amount);
        $nota->submit();
        $nota->approve($this->user(Roles::DIRECTOR));

        return $nota->refresh();
    }

    private function pay(NotaDinas $nota, float $amount, ?NotaDinasCategory $type = null): Expense
    {
        return Expense::query()->create([
            'type' => $type ?? $nota->category,
            'nota_dinas_detail_id' => $nota->details()->value('id'),
            'paid_on' => '2026-12-23',
            'amount' => $amount,
            'payment_method_account_id' => $this->account->id,
        ]);
    }

    public function test_new_nota_dinas_is_a_numbered_draft_of_its_requester(): void
    {
        $staff = $this->user(Roles::STAFF);
        $nota = $this->nota($staff);

        $this->assertMatchesRegularExpression('/^ND-\d{6}-0001$/', $nota->number);
        $this->assertSame(NotaDinasStatus::Draft, $nota->status);
        $this->assertSame($staff->id, $nota->requested_by);
        $this->assertSame(5000000.0, $nota->total());
    }

    public function test_project_nota_dinas_needs_a_project_on_every_line_to_be_submitted(): void
    {
        $nota = $this->nota($this->user(Roles::STAFF));
        $nota->details()->create(['description' => 'Tanpa proyek', 'amount' => 1000]);

        $this->expectException(ValidationException::class);
        $nota->submit();
    }

    public function test_only_approvers_other_than_the_requester_can_decide(): void
    {
        $director = $this->user(Roles::DIRECTOR);
        $own = $this->nota($director);
        $own->submit();
        $this->assertFalse($own->canBeDecidedBy($director));

        $nota = $this->nota($this->user(Roles::STAFF));
        $nota->submit();
        $this->assertFalse($nota->canBeDecidedBy($this->user(Roles::FINANCE)));
        $this->assertTrue($nota->canBeDecidedBy($director));

        $nota->reject($director, 'Anggaran belum ada');
        $this->assertSame(NotaDinasStatus::Rejected, $nota->refresh()->status);
        $this->assertSame('Anggaran belum ada', $nota->rejection_reason);
    }

    public function test_submitted_nota_dinas_is_locked(): void
    {
        $nota = $this->nota($this->user(Roles::STAFF));
        $nota->submit();

        try {
            $nota->details()->first()->update(['amount' => 1]);
            $this->fail('Rincian seharusnya terkunci.');
        } catch (ValidationException) {
        }

        $this->expectException(ValidationException::class);
        $nota->update(['subject' => 'Diubah']);
    }

    public function test_expense_needs_an_approved_line_of_the_same_category(): void
    {
        $draft = $this->nota($this->user(Roles::STAFF));
        try {
            $this->pay($draft, 1000);
            $this->fail('ND draf seharusnya tidak bisa dibayar.');
        } catch (ValidationException) {
        }

        $this->expectException(ValidationException::class);
        $this->pay($this->approvedNota(), 1000, NotaDinasCategory::Operational);
    }

    public function test_payments_update_line_and_nota_status_and_cannot_overpay(): void
    {
        $nota = $this->approvedNota();
        $detail = $nota->details()->first();

        $first = $this->pay($nota, 2000000);
        $this->assertSame('Sebagian', $detail->refresh()->paymentLabel());
        $this->assertSame(NotaDinasStatus::Approved, $nota->refresh()->status);

        try {
            $this->pay($nota, 3000001);
            $this->fail('Pembayaran berlebih seharusnya ditolak.');
        } catch (ValidationException) {
        }

        $this->pay($nota, 3000000);
        $this->assertSame('Lunas', $detail->refresh()->paymentLabel());
        $this->assertSame(NotaDinasStatus::Paid, $nota->refresh()->status);

        $first->delete();
        $this->assertSame(3000000.0, (float) $detail->refresh()->paid_amount);
        $this->assertSame(NotaDinasStatus::Approved, $nota->refresh()->status);
    }

    public function test_director_approves_from_the_edit_page(): void
    {
        $nota = $this->nota($this->user(Roles::STAFF));
        $nota->submit();

        $this->actingAs($this->user(Roles::DIRECTOR));
        Livewire::test(EditNotaDinas::class, ['record' => $nota->getRouteKey()])
            ->assertActionVisible('setujui')
            ->callAction('setujui');

        $this->assertSame(NotaDinasStatus::Approved, $nota->refresh()->status);

        $this->actingAs(User::query()->where('email', 'admin@dekorasi.local')->firstOrFail());
        Livewire::test(ListNotaDinas::class)
            ->assertTableActionHidden('delete', $nota);
    }

    public function test_finance_records_a_project_expense_from_the_menu(): void
    {
        $nota = $this->approvedNota();
        $this->actingAs($this->user(Roles::FINANCE));

        Livewire::test(ManageProjectExpenses::class)
            ->callAction('create', [
                'nota_dinas_detail_id' => $nota->details()->value('id'),
                'paid_on' => '2026-12-23',
                'amount' => '5.000.000',
                'payment_method_account_id' => $this->account->id,
                'proof_path' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(NotaDinasStatus::Paid, $nota->refresh()->status);
        $this->assertSame(NotaDinasCategory::Project, Expense::query()->first()->type);
    }

    public function test_project_tab_lists_unpaid_lines_records_payment_and_feeds_actual_cost(): void
    {
        $nota = $this->approvedNota();
        $project = Project::query()->findOrFail($nota->details()->value('project_id'));
        $this->assertSame('1', ProjectExpensesRelationManager::getBadge($project, ViewProject::class));

        $this->actingAs($this->user(Roles::FINANCE));
        Livewire::test(ProjectExpensesRelationManager::class, ['ownerRecord' => $project, 'pageClass' => ViewProject::class])
            ->assertSee('Belum dibayar: 1 rincian')
            ->callTableAction('create', data: [
                'nota_dinas_detail_id' => $nota->details()->value('id'),
                'paid_on' => '2026-12-23',
                'amount' => '2.000.000',
                'payment_method_account_id' => $this->account->id,
                'proof_path' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            ])
            ->assertHasNoTableActionErrors()
            ->assertCanSeeTableRecords(Expense::query()->get());

        $this->assertSame(NotaDinasCategory::Project, Expense::query()->first()->type);
        $this->assertEqualsWithDelta(2000000, $project->profitLoss()['actual_cost'], 0.01);
        $this->assertSame('1', ProjectExpensesRelationManager::getBadge($project, ViewProject::class));

        $this->pay($nota, 3000000);
        $this->assertNull(ProjectExpensesRelationManager::getBadge($project, ViewProject::class));
    }

    public function test_all_expenses_page_lists_every_type_and_is_for_finance(): void
    {
        $this->pay($this->approvedNota(), 1250000);
        $this->pay($this->approvedNota(NotaDinasCategory::Operational), 300000, NotaDinasCategory::Operational);

        $this->actingAs($this->user(Roles::FINANCE));
        $this->get(Outgoing::getUrl())->assertOk()
            ->assertSee(Money::rupiah(1250000))
            ->assertSee(Money::rupiah(1550000));

        $this->actingAs($this->user(Roles::STAFF));
        $this->get(Outgoing::getUrl())->assertForbidden();
    }

    public function test_account_mutations_combine_income_and_expenses_into_balance(): void
    {
        $this->actingAs($this->user(Roles::FINANCE));
        OtherIncome::query()->create([
            'received_on' => '2026-12-20', 'amount' => 2000000, 'payment_method_account_id' => $this->account->id,
            'category' => OtherIncomeCategory::Rental, 'description' => 'Sewa kursi',
        ]);
        $project = Project::query()->firstOrFail();
        ProjectPayment::query()->create([
            'project_id' => $project->id, 'paid_on' => '2026-12-21', 'amount' => 500000,
            'payment_method_account_id' => $this->account->id, 'name' => 'Klien',
        ]);
        $this->pay($this->approvedNota(), 1250000);
        $this->pay($this->approvedNota(), 100000)->delete();

        $this->actingAs($this->user(Roles::FINANCE));
        $this->account->update(['opening_balance' => 1000000]);
        $this->assertEquals(2250000, AccountMutation::query()->where('payment_method_account_id', $this->account->id)->sum('amount'));

        $this->get(AccountMutations::getUrl(['filters' => ['payment_method_account_id' => ['value' => $this->account->id]]]))
            ->assertOk()->assertSee('Sewa kursi')->assertSee($project->name)->assertSee('Saldo awal')->assertSee(Money::rupiah(2250000));

        $this->actingAs($this->user(Roles::STAFF));
        $this->get(AccountMutations::getUrl())->assertForbidden();
    }

    public function test_menu_access_per_role(): void
    {
        $this->approvedNota();

        $this->actingAs($this->user(Roles::FINANCE));
        foreach ([NotaDinasResource::getUrl(), NotaDinasDetailResource::getUrl(), ProjectExpenseResource::getUrl(), OperationalExpenseResource::getUrl()] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->user(Roles::STAFF));
        $this->get(NotaDinasResource::getUrl())->assertOk();
        $this->get(ProjectExpenseResource::getUrl())->assertForbidden();
    }
}
