<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laba rugi {{ $product->code }}</title>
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
        .meta td { border: none; padding: 8px 12px; width: 25%; }
        .meta .value { font-size: 12px; font-weight: bold; color: #111827; margin-top: 2px; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #92400e; margin: 18px 0 6px 0; }
        .items th { background: #1f2937; color: #ffffff; font-size: 9px; text-transform: uppercase; letter-spacing: .4px; padding: 7px 6px; text-align: left; }
        .items td { padding: 7px 6px; border-bottom: 1px solid #e7e5e4; vertical-align: top; }
        .items tr:nth-child(even) td { background: #fafaf9; }
        .items .total td { font-weight: bold; background: #fef3c7; border-top: 1.5px solid #d97706; border-bottom: none; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .summary { margin-top: 4px; }
        .summary td { padding: 6px 8px; border-bottom: 1px solid #e7e5e4; }
        .summary .key td { border-bottom: none; }
        .profit-box { background: #ecfdf5; border: 1px solid #6ee7b7; border-radius: 6px; margin-top: 10px; }
        .profit-box td { border: none; padding: 10px 14px; }
        .profit-value { font-size: 17px; font-weight: bold; color: #065f46; }
        .loss-box { background: #fef2f2; border-color: #fca5a5; }
        .loss-value { color: #991b1b; }
        .sign { margin-top: 44px; }
        .sign td { border: none; padding: 0; vertical-align: bottom; }
        .sign-box { width: 240px; text-align: center; }
        .sign-line { margin-top: 60px; border-top: 1px solid #1f2937; padding-top: 4px; font-weight: bold; }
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
                    @if ($company?->tax_id)<br>NPWP: {{ $company->tax_id }}@endif
                </div>
            </td>
            <td>
                <div class="doc-title">LABA RUGI</div>
                <div class="doc-sub">Laporan laba rugi produk</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <table class="meta">
        <tr>
            <td>
                <div class="label">Kode</div>
                <div class="value">{{ $product->code }}</div>
            </td>
            <td>
                <div class="label">Nama paket</div>
                <div class="value">{{ $product->name }}</div>
            </td>
            <td>
                <div class="label">Kategori</div>
                <div class="value">{{ $product->category?->name ?? '-' }}</div>
            </td>
            <td>
                <div class="label">Dicetak</div>
                <div class="value">{{ now()->translatedFormat('d F Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <h2>Rincian komponen</h2>
    <table class="items">
        <thead>
            <tr>
                <th>Barang atau jasa</th>
                <th>Vendor</th>
                <th class="num">Jumlah</th>
                <th class="num">Harga modal</th>
                <th class="num">Total modal</th>
                <th class="num">Total harga jual</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="muted">{{ $row['vendor'] }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format($row['quantity'], 2, ',', '.'), '0'), ',') }}</td>
                    <td class="num">Rp {{ number_format($row['cost_unit'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($row['cost_total'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($row['sell_total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="muted">Belum ada komponen.</td>
                </tr>
            @endforelse
            <tr class="total">
                <td colspan="4">Total</td>
                <td class="num">Rp {{ number_format($cost, 0, ',', '.') }}</td>
                <td class="num">Rp {{ number_format($componentSell, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Ringkasan laba</h2>
    <table class="summary">
        <tr>
            <td>Total harga jual <span class="muted">(harga jual × jumlah)</span></td>
            <td class="num">Rp {{ number_format($componentSell, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total modal <span class="muted">(harga modal × jumlah)</span></td>
            <td class="num">Rp {{ number_format($cost, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Margin laba kotor</td>
            <td class="num">{{ $margin === null ? '-' : number_format($margin, 1, ',', '.').'%' }}</td>
        </tr>
    </table>

    <table class="profit-box {{ $profit >= 0 ? '' : 'loss-box' }}">
        <tr>
            <td>
                <div class="label">Laba kotor</div>
                <div class="muted">Total harga jual − total modal</div>
            </td>
            <td class="num">
                <div class="profit-value {{ $profit >= 0 ? '' : 'loss-value' }}">Rp {{ number_format($profit, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="sign">
        <tr>
            <td></td>
            <td class="sign-box">
                <div>Dibuat oleh,</div>
                <div class="sign-line">{{ auth()->user()?->name ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">Dicetak {{ now()->translatedFormat('d F Y H:i') }} · {{ $product->code }}</div>
</body>
</html>
