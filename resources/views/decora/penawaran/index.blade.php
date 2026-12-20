@extends('decora.layouts.profil')

@section('title', 'Penawaran')
@section('crumb')Penawaran › <b>Daftar</b>@endsection

@section('content')
    <style>
        .pq-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        .pq-head h1 { margin: 0; font-size: 1.5rem; font-weight: 700; }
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
    </style>

    <div class="pq-head">
        <h1>Penawaran</h1>
        <nav class="pq-filter" aria-label="Filter status">
            <a href="{{ route('decora.penawaran.index') }}" class="{{ $status ? '' : 'is-active' }}">Semua</a>
            @foreach ($statuses as $item)
                <a href="{{ route('decora.penawaran.index', ['status' => $item->value]) }}" class="{{ $status === $item->value ? 'is-active' : '' }}">{{ $item->label() }}</a>
            @endforeach
        </nav>
    </div>

    @if (session('status'))<div class="pq-flash">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="pq-flash pq-flash--error">{{ session('error') }}</div>@endif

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

    <div style="margin-top:14px">{{ $quotations->links() }}</div>
@endsection
