<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Support\ShieldPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DecoraHomeController extends Controller
{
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
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Item')), 403);

        $filters = [
            'q' => trim((string) $request->string('q')),
            'kategori' => (string) $request->string('kategori'),
            'gudang' => (string) $request->string('gudang'),
            'status' => (string) $request->string('status'),
        ];

        // Total stok semua gudang per barang, dipakai untuk filter status dan indikator.
        $stockSql = '(select coalesce(sum(s.quantity), 0) from stocks s where s.item_id = items.id)';

        $items = Item::query()
            ->with(['category', 'unit'])
            ->withSum('stocks as stock_total', 'quantity')
            ->withSum('stocks as nominal_total', 'nominal')
            ->withCount('stocks as lokasi_count')
            ->when($filters['q'] !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%'.$filters['q'].'%')
                ->orWhere('code', 'like', '%'.$filters['q'].'%')))
            ->when($filters['kategori'] !== '', fn ($query) => $query->where('category_id', $filters['kategori']))
            ->when($filters['gudang'] !== '', fn ($query) => $query->whereHas('stocks', fn ($s) => $s->where('warehouse_id', $filters['gudang'])))
            ->when($filters['status'] === 'habis', fn ($query) => $query->whereRaw("$stockSql <= 0"))
            ->when($filters['status'] === 'kritis', fn ($query) => $query->where('min_quantity', '>', 0)->whereRaw("$stockSql <= items.min_quantity"))
            ->when($filters['status'] === 'aman', fn ($query) => $query->whereRaw("$stockSql > 0")->whereRaw("$stockSql > items.min_quantity"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $critical = Item::query()
            ->where('min_quantity', '>', 0)
            ->whereRaw("$stockSql <= items.min_quantity");

        return view('decora.inventory', [
            'items' => $items,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'warehouses' => Warehouse::query()->orderBy('name')->pluck('name', 'id'),
            'kpi' => [
                'barang' => Item::query()->where('is_active', true)->count(),
                'nilai' => (float) Stock::query()->sum('nominal'),
                'kritis' => (clone $critical)->count(),
                'habis' => Item::query()->whereRaw("$stockSql <= 0")->count(),
            ],
            'perGudang' => Warehouse::query()
                ->withSum('stocks as nominal_total', 'nominal')
                ->withCount('stocks as baris_count')
                ->orderByDesc('nominal_total')
                ->get(),
        ]);
    }
}
