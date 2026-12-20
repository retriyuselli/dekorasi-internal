@extends('decora.layouts.profil')

@section('nav-dashboard', 'is-active')

@section('title', 'Dashboard Profil')
@section('crumb')Dashboard › <b>Ringkasan</b>@endsection

@section('content')
        <header class="pp-hero">
            <h1>{{ $greeting }}, {{ $firstName }}</h1>
            <p>{{ $dateLabel }} · Ringkasan penjualan dan proyek</p>
            <p style="margin-top:10px"><a class="pp-pill" href="{{ route('decora.profil.edit') }}">Edit profil</a></p>
        </header>

        <section class="pp-stats" aria-label="Ringkasan">
            @foreach ($stats as $stat)
                <div class="pp-stat pp-tone-{{ $stat['tone'] }}">
                    <div class="pp-stat__label">{{ $stat['label'] }}</div>
                    <div class="pp-stat__value">{{ $stat['value'] }}</div>
                </div>
            @endforeach
        </section>

        <div class="pp-pair">
            @if ($canQuotation)
            <section class="pp-panel">
                <div class="pp-panel__head">
                    <h2>Penawaran menunggu keputusan</h2>
                    <a href="{{ route('decora.penawaran.index') }}">Semua penawaran →</a>
                </div>
                <div class="pp-list">
                    @forelse ($quotationsWaiting as $quotation)
                        <div class="pp-row">
                            <div>
                                <div style="font-weight:600">{{ $quotation->number }}</div>
                                <div class="pp-row__sub">{{ $quotation->prospect?->name ?? '—' }}</div>
                            </div>
                            <div class="pp-row__amount">{{ \App\Support\Money::rupiah($quotation->total) }}</div>
                        </div>
                    @empty
                        <div class="pp-empty">Tidak ada penawaran yang menunggu keputusan.</div>
                    @endforelse
                </div>
            </section>

            @endif
            @if ($canInvoice)
            <section class="pp-panel">
                <div class="pp-panel__head">
                    <h2>Invoice belum lunas</h2>
                </div>
                <div class="pp-list">
                    @forelse ($invoicesOpen as $invoice)
                        <div class="pp-row">
                            <div>
                                <div style="font-weight:600">{{ $invoice->number }}</div>
                                <div class="pp-row__sub">{{ $invoice->project?->name ?? '—' }} · {{ $invoice->status->label() }}</div>
                            </div>
                            <div class="pp-row__amount">{{ \App\Support\Money::rupiah((float) $invoice->total - (float) $invoice->paid_amount) }}</div>
                        </div>
                    @empty
                        <div class="pp-empty">Semua invoice sudah lunas.</div>
                    @endforelse
                </div>
            </section>
            @endif
        </div>

        <div style="margin-top:28px">
            @include('decora.partials.dashboard-body')
        </div>
@endsection
