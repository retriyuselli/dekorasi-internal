<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Warehouse;
use App\Support\DecoraModules;
use App\Support\ShieldPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

class DecoraHomeController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $canSeeWarehouses = $user->can(ShieldPermission::make('viewAny', 'Warehouse'));
        $canSeeActivities = $user->can(ShieldPermission::make('viewAny', 'Activity'));
        $canSeeProjects = $user->can(ShieldPermission::make('viewAny', 'Project'))
            && Schema::hasTable('projects');
        $canSeeRevenue = $user->can(ShieldPermission::make('viewAny', 'Payment'))
            && Schema::hasTable('payments');
        $canSeeQuotations = $user->can(ShieldPermission::make('viewAny', 'Quotation'))
            && Schema::hasTable('quotations');

        return view('decora.dashboard', [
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
                    ->with('customer')
                    ->whereIn('status', ProjectStatus::openCases())
                    ->whereDate('event_date', '>=', today())
                    ->orderBy('event_date')
                    ->limit(5)
                    ->get()
                : collect(),
            'canSeeQuotations' => $canSeeQuotations,
            'pendingQuotationCount' => $canSeeQuotations
                ? Quotation::query()->where('status', QuotationStatus::Sent)->count()
                : 0,
            'canSeeRevenue' => $canSeeRevenue,
            'revenueThisMonth' => $canSeeRevenue ? $this->revenueBetween(now()->startOfMonth(), now()->endOfMonth()) : 0.0,
            'revenueByMonth' => $canSeeRevenue ? $this->revenueByMonthOfYear() : [],
            'modules' => [
                'inventory' => DecoraModules::inventory(),
            ],
        ]);
    }

    public function module(string $module): View
    {
        $pages = [
            'proyek' => 'Proyek Dekorasi',
            'logistik' => 'Logistik',
            'crew' => 'Crew & Produksi',
            'penawaran' => 'Penawaran & Invoice',
            'laporan' => 'Laporan',
        ];

        abort_unless(isset($pages[$module]), 404);

        return view('decora.module', [
            'title' => $pages[$module],
        ]);
    }

    public function inventory(Request $request): View
    {
        return view('decora.inventory', [
            'warehouseCount' => Schema::hasTable('warehouses') ? Warehouse::query()->count() : 0,
            'categories' => Schema::hasTable('categories')
                ? Category::query()->orderBy('name')->pluck('name', 'id')
                : collect(),
            'warehouses' => Schema::hasTable('warehouses')
                ? Warehouse::query()->orderBy('name')->pluck('name', 'id')
                : collect(),
            'filters' => [
                'q' => (string) $request->string('q'),
                'kategori' => (string) $request->string('kategori'),
                'gudang' => (string) $request->string('gudang'),
                'status' => (string) $request->string('status'),
            ],
            'moduleReady' => DecoraModules::inventory(),
        ]);
    }

    private function revenueBetween(\DateTimeInterface $from, \DateTimeInterface $until): float
    {
        return (float) Payment::query()
            ->whereBetween('paid_on', [$from, $until])
            ->sum('amount');
    }

    /**
     * @return list<array{label: string, value: float}>
     */
    private function revenueByMonthOfYear(): array
    {
        $startOfYear = now()->startOfYear();

        return collect(range(0, 11))
            ->map(function (int $offset) use ($startOfYear): array {
                $month = $startOfYear->copy()->addMonths($offset);

                return [
                    'label' => $month->locale('id')->isoFormat('MMM'),
                    'value' => $this->revenueBetween($month->copy()->startOfMonth(), $month->copy()->endOfMonth()),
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
                    'Customer' => 'Pelanggan',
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
