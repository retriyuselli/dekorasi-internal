<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Prospect;
use App\Models\Vendor;
use App\Support\Money;
use App\Support\ShieldPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Daftar Prospek, Produk, dan Vendor di luar Filament. Hanya membaca; pengubahan data tetap di panel admin.
 */
class DecoraDaftarController extends Controller
{
    public function prospek(Request $request): View
    {
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Prospect')), 403);

        $items = $this->search(Prospect::query(), $request, ['name', 'phone', 'event_interest'])
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Prospect $p): array => [
                $p->name,
                $p->type->label(),
                $p->phone ?? '—',
                $p->event_interest ?? '—',
                $p->status->label(),
            ]);

        return $this->render('Prospek', $request, $items, ['Nama', 'Jenis', 'Telepon', 'Minat acara', 'Status'], 'prospects');
    }

    public function produk(Request $request): View
    {
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Product')), 403);

        $items = $this->search(Product::query()->with('category'), $request, ['name', 'code'])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $p): array => [
                $p->code ?? '—',
                $p->name,
                $p->category?->name ?? '—',
                Money::rupiah($p->sell_price),
            ]);

        return $this->render('Produk', $request, $items, ['Kode', 'Nama', 'Kategori', 'Harga jual'], 'products');
    }

    public function vendor(Request $request): View
    {
        abort_unless($request->user()->can(ShieldPermission::make('viewAny', 'Vendor')), 403);

        $items = $this->search(Vendor::query(), $request, ['name', 'contact_person', 'phone'])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Vendor $v): array => [
                $v->name,
                $v->category?->label() ?? '—',
                $v->contact_person ?? '—',
                $v->phone ?? '—',
            ]);

        return $this->render('Vendor', $request, $items, ['Nama', 'Kategori', 'Kontak', 'Telepon'], 'vendors');
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $columns
     * @return Builder<Model>
     */
    private function search($query, Request $request, array $columns)
    {
        $q = trim((string) $request->query('q'));

        return $query->when($q !== '', function ($query) use ($q, $columns): void {
            $query->where(function ($query) use ($q, $columns): void {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', '%'.$q.'%');
                }
            });
        });
    }

    private function render(string $title, Request $request, $items, array $headers, string $adminPath): View
    {
        return view('decora.daftar.index', [
            'title' => $title,
            'headers' => $headers,
            'items' => $items,
            'q' => (string) $request->query('q'),
            'adminUrl' => url('/admin/'.$adminPath),
        ]);
    }
}
