<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laba rugi {{ $product->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        h1 { font-size: 18px; margin: 0 0 2px 0; }
        h2 { font-size: 13px; margin: 18px 0 6px 0; }
        .muted { color: #6b7280; }
        .kop-name { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
        .kop-rule { border-bottom: 2px solid #111827; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 6px 5px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; color: #374151; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; border-top: 1px solid #111827; }
        .summary td { padding: 7px 5px; }
        .profit { color: #065f46; }
        .loss { color: #991b1b; }
    </style>
</head>
<body>
    <table class="kop" style="margin-bottom: 0;">
        <tr>
            @if ($logo)
                <td style="border: none; width: 90px; padding: 0 12px 10px 0;">
                    <img src="{{ $logo }}" style="max-width: 80px; max-height: 80px;">
                </td>
            @endif
            <td style="border: none; padding: 0 0 10px 0;">
                <div class="kop-name">{{ $company?->legal_name ?: $company?->name ?? 'Perusahaan' }}</div>
                <div class="muted" style="line-height: 1.5;">
                    {{ $company?->address }}
                    @if ($company?->phone)<br>Telp. {{ $company->phone }}@endif
                    @if ($company?->email) · {{ $company->email }}@endif
                    @if ($company?->tax_id)<br>NPWP: {{ $company->tax_id }}@endif
                </div>
            </td>
        </tr>
    </table>
    <div class="kop-rule"></div>

    <div style="margin-top: 12px;">
        <div class="muted">Laporan laba rugi produk</div>
    </div>

    <table style="margin-top: 14px;">
        <tr>
            <td style="border: none; width: 50%;">
                <div class="muted">Kode</div>
                <strong>{{ $product->code }}</strong>
            </td>
            <td style="border: none;">
                <div class="muted">Nama paket</div>
                <strong>{{ $product->name }}</strong>
            </td>
        </tr>
        <tr>
            <td style="border: none;">
                <div class="muted">Kategori</div>
                {{ $product->category?->name ?? '-' }}
            </td>
            <td style="border: none;">
                <div class="muted">Dicetak</div>
                {{ now()->translatedFormat('d F Y H:i') }}
            </td>
        </tr>
    </table>

    <h2>Rincian komponen</h2>
    <table>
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
                    <td>{{ $row['vendor'] }}</td>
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

    <h2>Laba rugi</h2>
    <table class="summary">
        <tr>
            <td>Total harga jual (harga jual × jumlah)</td>
            <td class="num">Rp {{ number_format($componentSell, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total modal (harga modal × jumlah)</td>
            <td class="num">Rp {{ number_format($cost, 0, ',', '.') }}</td>
        </tr>
        <tr class="total">
            <td>Laba kotor (total harga jual − total modal)</td>
            <td class="num {{ $profit >= 0 ? 'profit' : 'loss' }}">Rp {{ number_format($profit, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Margin laba kotor</td>
            <td class="num">{{ $margin === null ? '-' : number_format($margin, 1, ',', '.').'%' }}</td>
        </tr>
    </table>
</body>
</html>
