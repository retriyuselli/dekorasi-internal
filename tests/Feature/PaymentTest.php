<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Modules\Finance\Actions\RecordPayment;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeded_invoice_is_half_paid_through_a_down_payment(): void
    {
        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(InvoiceStatus::Partial, $invoice->status);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame(round((float) $invoice->total / 2, 2), (float) $invoice->paid_amount);
        $this->assertStringStartsWith('BYR-', $invoice->payments()->firstOrFail()->number);
    }

    public function test_paying_the_remaining_balance_marks_the_invoice_as_paid(): void
    {
        $invoice = Invoice::query()->firstOrFail();

        app(RecordPayment::class)->execute($invoice, [
            'amount' => $invoice->balance(),
            'paid_on' => now()->toDateString(),
            'method' => 'tunai',
        ]);

        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame(0.0, $invoice->balance());
    }

    public function test_payment_cannot_exceed_the_remaining_balance(): void
    {
        $invoice = Invoice::query()->firstOrFail();

        $this->expectException(ValidationException::class);

        app(RecordPayment::class)->execute($invoice, [
            'amount' => $invoice->balance() + 1,
            'paid_on' => now()->toDateString(),
            'method' => 'transfer',
        ]);
    }

    public function test_cancelled_invoice_does_not_accept_payments(): void
    {
        $invoice = Invoice::query()->firstOrFail();
        $invoice->forceFill(['status' => InvoiceStatus::Cancelled])->saveQuietly();

        $this->expectException(ValidationException::class);

        app(RecordPayment::class)->execute($invoice->refresh(), [
            'amount' => 1000,
            'paid_on' => now()->toDateString(),
            'method' => 'transfer',
        ]);
    }

    public function test_removing_a_payment_recalculates_the_invoice(): void
    {
        $invoice = Invoice::query()->firstOrFail();
        $payment = $invoice->payments()->firstOrFail();

        $payment->delete();
        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame(0.0, (float) $invoice->paid_amount);
        $this->assertSame((float) $invoice->total, $invoice->balance());
    }

    public function test_only_finance_can_record_payments(): void
    {
        $finance = User::query()->where('email', 'keuangan.hendra@dekorasi.local')->firstOrFail();
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();

        $this->assertTrue($finance->can('create', Payment::class));
        $this->assertFalse($sales->can('create', Payment::class));
        $this->assertTrue($sales->can('viewAny', Payment::class));
    }

    public function test_dashboard_shows_this_months_revenue_to_the_director(): void
    {
        $director = User::query()->where('email', 'direktur@dekorasi.local')->firstOrFail();
        $staff = User::query()->where('email', 'staf.putri@dekorasi.local')->firstOrFail();

        $expected = Money::rupiah(Payment::query()
            ->whereBetween('paid_on', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount'));

        $this->actingAs($director)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee($expected)
            ->assertSee('Pembayaran yang tercatat bulan ini');

        $this->actingAs($staff)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Grafik pendapatan hanya tampil bagi peran yang boleh melihat pembayaran.');
    }
}
