@extends('decora.layouts.profil')

@section('title', $quotation->number)
@section('crumb')Penawaran › <a href="{{ route('decora.penawaran.index') }}">Daftar</a> › <b>{{ $quotation->number }}</b>@endsection

@section('content')
    <style>
        .pq-card { border-radius: 18px; background: var(--pp-card); box-shadow: var(--pp-shadow); padding: 18px; margin-bottom: 16px; }
        .pq-card h2 { margin: 0 0 12px; font-size: 1rem; }
        .pq-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
        .pq-grid small { display: block; font-size: 11px; color: var(--pp-muted); text-transform: uppercase; letter-spacing: .05em; }
        .pq-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .pq-table th, .pq-table td { padding: 10px 8px; border-bottom: 1px solid var(--pp-border); text-align: left; }
        .pq-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pq-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .pq-btn { min-height: 40px; padding: 8px 16px; border-radius: 999px; border: 1px solid var(--pp-border); background: var(--pp-card); color: var(--pp-ink); font: inherit; font-size: 13px; text-decoration: none; cursor: pointer; }
        .pq-btn--primary { background: var(--pp-side); color: var(--pp-side-ink); border-color: transparent; }
        .pq-flash { margin-bottom: 14px; padding: 10px 14px; border-radius: 12px; background: var(--pp-mint); font-size: 13px; }
        .pq-flash--error { background: var(--pp-rose); }
    </style>

    @if (session('status'))<div class="pq-flash">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="pq-flash pq-flash--error">{{ session('error') }}</div>@endif

    <div class="pq-card">
        <div class="pq-actions" style="justify-content:space-between;align-items:center;margin-bottom:14px">
            <h1 style="margin:0;font-size:1.4rem">{{ $quotation->number }} <span style="font-size:13px;font-weight:400;color:var(--pp-muted)">· {{ $quotation->status->label() }}</span></h1>
            <div class="pq-actions">
                <a class="pq-btn" href="{{ route('decora.print.quotation', $quotation) }}" target="_blank">Cetak / PDF</a>
                @if ($canUpdate)
                    @if ($quotation->status->value === 'draf')
                        <form method="post" action="{{ route('decora.penawaran.status', $quotation) }}">@csrf<input type="hidden" name="status" value="dikirim"><button class="pq-btn pq-btn--primary">Tandai dikirim</button></form>
                    @endif
                    @if ($quotation->status->value === 'dikirim')
                        <form method="post" action="{{ route('decora.penawaran.status', $quotation) }}">@csrf<input type="hidden" name="status" value="disetujui"><button class="pq-btn pq-btn--primary">Setujui</button></form>
                        <form method="post" action="{{ route('decora.penawaran.status', $quotation) }}">@csrf<input type="hidden" name="status" value="ditolak"><button class="pq-btn">Tolak</button></form>
                    @endif
                @endif
            </div>
        </div>

        <div class="pq-grid">
            <div><small>Prospek</small>{{ $quotation->prospect?->name ?? '—' }}</div>
            <div><small>Tanggal</small>{{ $quotation->issue_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</div>
            <div><small>Berlaku sampai</small>{{ $quotation->valid_until?->locale('id')->translatedFormat('d M Y') ?? '—' }}</div>
            <div><small>Proyek</small>{{ $quotation->project?->name ?? 'Belum dibuat' }}</div>
        </div>
    </div>

    <div class="pq-card">
        <h2>Rincian</h2>
        <table class="pq-table">
            <thead><tr><th>Uraian</th><th class="num">Jumlah</th><th class="num">Harga</th><th class="num">Jumlah harga</th></tr></thead>
            <tbody>
                @foreach ($quotation->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="num">{{ \App\Support\Money::quantity($item->quantity) }}</td>
                        <td class="num">{{ \App\Support\Money::rupiah($item->unit_price) }}</td>
                        <td class="num">{{ \App\Support\Money::rupiah($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <table class="pq-table" style="margin-top:12px;max-width:360px;margin-left:auto">
            <tr><td>Subtotal</td><td class="num">{{ \App\Support\Money::rupiah($quotation->subtotal) }}</td></tr>
            <tr><td>Diskon</td><td class="num">-{{ \App\Support\Money::rupiah($quotation->discount) }}</td></tr>
            <tr><td>PPN {{ \App\Support\Money::quantity($quotation->tax_percent) }}%</td><td class="num">{{ \App\Support\Money::rupiah($quotation->tax_amount) }}</td></tr>
            <tr><td><b>Total</b></td><td class="num"><b>{{ \App\Support\Money::rupiah($quotation->total) }}</b></td></tr>
        </table>
    </div>
@endsection
