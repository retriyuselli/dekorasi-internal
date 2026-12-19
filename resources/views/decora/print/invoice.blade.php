<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        @font-face {
            font-family: 'Albert Sans';
            font-style: normal;
            font-weight: 400;
            src: url('{{ resource_path('fonts/albert-sans/AlbertSans-Regular.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'Albert Sans';
            font-style: normal;
            font-weight: 600;
            src: url('{{ resource_path('fonts/albert-sans/AlbertSans-SemiBold.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'Albert Sans';
            font-style: normal;
            font-weight: 700;
            src: url('{{ resource_path('fonts/albert-sans/AlbertSans-Bold.ttf') }}') format('truetype');
        }

        @page {
            size: a4 portrait;
            margin: 200px 1cm 1.5cm 1cm;
        }

        body {
            color: #000;
            font-family: 'Albert Sans', sans-serif;
            font-size: 12px;
            line-height: 1.3;
            margin: 0;
        }

        .toolbar { margin-bottom: 16px; }
        .toolbar button { padding: 8px 14px; border: 1px solid #999; border-radius: 6px; background: #f5f5f5; cursor: pointer; }

        /* Header tiap halaman */
        header {
            position: fixed;
            top: -160px;
            left: 0;
            right: 0;
            height: 100px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        header table { width: 100%; border-collapse: collapse; margin: 0; }
        header td { border: none; padding: 0; vertical-align: middle; }
        header img { max-height: 30px; max-width: 180px; width: auto; }
        header .nama { font-size: 14px; font-weight: 700; margin: 0 0 2px; }
        header .alamat { font-size: 12px; line-height: 1.2; margin: 0; }

        /* Catatan kaki tiap halaman */
        .page-footer {
            position: fixed;
            bottom: -40px;
            left: 0;
            right: 0;
            height: 30px;
            text-align: center;
            font-size: 11px;
            color: #555;
        }

        /* Watermark sesuai sisa tagihan */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 150px;
            font-weight: 700;
            letter-spacing: 5px;
            text-transform: uppercase;
            white-space: nowrap;
            pointer-events: none;
            z-index: -1000;
        }
        .watermark.lunas { color: rgba(40, 167, 69, 0.15); }
        .watermark.sebagian { color: rgba(255, 193, 7, 0.15); }

        .judul { text-align: center; margin: -30px 0 10px; }
        .judul h1 { font-size: 24px; margin: 0; letter-spacing: 1px; text-transform: uppercase; }
        .judul p { font-size: 12px; margin: 0; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th, td { padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background-color: #f8f9fa; font-weight: 700; }
        table.bordered th, table.bordered td { border: 1px solid #ddd; }
        .kanan { text-align: right; }
        .tebal { font-weight: 700; }

        .detail td { border: none; padding: 2px 0; }
        .detail .label { width: 120px; }
        .detail .titik { width: 10px; }

        .blok-judul { font-weight: 700; margin: 0 0 4px; }

        .bagian { margin-top: 22px; }
        .bagian h3 { font-size: 13px; margin: 0 0 6px; }

        .syarat { font-size: 11px; }
        .syarat ul { margin: 4px 0 0 16px; padding: 0; }
        .syarat li { margin-bottom: 2px; }

        .footer { border-top: 1px solid #ddd; margin-top: 14px; }
        .footer td { border: none; padding-top: 8px; }
    </style>
</head>
<body>
    @unless ($pdf ?? false)
        <div class="toolbar">
            <button type="button" onclick="window.print()">Cetak / simpan sebagai PDF</button>
        </div>
    @endunless

    @php
        $lunas = (float) $invoice->balance() <= 0;
        $namaPerusahaan = $company?->legal_name ?: ($company?->name ?? 'Perusahaan');
        $prospek = $invoice->project->prospect;
    @endphp

    @if ($lunas)
        <div class="watermark lunas">Lunas</div>
    @elseif ((float) $invoice->paid_amount > 0)
        <div class="watermark sebagian">Sebagian</div>
    @endif

    <header>
        <table>
            <tr>
                <td>
                    <p class="nama">{{ $namaPerusahaan }}</p>
                    <p class="alamat">
                        {{ $company?->address }}<br>
                        @if ($company?->phone)Telp. {{ $company->phone }}@endif
                        @if ($company?->email) | Email: {{ $company->email }}@endif
                        @if ($company?->tax_id)<br>NPWP: {{ $company->tax_id }}@endif
                    </p>
                </td>
                <td style="text-align: right; height: 35px;">
                    @if ($logo ?? null)
                        <img src="{{ $logo }}" alt="Logo">
                    @endif
                </td>
            </tr>
        </table>
    </header>

    <div class="page-footer">
        Dibuat secara otomatis sehingga tidak membutuhkan tanda tangan
    </div>

    <div class="judul">
        <h1>Invoice</h1>
        <p>#{{ $invoice->project->name }}</p>
    </div>

    <table>
        <tr>
            <td style="width: 55%;">
                <div class="blok-judul">Ditagihkan kepada :</div>
                <table class="detail">
                    <tr>
                        <td class="label">Nama</td>
                        <td class="titik">:</td>
                        <td>{{ $prospek->name }}</td>
                    </tr>
                    <tr>
                        <td class="label">Alamat</td>
                        <td class="titik">:</td>
                        <td>{{ $prospek->address ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="label">No. Telp</td>
                        <td class="titik">:</td>
                        <td>{{ $prospek->phone ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Acara</td>
                        <td class="titik">:</td>
                        <td>{{ $invoice->project->name }}</td>
                    </tr>
                    <tr>
                        <td class="label">Lokasi</td>
                        <td class="titik">:</td>
                        <td>{{ $invoice->project->venue ?: '—' }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 45%;">
                <table class="detail">
                    <tr>
                        <td class="label">No. Invoice</td>
                        <td class="titik">:</td>
                        <td>{{ $invoice->number }}</td>
                    </tr>
                    <tr>
                        <td class="label">Tanggal</td>
                        <td class="titik">:</td>
                        <td>{{ $invoice->issue_date->locale('id')->translatedFormat('d F Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Jatuh tempo</td>
                        <td class="titik">:</td>
                        <td>{{ $invoice->due_date?->locale('id')->translatedFormat('d F Y') ?? '—' }}</td>
                    </tr>
                    @if ($invoice->quotation)
                        <tr>
                            <td class="label">Dari penawaran</td>
                            <td class="titik">:</td>
                            <td>{{ $invoice->quotation->number }}</td>
                        </tr>
                    @endif
                    @if ($invoice->project->event_date)
                        <tr>
                            <td class="label">Tgl acara</td>
                            <td class="titik">:</td>
                            <td>{{ $invoice->project->event_date->locale('id')->translatedFormat('d F Y') }}</td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <div class="bagian">
        <table class="bordered">
            <thead>
                <tr>
                    <th colspan="5">DETAIL TAGIHAN</th>
                </tr>
                <tr>
                    <th style="width: 36px;">No</th>
                    <th>Uraian</th>
                    <th class="kanan" style="width: 80px;">Jumlah</th>
                    <th class="kanan" style="width: 120px;">Harga</th>
                    <th class="kanan" style="width: 130px;">Jumlah harga</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->description }}</td>
                        <td class="kanan">{{ \App\Support\Money::quantity($item->quantity) }}</td>
                        <td class="kanan">{{ \App\Support\Money::rupiah($item->unit_price) }}</td>
                        <td class="kanan">{{ \App\Support\Money::rupiah($item->line_total) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="4">Subtotal</td>
                    <td class="kanan">{{ \App\Support\Money::rupiah($invoice->subtotal) }}</td>
                </tr>
                @if ((float) $invoice->discount > 0)
                    <tr>
                        <td colspan="4">Diskon</td>
                        <td class="kanan">- {{ \App\Support\Money::rupiah($invoice->discount) }}</td>
                    </tr>
                @endif
                @if ((float) $invoice->tax_percent > 0)
                    <tr>
                        <td colspan="4">PPN {{ \App\Support\Money::quantity($invoice->tax_percent) }}%</td>
                        <td class="kanan">{{ \App\Support\Money::rupiah($invoice->tax_amount) }}</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="4" class="tebal">Total tagihan</td>
                    <td class="kanan tebal">{{ \App\Support\Money::rupiah($invoice->total) }}</td>
                </tr>
                <tr>
                    <td colspan="4">Sudah dibayar</td>
                    <td class="kanan">{{ \App\Support\Money::rupiah($invoice->paid_amount) }}</td>
                </tr>
                <tr>
                    <td colspan="4" class="tebal">Sisa tagihan (Balance Due)</td>
                    <td class="kanan tebal">{{ \App\Support\Money::rupiah($invoice->balance()) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    @if ($invoice->payments->isNotEmpty())
        <div class="bagian">
            <h3>Riwayat pembayaran</h3>
            <table class="bordered">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Cara bayar</th>
                        <th>Referensi</th>
                        <th class="kanan">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_on->locale('id')->translatedFormat('d F Y') }}</td>
                            <td>{{ $payment->method->label() }}</td>
                            <td>{{ $payment->reference ?? '—' }}</td>
                            <td class="kanan">{{ \App\Support\Money::rupiah($payment->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <table class="footer">
        <tr>
            <td style="width: 65%;" class="syarat">
                <div class="tebal">Syarat & Ketentuan</div>
                @if ($invoice->terms)
                    <div style="white-space: pre-line; margin-top: 4px;">{{ $invoice->terms }}</div>
                @else
                    <ul>
                        <li>Pembayaran dilakukan melalui transfer ke rekening perusahaan yang tercantum.</li>
                        <li>Mohon lakukan pembayaran sesuai nominal yang tertera.</li>
                        <li>Setelah membayar, kirimkan bukti pembayaran kepada kami.</li>
                        <li>Jika ada pertanyaan, silakan hubungi kami.</li>
                    </ul>
                @endif
            </td>
            <td style="width: 35%; text-align: center;">
                <p style="margin: 0;">Terima kasih atas kepercayaan Anda.</p>
            </td>
        </tr>
    </table>
</body>
</html>
