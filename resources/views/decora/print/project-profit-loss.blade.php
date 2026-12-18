<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laba rugi {{ $project->code }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2937; line-height: 1.45; }
        .muted { color: #6b7280; }
        .label { font-size: 9px; text-transform: uppercase; letter-spacing: .5px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        .kop td { border: none; padding: 0; vertical-align: middle; }
        .kop-name { font-size: 15px; font-weight: bold; color: #111827; }
        .doc-title { font-size: 20px; font-weight: bold; color: #92400e; text-align: right; }
        .doc-sub { font-size: 10px; color: #6b7280; text-align: right; }
        .rule { border-bottom: 3px solid #d97706; margin: 10px 0 14px 0; }
        .meta { background: #fafaf9; border: 1px solid #e7e5e4; border-radius: 6px; }
        .meta td { border: none; padding: 8px 12px; width: 33%; }
        .meta .value { font-size: 12px; font-weight: bold; color: #111827; margin-top: 2px; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #92400e; margin: 18px 0 6px 0; }
        .items th { background: #1f2937; color: #ffffff; font-size: 9px; text-transform: uppercase; letter-spacing: .4px; padding: 7px 6px; text-align: left; }
        .items td { padding: 7px 6px; border-bottom: 1px solid #e7e5e4; }
        .items .total td { font-weight: bold; background: #fef3c7; border-top: 1.5px solid #d97706; border-bottom: none; }
        .num { text-align: right; white-space: nowrap; }
        .profit-box { background: #ecfdf5; border: 1px solid #6ee7b7; border-radius: 6px; margin-top: 10px; }
        .profit-box td { border: none; padding: 10px 14px; }
        .profit-value { font-size: 17px; font-weight: bold; color: #065f46; }
        .loss-box { background: #fef2f2; border-color: #fca5a5; }
        .loss-value { color: #991b1b; }
        .footer { margin-top: 26px; font-size: 9px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if ($logo)
                <td style="width: 70px;">
                    <img src="{{ $logo }}" style="max-width: 62px; max-height: 62px;">
                </td>
            @endif
            <td>
                <div class="kop-name">{{ $company?->legal_name ?: $company?->name ?? 'Perusahaan' }}</div>
                <div class="muted">
                    {{ $company?->address }}
                    @if ($company?->phone)<br>Telp. {{ $company->phone }}@endif
                    @if ($company?->email) · {{ $company->email }}@endif
                </div>
            </td>
            <td>
                <div class="doc-title">LABA RUGI</div>
                <div class="doc-sub">Laporan laba rugi proyek</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <table class="meta">
        <tr>
            <td>
                <div class="label">Kode</div>
                <div class="value">{{ $project->code }}</div>
            </td>
            <td>
                <div class="label">Nama acara</div>
                <div class="value">{{ $project->name }}</div>
            </td>
            <td>
                <div class="label">Tanggal acara</div>
                <div class="value">{{ $project->event_date?->translatedFormat('d M Y') ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <h2>Penjualan</h2>
    <table class="items">
        <thead>
            <tr>
                <th>Keterangan</th>
                <th class="num">Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Penawaran disetujui</td>
                <td class="num">{{ \App\Support\Money::rupiah($pl['revenue_quotation']) }}</td>
            </tr>
            <tr>
                <td>Penambahan (harga jual)</td>
                <td class="num">{{ \App\Support\Money::rupiah($pl['revenue_additions']) }}</td>
            </tr>
            <tr>
                <td>Pengurangan</td>
                <td class="num">− {{ \App\Support\Money::rupiah($pl['reductions']) }}</td>
            </tr>
            <tr class="total">
                <td>Total penjualan</td>
                <td class="num">{{ \App\Support\Money::rupiah($pl['revenue']) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Modal</h2>
    <table class="items">
        <thead>
            <tr>
                <th>Keterangan</th>
                <th class="num">Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Modal penawaran</td>
                <td class="num">{{ \App\Support\Money::rupiah($pl['cost_quotation']) }}</td>
            </tr>
            <tr>
                <td>Modal penambahan</td>
                <td class="num">{{ \App\Support\Money::rupiah($pl['cost_additions']) }}</td>
            </tr>
            <tr class="total">
                <td>Total modal</td>
                <td class="num">{{ \App\Support\Money::rupiah($pl['cost']) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="profit-box {{ $pl['gross_profit'] < 0 ? 'loss-box' : '' }}">
        <tr>
            <td>
                <div class="label">Laba kotor</div>
                <div class="profit-value {{ $pl['gross_profit'] < 0 ? 'loss-value' : '' }}">{{ \App\Support\Money::rupiah($pl['gross_profit']) }}</div>
            </td>
            <td class="num">
                <div class="label">Sudah dibayar</div>
                <div class="value">{{ \App\Support\Money::rupiah($pl['paid']) }}</div>
                <div class="label" style="margin-top: 6px;">Sisa tagihan</div>
                <div class="value">{{ \App\Support\Money::rupiah($pl['outstanding']) }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">Dicetak {{ now()->translatedFormat('d M Y H:i') }}</div>
</body>
</html>
