@extends('decora.portal.layout')

@section('title', 'Tentang')

@section('content')
    <section class="info-hero" aria-labelledby="about-title">
        <p class="kicker">Tentang kami</p>
        <h1 id="about-title">{{ $company?->name ?? 'DECORA' }}</h1>
        <p>{{ $company?->name ?? 'Kami' }} menangani perencanaan dan pelaksanaan dekorasi acara, mulai dari penawaran dan pengadaan barang hingga pemasangan di lokasi.</p>
    </section>

    @if ($company?->owner_name)
        <dl class="info-grid">
            <div class="info-card">
                <dt>Pemilik</dt>
                <dd>{{ trim($company->owner_name) }}</dd>
            </div>
        </dl>
    @endif
@endsection
