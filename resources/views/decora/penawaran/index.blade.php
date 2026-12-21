@extends('decora.layouts.profil')

@section('title', 'Penawaran')
@section('crumb')Penawaran › <b>Daftar</b>@endsection

@section('content')
    <style>
        .pq-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        .pq-head h1 { margin: 0; font-size: 1.5rem; font-weight: 700; }
        .pq-sub { margin: 4px 0 0; color: var(--pp-muted); font-size: 14px; }
        .pq-filter { display: flex; flex-wrap: wrap; gap: 6px; }
        .pq-filter a { padding: 6px 12px; border-radius: 999px; background: var(--pp-card); border: 1px solid var(--pp-border); color: var(--pp-ink); text-decoration: none; font-size: 12px; }
        .pq-filter a.is-active { background: var(--pp-side); color: var(--pp-side-ink); border-color: transparent; }
        .pq-table { width: 100%; border-collapse: collapse; background: var(--pp-card); border-radius: 18px; overflow: hidden; box-shadow: var(--pp-shadow); }
        .pq-table th, .pq-table td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--pp-border); font-size: 13px; }
        .pq-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); }
        .pq-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pq-table a { color: var(--pp-ink); font-weight: 600; text-decoration: none; }
        .pq-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--pp-beige); font-size: 12px; }
        .pq-flash { margin-bottom: 14px; padding: 10px 14px; border-radius: 12px; background: var(--pp-mint); font-size: 13px; }
        .pq-flash--error { background: var(--pp-rose); }
        .pq-empty { padding: 24px; text-align: center; color: var(--pp-muted); }
        .seg { display: inline-flex; padding: 4px; gap: 2px; border-radius: 999px; background: rgba(255,255,255,.55); border: 1px solid var(--pp-border); }
        .seg a { padding: 7px 18px; border-radius: 999px; color: var(--pp-muted); font-size: 13px; font-weight: 600; text-decoration: none; }
        .seg a.is-active { background: var(--pp-side); color: var(--pp-side-ink); }
        .pq-bar { display: flex; justify-content: flex-end; margin-bottom: 14px; }
        .pq-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
        .pq-card { background: var(--pp-card); border-radius: 18px; padding: 18px; box-shadow: var(--pp-shadow); display: flex; flex-direction: column; gap: 8px; color: inherit; text-decoration: none; }
        a.pq-card:hover { box-shadow: 0 2px 6px rgba(46,43,39,.08), 0 16px 34px rgba(46,43,39,.14); }
        .pq-card strong { font-size: 15px; }
        .pq-card .muted { color: var(--pp-muted); font-size: 13px; }
        .pq-card .total { font-size: 15px; font-weight: 700; font-variant-numeric: tabular-nums; }
    </style>

    <div class="pq-head">
        <div>
            <h1>Penawaran</h1>
            <p class="pq-sub">Daftar penawaran harga yang dibuat untuk prospek beserta statusnya.</p>
        </div>
        <nav class="pq-filter" aria-label="Filter status">
            <a href="{{ route('decora.penawaran.index') }}" class="{{ $status ? '' : 'is-active' }}">Semua</a>
            @foreach ($statuses as $item)
                <a href="{{ route('decora.penawaran.index', ['status' => $item->value]) }}" class="{{ $status === $item->value ? 'is-active' : '' }}">{{ $item->label() }}</a>
            @endforeach
        </nav>
    </div>

    @if (session('status'))<div class="pq-flash">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="pq-flash pq-flash--error">{{ session('error') }}</div>@endif

    <div class="pq-bar">
        <nav class="seg" aria-label="Tampilan">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'tabel']) }}" class="{{ $viewMode === 'tabel' ? 'is-active' : '' }}">Tabel</a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}" class="{{ $viewMode === 'grid' ? 'is-active' : '' }}">Grid</a>
        </nav>
    </div>

    @if ($viewMode === 'grid')
        <div class="pq-grid">
            @forelse ($quotations as $quotation)
                <a class="pq-card" href="{{ route('decora.penawaran.show', $quotation) }}">
                    <span class="pq-badge" style="align-self:flex-start">{{ $quotation->status->label() }}</span>
                    <strong>{{ $quotation->number }}</strong>
                    <span class="muted">{{ $quotation->prospect?->name ?? '—' }}</span>
                    <span class="muted">{{ $quotation->issue_date?->locale('id')->translatedFormat('d M Y') }}</span>
                    <span class="total">{{ \App\Support\Money::rupiah($quotation->total) }}</span>
                </a>
            @empty
                <p class="pq-empty" style="grid-column:1/-1">Belum ada penawaran{{ $status ? ' dengan status ini' : '' }}.</p>
            @endforelse
        </div>
    @else
        <table class="pq-table">
        <thead>
            <tr>
                <th>No. penawaran</th>
                <th>Prospek</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($quotations as $quotation)
                <tr>
                    <td><a href="{{ route('decora.penawaran.show', $quotation) }}">{{ $quotation->number }}</a></td>
                    <td>{{ $quotation->prospect?->name ?? '—' }}</td>
                    <td>{{ $quotation->issue_date?->locale('id')->translatedFormat('d M Y') }}</td>
                    <td><span class="pq-badge">{{ $quotation->status->label() }}</span></td>
                    <td class="num">{{ \App\Support\Money::rupiah($quotation->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="pq-empty">Belum ada penawaran{{ $status ? ' dengan status ini' : '' }}.</td></tr>
            @endforelse
        </tbody>
        </table>

    @endif

    @include('decora.partials.pager', ['paginator' => $quotations])
@endsection
