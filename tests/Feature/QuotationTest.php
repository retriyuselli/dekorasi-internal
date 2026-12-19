<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\ProspectStatus;
use App\Enums\QuotationStatus;
use App\Filament\Resources\Quotations\Pages\CreateQuotation;
use App\Filament\Resources\Quotations\Pages\EditQuotation;
use App\Filament\Resources\Quotations\Pages\ListQuotations;
use App\Models\Invoice;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Models\User;
use App\Models\VendorItem;
use App\Modules\Sales\Actions\CalculateDocumentTotals;
use App\Modules\Sales\Actions\CreateInvoiceFromQuotation;
use App\Modules\Sales\Actions\CreateProjectFromQuotation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class QuotationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_totals_apply_discount_before_tax_and_skip_blank_rows(): void
    {
        $totals = CalculateDocumentTotals::execute([
            ['description' => 'Backdrop', 'quantity' => 2, 'unit_price' => 500000, 'cost_price' => 300000],
            ['description' => 'Kursi', 'quantity' => 1, 'unit_price' => 250000, 'cost_price' => 100000],
            ['description' => '   ', 'quantity' => 5, 'unit_price' => 999999, 'cost_price' => 0],
        ], 50000, 10);

        $this->assertCount(2, $totals['lines']);
        $this->assertSame(1250000.0, $totals['subtotal']);
        $this->assertSame(50000.0, $totals['discount']);
        $this->assertSame(120000.0, $totals['tax_amount']);
        $this->assertSame(1320000.0, $totals['total']);
        $this->assertSame([1, 2], array_column($totals['lines'], 'sort_order'));
    }

    public function test_sales_creates_a_quotation_with_numbered_lines_totals_and_gross_profit(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $prospect = Prospect::query()->where('name', 'Budi Santoso')->firstOrFail();
        $vendorItem = VendorItem::query()->orderBy('id')->firstOrFail();

        Livewire::actingAs($sales)
            ->test(CreateQuotation::class)
            ->fillForm([
                'prospect_id' => $prospect->id,
                'status' => QuotationStatus::Draft->value,
                'issue_date' => now()->toDateString(),
                'discount' => 0,
                'tax_percent' => 11,
                'items' => [
                    ['vendor_item_id' => $vendorItem->id, 'description' => $vendorItem->name, 'quantity' => 2, 'unit_price' => 500000, 'cost_price' => 300000],
                    ['vendor_item_id' => null, 'description' => 'Jasa pemasangan', 'quantity' => 1, 'unit_price' => 1000000, 'cost_price' => 400000],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $quotation = Quotation::query()->where('prospect_id', $prospect->id)->latest('id')->firstOrFail();
        $this->assertNull($quotation->project_id);

        $this->assertStringStartsWith('PNW-'.now()->format('Ym').'-', $quotation->number);
        $this->assertSame(2000000.0, (float) $quotation->subtotal);
        $this->assertSame(220000.0, (float) $quotation->tax_amount);
        $this->assertSame(2220000.0, (float) $quotation->total);
        $this->assertCount(2, $quotation->items);
        $this->assertSame($vendorItem->name, $quotation->items->first()->description);
        // (500.000 - 300.000) x 2 + (1.000.000 - 400.000) x 1
        $this->assertSame(1000000.0, $quotation->grossProfit());
    }

    public function test_approved_quotation_becomes_one_invoice_with_copied_lines(): void
    {
        $quotation = Quotation::query()
            ->where('status', QuotationStatus::Approved)
            ->whereDoesntHave('invoice')
            ->firstOrFail();

        $invoice = app(CreateInvoiceFromQuotation::class)->execute($quotation);

        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame($quotation->id, $invoice->quotation_id);
        $this->assertSame((float) $quotation->total, (float) $invoice->total);
        $this->assertSame($quotation->items->count(), $invoice->items()->count());
        $this->assertStringStartsWith('INV-', $invoice->number);

        $this->expectException(ValidationException::class);
        app(CreateInvoiceFromQuotation::class)->execute($quotation);
    }

    public function test_draft_quotation_cannot_be_invoiced_before_approval(): void
    {
        $draft = Quotation::query()->where('status', QuotationStatus::Sent)->firstOrFail();

        $this->expectException(ValidationException::class);
        app(CreateInvoiceFromQuotation::class)->execute($draft);
    }

    public function test_approved_quotation_cannot_be_edited(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $approved = Quotation::query()->where('status', QuotationStatus::Approved)->firstOrFail();

        $this->actingAs($sales)->get('/admin/quotations/'.$approved->id.'/edit')->assertForbidden();
    }

    public function test_super_admin_can_edit_approved_quotation(): void
    {
        $admin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();
        $approved = Quotation::query()->where('status', QuotationStatus::Approved)->firstOrFail();

        $this->actingAs($admin)->get('/admin/quotations/'.$approved->id.'/edit')->assertOk();
    }

    public function test_print_is_limited_to_roles_that_can_view_the_quotation(): void
    {
        $sent = Quotation::query()->where('status', QuotationStatus::Sent)->firstOrFail();
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $staff = User::query()->where('email', 'staf.putri@dekorasi.local')->firstOrFail();

        $this->actingAs($staff)->get('/cetak/penawaran/'.$sent->id)->assertForbidden();

        $this->actingAs($sales)
            ->get('/cetak/penawaran/'.$sent->id)
            ->assertOk()
            ->assertSee($sent->number)
            ->assertSee('PENAWARAN HARGA')
            ->assertDontSee('Harga modal')
            ->assertDontSee('Laba kotor');
    }

    public function test_dashboard_counts_quotations_waiting_for_the_client(): void
    {
        $director = User::query()->where('email', 'direktur@dekorasi.local')->firstOrFail();

        $this->actingAs($director)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Penawaran Berjalan')
            ->assertSee('Dikirim, menunggu keputusan klien');

        $this->assertSame(
            1,
            Quotation::query()->where('status', QuotationStatus::Sent)->count(),
        );
    }

    public function test_invoice_list_is_gone_and_invoices_open_from_the_project(): void
    {
        $finance = User::query()->where('email', 'keuangan.hendra@dekorasi.local')->firstOrFail();
        $invoice = Invoice::query()->firstOrFail();

        $this->actingAs($finance)->get('/admin/invoices')->assertForbidden();
        $this->actingAs($finance)->get('/admin/invoices/'.$invoice->getKey())->assertOk();
    }

    public function test_quotation_pages_render_for_editing_and_viewing(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $director = User::query()->where('email', 'direktur@dekorasi.local')->firstOrFail();
        $sent = Quotation::query()->where('status', QuotationStatus::Sent)->firstOrFail();

        $editor = Livewire::actingAs($sales)->test(EditQuotation::class, ['record' => $sent->getRouteKey()]);
        $filled = array_values($editor->get('data')['items']);
        $this->assertSame($sent->items->first()->description, $filled[0]['description']);
        $this->assertSame($sent->items->count(), count($filled));

        $this->actingAs($director)
            ->get('/admin/quotations/'.$sent->id)
            ->assertOk()
            ->assertSee($sent->number)
            ->assertSee('Laba kotor');
    }

    public function test_quotation_can_be_made_for_a_prospect_before_any_project_exists(): void
    {
        $sales = User::query()->where('email', 'sales.dimas@dekorasi.local')->firstOrFail();
        $prospect = Prospect::query()->where('name', 'Budi Santoso')->firstOrFail();
        $vendorItem = VendorItem::query()->orderBy('id')->firstOrFail();

        Livewire::actingAs($sales)
            ->test(CreateQuotation::class)
            ->fillForm([
                'prospect_id' => $prospect->id,
                'status' => QuotationStatus::Draft->value,
                'issue_date' => now()->toDateString(),
                'discount' => 0,
                'tax_percent' => 0,
                'items' => [
                    ['vendor_item_id' => $vendorItem->id, 'description' => $vendorItem->name, 'quantity' => 1, 'unit_price' => 500000, 'cost_price' => 300000],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $quotation = Quotation::query()->where('prospect_id', $prospect->id)->whereNull('project_id')->latest('id')->firstOrFail();

        $this->assertSame($prospect->id, $quotation->prospect_id);
    }

    public function test_approved_quotation_without_project_cannot_be_invoiced(): void
    {
        $prospect = Prospect::query()->where('name', 'Ayu & Fajar')->firstOrFail();
        $quotation = Quotation::query()->where('prospect_id', $prospect->id)->firstOrFail();
        $quotation->forceFill(['status' => QuotationStatus::Approved])->save();

        $this->expectException(ValidationException::class);
        app(CreateInvoiceFromQuotation::class)->execute($quotation->fresh());
    }

    public function test_creating_a_project_from_an_approved_quotation_turns_the_prospect_into_a_deal(): void
    {
        $prospect = Prospect::query()->where('name', 'Ayu & Fajar')->firstOrFail();
        $quotation = Quotation::query()->where('prospect_id', $prospect->id)->firstOrFail();
        $quotation->forceFill(['status' => QuotationStatus::Approved])->save();

        $project = app(CreateProjectFromQuotation::class)->execute($quotation->fresh(), [
            'name' => 'Pernikahan Ayu & Fajar',
            'event_type' => 'pernikahan',
            'event_date' => now()->addMonths(2)->toDateString(),
            'venue' => 'Royal Ambarrukmo',
        ]);

        $this->assertSame($project->id, $quotation->fresh()->project_id);
        $this->assertSame($prospect->id, $project->prospect_id);
        $this->assertSame(ProspectStatus::Deal, $prospect->fresh()->status);
        $this->assertSame(
            $project->id,
            app(CreateInvoiceFromQuotation::class)->execute($quotation->fresh())->project_id,
        );
    }

    public function test_quotation_linked_to_a_project_cannot_be_deleted(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $linked = Quotation::query()->whereNotNull('project_id')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ListQuotations::class)
            ->assertTableActionDisabled('delete', $linked);

        Livewire::actingAs($admin)
            ->test(ListQuotations::class)
            ->callTableBulkAction('delete', [$linked])
            ->assertNotified('Sebagian penawaran tidak bisa dihapus');

        $this->assertNotSoftDeleted($linked);
    }

    public function test_quotation_print_page_embeds_the_document_inside_filament(): void
    {
        $admin = User::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        $quotation = Quotation::query()->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/quotations/'.$quotation->id.'/cetak')
            ->assertOk()
            ->assertSee('src="'.route('decora.print.quotation', $quotation).'"', false);
    }
}
