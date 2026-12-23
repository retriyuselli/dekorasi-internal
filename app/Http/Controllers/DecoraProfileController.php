<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProspectStatus;
use App\Enums\QuotationStatus;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Quotation;
use App\Models\Warehouse;
use App\Support\DecoraModules;
use App\Support\Money;
use App\Support\ShieldPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

class DecoraProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $now = now('Asia/Jakarta');

        $canProspect = $user->can(ShieldPermission::make('viewAny', 'Prospect'));
        $canProject = $user->can(ShieldPermission::make('viewAny', 'Project'));
        $canQuotation = $user->can(ShieldPermission::make('viewAny', 'Quotation'));
        $canInvoice = $user->can(ShieldPermission::make('viewAny', 'Invoice'));

        $quotationsWaiting = $canQuotation
            ? Quotation::query()->where('status', QuotationStatus::Sent)->with('prospect')->latest('issue_date')
            : Quotation::query()->whereRaw('1 = 0');
        $openInvoices = Invoice::query()->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial]);
        $invoicesOpen = $canInvoice ? $openInvoices->with('project')->latest('due_date') : Invoice::query()->whereRaw('1 = 0');

        $stats = [];
        if ($canProspect) {
            $stats[] = ['label' => 'Prospek baru', 'value' => Prospect::query()->where('status', ProspectStatus::New)->count(), 'tone' => 'mint'];
        }
        if ($canQuotation) {
            $stats[] = ['label' => 'Penawaran menunggu', 'value' => $quotationsWaiting->count(), 'tone' => 'sand'];
        }
        if ($canProject) {
            $stats[] = ['label' => 'Proyek berjalan', 'value' => Project::query()->where('status', ProjectStatus::InProgress)->count(), 'tone' => 'lilac'];
            $stats[] = ['label' => 'Proyek pending', 'value' => Project::query()->where('status', ProjectStatus::Pending)->count(), 'tone' => 'rose'];
        }
        if ($canInvoice) {
            $stats[] = ['label' => 'Invoice belum lunas', 'value' => (clone $openInvoices)->count(), 'tone' => 'beige'];
            $stats[] = ['label' => 'Tagihan terbuka', 'value' => Money::rupiah((float) (clone $openInvoices)->reorder()->selectRaw('COALESCE(SUM(total - paid_amount), 0) as sisa')->value('sisa')), 'tone' => 'slate'];
        }

        return view('decora.profil', array_merge($this->dashboardData($request), [
            'user' => $user,
            'greeting' => $now->hour < 11 ? 'Selamat pagi' : ($now->hour < 15 ? 'Selamat siang' : ($now->hour < 18 ? 'Selamat sore' : 'Selamat malam')),
            'initials' => collect(explode(' ', (string) $user->name))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''),
            'firstName' => explode(' ', trim((string) $user->name))[0] ?? $user->name,
            'dateLabel' => $now->locale('id')->translatedFormat('l, j F Y'),
            'roles' => $user->getRoleNames(),
            'stats' => $stats,
            'canQuotation' => $canQuotation,
            'canInvoice' => $canInvoice,
            'quotationsWaiting' => $quotationsWaiting->limit(5)->get(),
            'invoicesOpen' => $invoicesOpen->limit(5)->get(),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function dashboardData(Request $request): array
    {
        $user = $request->user();
        $canSeeWarehouses = $user->can(ShieldPermission::make('viewAny', 'Warehouse'));
        $canSeeItems = $user->can(ShieldPermission::make('viewAny', 'Item'));
        $canSeeActivities = $user->can(ShieldPermission::make('viewAny', 'Activity'));
        $canSeeProjects = $user->can(ShieldPermission::make('viewAny', 'Project'))
            && Schema::hasTable('projects');
        $canSeeRevenue = $user->can(ShieldPermission::make('viewAny', 'OtherIncome'))
            && Schema::hasTable('other_incomes');
        $canSeeQuotations = $user->can(ShieldPermission::make('viewAny', 'Quotation'))
            && Schema::hasTable('quotations');

        return [
            'canSeeActivities' => $canSeeActivities,
            'activities' => $canSeeActivities ? $this->activities() : collect(),
            'canSeeWarehouses' => $canSeeWarehouses,
            'warehouseCount' => $canSeeWarehouses && Schema::hasTable('warehouses')
                ? Warehouse::query()->count()
                : 0,
            'canSeeProjects' => $canSeeProjects,
            'activeProjectCount' => $canSeeProjects
                ? Project::query()->whereIn('status', ProjectStatus::activeCases())->count()
                : 0,
            'upcomingProjects' => $canSeeProjects
                ? Project::query()
                    ->with('prospect')
                    ->whereIn('status', ProjectStatus::openCases())
                    ->whereDate('event_date', '>=', now('Asia/Jakarta')->toDateString())
                    ->orderBy('event_date')
                    ->limit(5)
                    ->get()
                : collect(),
            'canSeeQuotations' => $canSeeQuotations,
            'pendingQuotationCount' => $canSeeQuotations
                ? Quotation::query()->where('status', QuotationStatus::Sent)->count()
                : 0,
            'canSeeRevenue' => $canSeeRevenue,
            'revenueThisMonth' => $canSeeRevenue ? $this->revenueBetween(now('Asia/Jakarta')->startOfMonth(), now('Asia/Jakarta')->endOfMonth()) : 0.0,
            'revenueByMonth' => $canSeeRevenue ? $this->revenueByMonthOfYear() : [],
            'canSeeItems' => $canSeeItems,
            'lowStock' => $canSeeItems ? $this->lowStockItems() : collect(),
            'modules' => [
                'inventory' => DecoraModules::inventory(),
            ],
        ];
    }

    private function revenueBetween(\DateTimeInterface $from, \DateTimeInterface $until): float
    {
        // Pemasukan = pembayaran proyek + pendapatan lain (bukan pembayaran invoice, agar tidak dobel).
        return (float) IncomeEntry::query()
            ->whereBetween('date', [$from, $until])
            ->sum('amount');
    }

    /**
     * Barang yang total stoknya di semua gudang sudah sama dengan atau di bawah stok minimum.
     *
     * @return Collection<int, array{name: string, code: string, stock: float, min: float, unit: string}>
     */
    private function lowStockItems(): Collection
    {
        return Item::query()
            ->with('unit')
            ->where('is_active', true)
            ->where('min_quantity', '>', 0)
            ->withSum('stocks as stock_total', 'quantity')
            ->get()
            ->filter(fn (Item $item): bool => (float) $item->stock_total <= (float) $item->min_quantity)
            ->sortBy(fn (Item $item): float => (float) $item->stock_total - (float) $item->min_quantity)
            ->take(5)
            ->values()
            ->map(fn (Item $item): array => [
                'name' => $item->name,
                'code' => $item->code,
                'stock' => (float) $item->stock_total,
                'min' => (float) $item->min_quantity,
                'unit' => $item->unit?->symbol ?? '',
            ]);
    }

    /**
     * Target = total tagihan (invoice) yang terbit di bulan itu, realisasi = pembayaran masuk di bulan itu.
     *
     * @return list<array{label: string, target: float, value: float}>
     */
    private function revenueByMonthOfYear(): array
    {
        $startOfYear = now('Asia/Jakarta')->startOfYear();

        return collect(range(0, 11))
            ->map(function (int $offset) use ($startOfYear): array {
                $month = $startOfYear->copy()->addMonths($offset);
                $from = $month->copy()->startOfMonth();
                $until = $month->copy()->endOfMonth();

                return [
                    'label' => $month->locale('id')->isoFormat('MMM'),
                    'target' => (float) Invoice::query()
                        ->whereBetween('issue_date', [$from, $until])
                        ->where('status', '!=', InvoiceStatus::Cancelled)
                        ->sum('total'),
                    'value' => $this->revenueBetween($from, $until),
                ];
            })
            ->all();
    }

    /**
     * @return Collection<int, array{label: string, subject: string, actor: string, time: string}>
     */
    private function activities(): Collection
    {
        if (! Schema::hasTable('activity_log')) {
            return collect();
        }

        return Activity::query()
            ->with(['causer', 'subject'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(function (Activity $activity): array {
                $name = $activity->subject?->name;
                $type = match (class_basename((string) $activity->subject_type)) {
                    'Prospect' => 'Prospek',
                    'Project' => 'Proyek',
                    'Quotation' => 'Penawaran',
                    'Invoice' => 'Invoice',
                    'Payment' => 'Pembayaran',
                    'Vendor' => 'Vendor',
                    'VendorItem' => 'Harga vendor',
                    'VendorDocument' => 'Dokumen vendor',
                    'Category' => 'Kategori',
                    'Unit' => 'Satuan',
                    'Warehouse' => 'Gudang',
                    'Item' => 'Barang',
                    'WarehouseLocation' => 'Penempatan',
                    'Stock' => 'Isi gudang',
                    'User' => 'Pengguna',
                    'Company' => 'Perusahaan',
                    default => 'Data',
                };

                return [
                    'label' => match ((string) $activity->event) {
                        'created' => 'Dibuat',
                        'updated' => 'Diubah',
                        'deleted' => 'Dihapus',
                        'restored' => 'Dipulihkan',
                        default => $activity->event !== null && $activity->event !== ''
                            ? str($activity->event)->headline()->toString()
                            : 'Perubahan',
                    },
                    'subject' => filled($name) ? $type.': '.$name : $type,
                    'actor' => $activity->causer?->name ?: 'Sistem',
                    'time' => $activity->created_at?->locale('id')->diffForHumans() ?? '',
                ];
            });
    }
}
