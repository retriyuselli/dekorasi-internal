@extends('decora.portal.layout')

@section('title', 'Kontak')

@section('content')
    <section class="info-hero" aria-labelledby="contact-title">
        <p class="kicker">Hubungi kami</p>
        <h1 id="contact-title">Kontak {{ $company?->name ?? 'DECORA' }}</h1>
        <p>Hubungi kami lewat telepon atau email untuk menanyakan proyek dekorasi acara Anda.</p>
    </section>

    <dl class="info-grid">
        @if ($company?->legal_name)
            <div class="info-card">
                <dt>Nama usaha</dt>
                <dd>{{ $company->legal_name }}</dd>
            </div>
        @endif
        @if ($company?->phone)
            <div class="info-card">
                <dt>Telepon</dt>
                <dd><a href="tel:{{ preg_replace('/\D+/', '', $company->phone) }}">{{ $company->phone }}</a></dd>
            </div>
        @endif
        @if ($company?->email)
            <div class="info-card">
                <dt>Email</dt>
                <dd><a href="mailto:{{ $company->email }}">{{ $company->email }}</a></dd>
            </div>
        @endif
        @if ($company?->address)
            <div class="info-card wide">
                <dt>Alamat</dt>
                <dd>{{ $company->address }}</dd>
            </div>
        @endif
    </dl>
@endsection
