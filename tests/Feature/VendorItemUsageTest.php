<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\VendorItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorItemUsageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_quotation_and_invoice_using_a_product_are_listed_for_its_vendor_item(): void
    {
        $item = VendorItem::query()->where('name', 'Tenda sarnafil 6×6 m')->firstOrFail();
        $product = Product::query()->create(['company_id' => $item->company_id, 'name' => 'Uji pemakaian', 'sell_price' => 0]);
        $product->components()->create(['vendor_item_id' => $item->id, 'quantity' => 1]);

        $quotation = Quotation::query()->create([
            'company_id' => $item->company_id,
            'prospect_id' => Prospect::query()->firstOrFail()->id,
            'project_id' => Project::query()->firstOrFail()->id,
            'issue_date' => now()->toDateString(),
        ]);
        QuotationItem::query()->create([
            'quotation_id' => $quotation->id,
            'product_id' => $product->id,
            'description' => 'Uji',
            'quantity' => 1,
            'unit_price' => 0,
            'cost_price' => 0,
            'line_total' => 0,
        ]);

        $invoice = Invoice::query()->create([
            'company_id' => $item->company_id,
            'project_id' => $quotation->project_id,
            'quotation_id' => $quotation->id,
            'issue_date' => now()->toDateString(),
        ]);
        InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'description' => 'Uji',
            'quantity' => 1,
            'unit_price' => 0,
            'cost_price' => 0,
            'line_total' => 0,
        ]);

        $this->assertContains($quotation->number, $item->quotationNumbers()->all());
        $this->assertContains($invoice->number, $item->invoiceNumbers()->all());
    }
}
