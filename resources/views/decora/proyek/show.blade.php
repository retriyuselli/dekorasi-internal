@extends('decora.layouts.profil')

@section('title', $project->name)
@section('crumb')Penjualan & Proyek › <a href="{{ route('decora.proyek.index') }}">Proyek</a> › <b>{{ $project->code }}</b>@endsection
@section('nav-project', 'is-active')

@section('content')
    <style>
        .pd-card { background: var(--pp-card); border: 1px solid var(--pp-border); border-radius: 18px; padding: 18px; box-shadow: var(--pp-shadow); margin-bottom: 16px; }
        .pd-card h2 { margin: 0 0 12px; font-size: 1rem; }
        .pd-grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        .pd-grid small { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); }
        .pd-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .pd-table th, .pd-table td { padding: 10px 8px; border-bottom: 1px solid var(--pp-border); text-align: left; }
        .pd-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pd-table a { color: var(--pp-ink); font-weight: 600; text-decoration: none; }
        .pd-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--pp-beige); font-size: 12px; }
        .pd-muted { color: var(--pp-muted); font-size: 13px; }
    </style>

    <div class="pd-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
            <h1 style="margin:0;font-size:1.5rem">{{ $project->name }}</h1>
            <span class="pd-badge">{{ $project->status->label() }}</span>
        </div>
        <div class="pd-grid">
            <div><small>Kode</small>{{ $project->code }}</div>
            <div><small>Tanggal acara</small>{{ $project->event_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</div>
            <div><small>Lokasi</small>{{ $project->venue ?: '—' }}</div>
            <div><small>Prospek</small>{{ $project->prospect?->name ?? '—' }}</div>
            <div><small>Penanggung jawab</small>{{ $project->projectManager?->name ?? '—' }}</div>
        </div>
        @if ($project->address)<p class="pd-muted" style="margin:14px 0 0">Alamat: {{ $project->address }}</p>@endif
        @if ($project->notes)<p class="pd-muted" style="margin:8px 0 0">Catatan: {{ $project->notes }}</p>@endif
    </div>

    <div class="pd-card">
        <h2>Penawaran</h2>
        @if ($project->quotations->isEmpty())
            <p class="pd-muted">Belum ada penawaran untuk proyek ini.</p>
        @else
            <table class="pd-table">
                <thead><tr><th>No. penawaran</th><th>Status</th><th class="num">Total</th></tr></thead>
                <tbody>
                    @foreach ($project->quotations as $quotation)
                        <tr>
                            <td><a href="{{ route('decora.penawaran.show', $quotation) }}">{{ $quotation->number }}</a></td>
                            <td>{{ $quotation->status->label() }}</td>
                            <td class="num">{{ \App\Support\Money::rupiah($quotation->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($canSeeFinance && $finance)
        <div class="pd-card">
            <h2>Keuangan proyek</h2>
            <div class="pd-grid">
                <div><small>Pendapatan</small>{{ \App\Support\Money::rupiah($finance['revenue']) }}</div>
                <div><small>Biaya</small>{{ \App\Support\Money::rupiah($finance['cost']) }}</div>
                <div><small>Laba kotor</small>{{ \App\Support\Money::rupiah($finance['gross_profit']) }}</div>
                <div><small>Sudah dibayar</small>{{ \App\Support\Money::rupiah($finance['paid']) }}</div>
                <div><small>Sisa tagihan</small>{{ \App\Support\Money::rupiah($finance['outstanding']) }}</div>
            </div>
        </div>
    @endif
@endsection
