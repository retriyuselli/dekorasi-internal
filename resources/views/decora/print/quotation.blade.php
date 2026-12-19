@extends('decora.print.layout')

@section('doc-title', 'Penawaran '.$quotation->number)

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
            <h2>PENAWARAN HARGA</h2>
            <p>No. {{ $quotation->number }}</p>
        </div>
    </header>

    <div class="meta">
        <dl>
            <dt>Kepada</dt><dd><strong>{{ $quotation->prospect->name }}</strong><br>{{ $quotation->prospect->address }}</dd>
        </dl>
        <dl>
            @if ($quotation->project)
                <dt>Acara</dt><dd>{{ $quotation->project->name }}</dd>
                <dt>Tanggal acara</dt><dd>{{ $quotation->project->event_date->locale('id')->translatedFormat('d F Y') }}</dd>
                <dt>Lokasi</dt><dd>{{ $quotation->project->venue ?? '—' }}</dd>
            @endif
            <dt>Tanggal</dt><dd>{{ $quotation->issue_date->locale('id')->translatedFormat('d F Y') }}</dd>
            @if ($quotation->valid_until)
                <dt>Berlaku sampai</dt><dd>{{ $quotation->valid_until->locale('id')->translatedFormat('d F Y') }}</dd>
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
            @foreach ($quotation->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        {{ $item->description }}
                        @if ($item->product && $item->product->components->isNotEmpty())
                            @foreach ($item->product->components->groupBy(fn ($c) => $c->vendorItem?->vendor?->name ?? '—') as $vendorName => $parts)
                                <div class="vendor-group">
                                    <strong>{{ $vendorName }}</strong>
                                    <ol class="components">
                                        @foreach ($parts as $component)
                                            <li>{{ $component->vendorItem?->name }}</li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endforeach
                        @endif
                    </td>
                    <td class="num">{{ \App\Support\Money::quantity($item->quantity) }}</td>
                    <td class="num">{{ \App\Support\Money::rupiah($item->unit_price) }}</td>
                    <td class="num">{{ \App\Support\Money::rupiah($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">{{ \App\Support\Money::rupiah($quotation->subtotal) }}</td></tr>
        @if ((float) $quotation->discount > 0)
            <tr><td>Diskon</td><td class="num">-{{ \App\Support\Money::rupiah($quotation->discount) }}</td></tr>
        @endif
        @if ((float) $quotation->tax_percent > 0)
            <tr><td>PPN {{ \App\Support\Money::quantity($quotation->tax_percent) }}%</td><td class="num">{{ \App\Support\Money::rupiah($quotation->tax_amount) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="num">{{ \App\Support\Money::rupiah($quotation->total) }}</td></tr>
    </table>

    @if ($quotation->terms)
        <div class="terms"><strong>Syarat & ketentuan</strong><br>{{ $quotation->terms }}</div>
    @endif

    <div class="signature">
        <p>Hormat kami,</p>
        <div class="line">{{ $company?->name ?? 'Perusahaan' }}</div>
    </div>
@endsection
