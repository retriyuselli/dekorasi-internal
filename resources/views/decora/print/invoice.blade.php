@extends('decora.print.layout')

@section('doc-title', 'Invoice '.$invoice->number)

@section('content')
    <header>
        <div>
            <h1>{{ $company?->legal_name ?: $company?->name ?? 'Perusahaan' }}</h1>
            <p>
                {{ $company?->address }}<br>
                @if ($company?->phone){{ $company->phone }}@endif
                @if ($company?->email) · {{ $company->email }}@endif
                @if ($company?->tax_id)<br>NPWP: {{ $company->tax_id }}@endif
            </p>
        </div>
        <div class="doc-title">
            <h2>INVOICE</h2>
            <p>No. {{ $invoice->number }}</p>
        </div>
    </header>

    <div class="meta">
        <dl>
            <dt>Kepada</dt><dd><strong>{{ $invoice->project->customer->name }}</strong><br>{{ $invoice->project->customer->address }}</dd>
        </dl>
        <dl>
            <dt>Acara</dt><dd>{{ $invoice->project->name }}</dd>
            <dt>Tanggal</dt><dd>{{ $invoice->issue_date->locale('id')->translatedFormat('d F Y') }}</dd>
            <dt>Jatuh tempo</dt><dd>{{ $invoice->due_date?->locale('id')->translatedFormat('d F Y') ?? '—' }}</dd>
            @if ($invoice->quotation)
                <dt>Dari penawaran</dt><dd>{{ $invoice->quotation->number }}</dd>
            @endif
        </dl>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40px">No</th>
                <th>Uraian</th>
                <th class="num" style="width:90px">Jumlah</th>
                <th class="num" style="width:130px">Harga</th>
                <th class="num" style="width:140px">Jumlah harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ \App\Support\Money::quantity($item->quantity) }}</td>
                    <td class="num">{{ \App\Support\Money::rupiah($item->unit_price) }}</td>
                    <td class="num">{{ \App\Support\Money::rupiah($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">{{ \App\Support\Money::rupiah($invoice->subtotal) }}</td></tr>
        @if ((float) $invoice->discount > 0)
            <tr><td>Diskon</td><td class="num">-{{ \App\Support\Money::rupiah($invoice->discount) }}</td></tr>
        @endif
        @if ((float) $invoice->tax_percent > 0)
            <tr><td>PPN {{ \App\Support\Money::quantity($invoice->tax_percent) }}%</td><td class="num">{{ \App\Support\Money::rupiah($invoice->tax_amount) }}</td></tr>
        @endif
        <tr class="grand"><td>Total tagihan</td><td class="num">{{ \App\Support\Money::rupiah($invoice->total) }}</td></tr>
        <tr><td>Sudah dibayar</td><td class="num">{{ \App\Support\Money::rupiah($invoice->paid_amount) }}</td></tr>
        <tr class="grand"><td>Sisa tagihan</td><td class="num">{{ \App\Support\Money::rupiah($invoice->balance()) }}</td></tr>
    </table>

    @if ($invoice->payments->isNotEmpty())
        <div class="terms"><strong>Riwayat pembayaran</strong></div>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Cara bayar</th>
                    <th>Referensi</th>
                    <th class="num" style="width:150px">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->payments as $payment)
                    <tr>
                        <td>{{ $payment->paid_on->locale('id')->translatedFormat('d M Y') }}</td>
                        <td>{{ $payment->method->label() }}</td>
                        <td>{{ $payment->reference ?? '—' }}</td>
                        <td class="num">{{ \App\Support\Money::rupiah($payment->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($invoice->terms)
        <div class="terms"><strong>Syarat & ketentuan</strong><br>{{ $invoice->terms }}</div>
    @endif

    <div class="signature">
        <p>Hormat kami,</p>
        <div class="line">{{ $company?->name ?? 'Perusahaan' }}</div>
    </div>
@endsection
