<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProspectStatus;
use App\Enums\QuotationStatus;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Modules\Finance\Actions\RecordPayment;
use Illuminate\Database\Seeder;

/**
 * Riwayat penjualan contoh per bulan (Januari–November tahun berjalan) untuk grafik Target vs realisasi.
 * Setiap bulan punya proyek, penawaran disetujui, invoice, dan pembayaran sendiri.
 * Pembayaran ada yang masuk di bulan yang sama dan ada yang masuk bulan berikutnya.
 */
class DecorationSalesHistorySeeder extends Seeder
{
    /** @var list<array{month: int, total: float, pay_month: int}> */
    private const MONTHS = [
        ['month' => 1, 'total' => 12000000, 'pay_month' => 1],
        ['month' => 2, 'total' => 8500000, 'pay_month' => 2],
        ['month' => 3, 'total' => 15000000, 'pay_month' => 4],
        ['month' => 4, 'total' => 9000000, 'pay_month' => 4],
        ['month' => 5, 'total' => 20000000, 'pay_month' => 5],
        ['month' => 6, 'total' => 18000000, 'pay_month' => 6],
        ['month' => 7, 'total' => 25000000, 'pay_month' => 7],
        ['month' => 8, 'total' => 9000000, 'pay_month' => 9],
        ['month' => 9, 'total' => 14000000, 'pay_month' => 9],
        ['month' => 10, 'total' => 22000000, 'pay_month' => 11],
        ['month' => 11, 'total' => 11000000, 'pay_month' => 11],
    ];

    public function run(): void
    {
        $company = Company::query()->where('email', 'admin@dekorasi.local')->firstOrFail();
        // Satu prospek hanya boleh punya satu penawaran: pakai prospek Deal yang belum punya penawaran, sisanya dibuat baru.
        $free = Prospect::query()
            ->where('company_id', $company->id)
            ->where('status', ProspectStatus::Deal)
            ->whereDoesntHave('quotations')
            ->orderBy('id')
            ->get();

        $year = now('Asia/Jakarta')->year;

        foreach (self::MONTHS as $index => $row) {
            $name = sprintf('Acara Riwayat %02d-%d', $row['month'], $year);

            if (Project::query()->where('company_id', $company->id)->where('name', $name)->exists()) {
                continue;
            }

            $prospect = $free->shift() ?? Prospect::query()->create([
                'company_id' => $company->id,
                'name' => sprintf('Klien Riwayat %02d-%d', $row['month'], $year),
                'type' => 'perorangan',
                'phone' => sprintf('0812900%05d', $row['month']),
                'status' => ProspectStatus::Deal,
                'notes' => 'Klien contoh untuk riwayat penjualan.',
            ]);

            $project = Project::query()->create([
                'company_id' => $company->id,
                'name' => $name,
                'prospect_id' => $prospect->id,
                'event_type' => 'pernikahan',
                'event_date' => sprintf('%d-%02d-20', $year, $row['month']),
                'venue' => 'Ballroom Contoh',
                'status' => ProjectStatus::Done,
                'notes' => 'Riwayat penjualan contoh (data demo).',
            ]);

            $quotation = Quotation::query()->create([
                'company_id' => $company->id,
                'prospect_id' => $prospect->id,
                'project_id' => $project->id,
                'status' => QuotationStatus::Approved,
                'issue_date' => sprintf('%d-%02d-05', $year, $row['month']),
                'valid_until' => sprintf('%d-%02d-15', $year, $row['month']),
                'discount' => 0,
                'tax_percent' => 0,
                'subtotal' => $row['total'],
                'tax_amount' => 0,
                'total' => $row['total'],
                'notes' => 'Riwayat penjualan contoh (data demo).',
            ]);

            $invoice = Invoice::query()->create([
                'company_id' => $company->id,
                'project_id' => $project->id,
                'quotation_id' => $quotation->id,
                'status' => InvoiceStatus::Unpaid,
                'issue_date' => sprintf('%d-%02d-05', $year, $row['month']),
                'due_date' => sprintf('%d-%02d-20', $year, $row['month']),
                'discount' => 0,
                'tax_percent' => 0,
                'subtotal' => $row['total'],
                'tax_amount' => 0,
                'total' => $row['total'],
                'paid_amount' => 0,
            ]);

            app(RecordPayment::class)->execute($invoice, [
                'amount' => $row['total'],
                'paid_on' => sprintf('%d-%02d-10', $year, $row['pay_month']),
                'method' => 'transfer',
                'reference' => sprintf('TRF-HIST-%02d-%d', $row['month'], $year),
                'notes' => 'Pembayaran riwayat contoh (data demo).',
            ]);
        }
    }
}
