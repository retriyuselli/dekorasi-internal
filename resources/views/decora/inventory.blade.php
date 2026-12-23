@extends('decora.layouts.profil')

@section('title', 'Gudang & Inventaris')
@section('crumb')Operasional › <b>Gudang & Inventory</b>@endsection
@section('nav-inventory', 'is-active')

@section('content')
    <style>
        .inv-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 18px; }
        .inv-head h1 { margin: 0; font-size: 1.6rem; font-weight: 700; letter-spacing: -.01em; }
        .inv-head p { margin: 4px 0 0; color: var(--pp-muted); font-size: 13px; }
        .inv-btn { color: var(--pp-side-ink); display: inline-flex; align-items: center; min-height: 40px; padding: 8px 16px; border-radius: 999px; background: var(--pp-side); color: var(--pp-side-ink); font-size: 13px; font-weight: 600; text-decoration: none; border: 0; cursor: pointer; }
        .inv-btn--ghost { background: var(--pp-card); color: var(--pp-ink); border: 1px solid var(--pp-border); font-weight: 500; }
        .inv-kpis { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); margin-bottom: 16px; }
        .inv-kpi { background: var(--pp-card); border: 1px solid var(--pp-border); border-radius: 18px; padding: 16px; box-shadow: var(--pp-shadow); }
        .inv-kpi small { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); }
        .inv-kpi strong { display: block; margin-top: 6px; font-size: 1.5rem; font-variant-numeric: tabular-nums; }
        .inv-kpi--warn strong { color: var(--pp-warn); }
        .inv-kpi--danger strong { color: var(--pp-bad); }
        .inv-grid { display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr) 320px; align-items: start; }
        .inv-card { background: var(--pp-card); border: 1px solid var(--pp-border); border-radius: 18px; padding: 18px; box-shadow: var(--pp-shadow); }
        .inv-card h2 { margin: 0 0 12px; font-size: 1rem; }
        .inv-filter { display: grid; gap: 10px; grid-template-columns: 2fr 1.3fr 1.3fr 1fr auto; align-items: end; margin-bottom: 14px; }
        .inv-filter label { display: grid; gap: 4px; font-size: 12px; color: var(--pp-muted); }
        .inv-filter input, .inv-filter select { min-height: 40px; padding: 8px 10px; border-radius: 12px; border: 1px solid var(--pp-border); background: var(--pp-page); color: var(--pp-ink); font: inherit; font-size: 13px; }
        .inv-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .inv-table th, .inv-table td { padding: 11px 10px; border-bottom: 1px solid var(--pp-border); text-align: left; vertical-align: middle; }
        .inv-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); font-weight: 600; }
        .inv-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .inv-table small { color: var(--pp-muted); font-size: 12px; }
        .inv-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; background: var(--pp-beige); }
        .inv-badge--aman { background: var(--pp-mint); }
        .inv-badge--kritis { background: var(--pp-warn-bg); color: var(--pp-warn-ink); }
        .inv-badge--habis { background: var(--pp-rose); color: var(--pp-bad-ink); }
        .inv-bar { height: 6px; border-radius: 999px; background: var(--pp-border); overflow: hidden; margin-top: 6px; }
        .inv-bar span { display: block; height: 100%; background: var(--pp-side); border-radius: 999px; }
        .inv-wh { display: grid; gap: 12px; }
        .inv-wh-row small { display: block; color: var(--pp-muted); font-size: 12px; }
        .inv-empty { padding: 28px 12px; text-align: center; color: var(--pp-muted); }
        .inv-pager { margin-top: 12px; }
        .inv-flash { margin-bottom: 14px; padding: 10px 14px; border-radius: 12px; background: var(--pp-mint); font-size: 13px; }
        @media (max-width: 1100px) { .inv-grid { grid-template-columns: 1fr; } .inv-filter { grid-template-columns: 1fr 1fr; } }
    </style>

    <header class="inv-head">
        <div>
            <h1>Gudang & Inventaris</h1>
            <p>Stok barang di semua gudang, nilainya, dan barang yang perlu diisi ulang.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="inv-btn inv-btn--ghost" href="{{ url('/admin/warehouses') }}">Kelola gudang</a>
            <a class="inv-btn" href="{{ url('/admin/items/create') }}">+ Tambah barang</a>
        </div>
    </header>

    <section class="inv-kpis" aria-label="Ringkasan inventaris">
        <article class="inv-kpi"><small>Barang aktif</small><strong>{{ $kpi['barang'] }}</strong></article>
        <article class="inv-kpi"><small>Nilai stok</small><strong>{{ \App\Support\Money::rupiah($kpi['nilai']) }}</strong></article>
        <article class="inv-kpi inv-kpi--warn"><small>Perlu restock</small><strong>{{ $kpi['kritis'] }}</strong></article>
        <article class="inv-kpi inv-kpi--danger"><small>Stok habis</small><strong>{{ $kpi['habis'] }}</strong></article>
    </section>

    <div class="inv-grid">
        <section class="inv-card">
            <h2>Daftar barang</h2>
            <form class="inv-filter" method="get" action="{{ route('decora.inventory') }}">
                <label>Cari
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama atau kode" maxlength="100">
                </label>
                <label>Kategori
                    <select name="kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $id => $name)
                            <option value="{{ $id }}" @selected($filters['kategori'] === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Gudang
                    <select name="gudang">
                        <option value="">Semua gudang</option>
                        @foreach ($warehouses as $id => $name)
                            <option value="{{ $id }}" @selected($filters['gudang'] === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select name="status">
                        <option value="">Semua</option>
                        <option value="aman" @selected($filters['status'] === 'aman')>Aman</option>
                        <option value="kritis" @selected($filters['status'] === 'kritis')>Perlu restock</option>
                        <option value="habis" @selected($filters['status'] === 'habis')>Habis</option>
                    </select>
                </label>
                <button class="inv-btn inv-btn--ghost" type="submit">Terapkan</button>
            </form>

            @if ($items->isEmpty())
                <div class="inv-empty">
                    <p><strong>Tidak ada barang yang cocok</strong></p>
                    <p>Ubah pencarian atau filter, atau tambahkan barang baru.</p>
                </div>
            @else
                <div style="overflow-x:auto">
                    <table class="inv-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Kategori</th>
                                <th class="num">Stok</th>
                                <th class="num">Minimum</th>
                                <th class="num">Nilai</th>
                                <th>Status</th>
                                <th><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                @php
                                    $stock = (float) $item->stock_total;
                                    $min = (float) $item->min_quantity;
                                    $state = $stock <= 0 ? 'habis' : ($min > 0 && $stock <= $min ? 'kritis' : 'aman');
                                    $label = ['habis' => 'Habis', 'kritis' => 'Perlu restock', 'aman' => 'Aman'][$state];
                                    $fill = $min > 0 ? min(100, round($stock / ($min * 2) * 100)) : ($stock > 0 ? 100 : 0);
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $item->name }}</strong><br>
                                        <small>{{ $item->code }} · {{ $item->lokasi_count }} lokasi</small>
                                    </td>
                                    <td>{{ $item->category?->name ?? '—' }}</td>
                                    <td class="num">
                                        {{ \App\Support\Money::quantity($stock) }} {{ $item->unit?->symbol }}
                                        <div class="inv-bar" aria-hidden="true"><span style="width: {{ $fill }}%"></span></div>
                                    </td>
                                    <td class="num">{{ $min > 0 ? \App\Support\Money::quantity($min).' '.$item->unit?->symbol : '—' }}</td>
                                    <td class="num">{{ \App\Support\Money::rupiah($item->nominal_total ?? 0) }}</td>
                                    <td><span class="inv-badge inv-badge--{{ $state }}">{{ $label }}</span></td>
                                    <td class="num"><a href="{{ url('/admin/items/'.$item->id.'/edit') }}">Edit</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('decora.partials.pager', ['paginator' => $items])
            @endif
        </section>

        <aside class="inv-card">
            <h2>Stok per gudang</h2>
            @php $maxNominal = (float) ($perGudang->max('nominal_total') ?: 0); @endphp
            @if ($perGudang->isEmpty())
                <p class="inv-empty">Belum ada gudang tercatat.</p>
            @else
                <div class="inv-wh">
                    @foreach ($perGudang as $wh)
                        <div class="inv-wh-row">
                            <strong>{{ $wh->name }}</strong>
                            <small>{{ $wh->baris_count }} barang · {{ \App\Support\Money::rupiah($wh->nominal_total ?? 0) }}</small>
                            <div class="inv-bar" aria-hidden="true"><span style="width: {{ $maxNominal > 0 ? round(((float) $wh->nominal_total) / $maxNominal * 100) : 0 }}%"></span></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
@endsection
