@extends('decora.layout')

@section('title', 'Dashboard')
@section('nav-dashboard', 'active')

@section('content')
    <div class="dashboard">
        <header class="dashboard-hero">
            <div>
                <time datetime="{{ now()->format('Y-m') }}">{{ now()->locale('id')->translatedFormat('F Y') }}</time>
                <h1>Selamat Datang di DECORA ERP</h1>
                <p>Pantau proyek, pendapatan, dan inventaris dari satu dasbor.</p>
            </div>
            <a class="hero-link" href="{{ route('decora.inventory') }}">
                @include('decora.icon', ['name' => 'box'])
                Buka inventaris <span aria-hidden="true">↗</span>
            </a>
        </header>

        <section class="kpis" aria-label="Ringkasan operasional">
            <article class="kpi">
                <div class="kpi-top"><span class="kpi-icon">@include('decora.icon', ['name' => 'folder'])</span><p>Proyek Aktif</p></div>
                <strong>{{ $canSeeProjects ? $activeProjectCount : '—' }}</strong>
                <span>{{ $canSeeProjects ? 'Dikonfirmasi atau sedang berjalan' : 'Tidak tersedia untuk peran Anda' }}</span>
            </article>
            <article class="kpi">
                <div class="kpi-top"><span class="kpi-icon">@include('decora.icon', ['name' => 'invoice'])</span><p>Penawaran Berjalan</p></div>
                <strong>{{ $canSeeQuotations ? $pendingQuotationCount : '—' }}</strong>
                <span>{{ $canSeeQuotations ? 'Dikirim, menunggu keputusan klien' : 'Tidak tersedia untuk peran Anda' }}</span>
            </article>
            <article class="kpi">
                <div class="kpi-top"><span class="kpi-icon">@include('decora.icon', ['name' => 'chart'])</span><p>Pendapatan Bulan Ini</p></div>
                <strong>{{ $canSeeRevenue ? \App\Support\Money::rupiah($revenueThisMonth) : '—' }}</strong>
                <span>{{ $canSeeRevenue ? 'Pembayaran yang tercatat bulan ini' : 'Tidak tersedia untuk peran Anda' }}</span>
            </article>
            <article class="kpi">
                <div class="kpi-top"><span class="kpi-icon">@include('decora.icon', ['name' => 'box'])</span><p>Stok Tersedia</p></div>
                <strong>—</strong>
                <span>{{ $modules['inventory'] ? 'Tabel barang ada, tetapi jumlah stok belum dihubungkan.' : 'Modul inventaris belum tersedia' }}</span>
            </article>
        </section>

        <div class="board">
            <section class="card chart-card">
                <div class="card-head">
                    <h2>Pendapatan Bulanan</h2>
                    <span class="chip">Tahun {{ now()->year }}</span>
                </div>
                <div class="plot">
                    @php
                        $maxRevenue = collect($revenueByMonth)->max('value') ?: 0;
                    @endphp
                    @if (! $canSeeRevenue)
                        <div class="dashboard-empty">
                            <p class="empty-title">Tidak tersedia untuk peran Anda</p>
                            <p>Grafik pendapatan hanya tampil bagi peran yang boleh melihat pembayaran.</p>
                        </div>
                    @elseif ($maxRevenue <= 0)
                        <div class="dashboard-empty">
                            <span class="kpi-icon">@include('decora.icon', ['name' => 'chart'])</span>
                            <p class="empty-title">Belum ada data pendapatan</p>
                            <p>Pembayaran yang tercatat akan tampil di grafik ini.</p>
                        </div>
                    @else
                        <div style="display:flex;align-items:flex-end;gap:6px;height:200px;padding-top:8px;">
                            @foreach ($revenueByMonth as $bar)
                                <div title="{{ $bar['label'] }}: {{ \App\Support\Money::rupiah($bar['value']) }}" style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;">
                                    <div style="width:100%;background:#d97706;border-radius:4px 4px 0 0;height:{{ max(2, round($bar['value'] / $maxRevenue * 100)) }}%;"></div>
                                    <span style="font-size:11px;margin-top:4px;">{{ $bar['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="legend">
                    <span><i class="swatch real"></i> Realisasi Pendapatan</span>
                    <span><i class="swatch target"></i> Target Pendapatan</span>
                </div>
            </section>
            <section class="card">
                <div class="card-head">
                    <h2>Jadwal Event Mendatang</h2>
                    @if ($canSeeProjects)
                        <a href="{{ url('/admin/projects') }}">Lihat proyek <span aria-hidden="true">↗</span></a>
                    @endif
                </div>
                @if (! $canSeeProjects)
                    <p class="empty-title">Tidak tersedia untuk peran Anda</p>
                    <p>Jadwal acara hanya tampil bagi peran yang boleh membuka proyek.</p>
                @elseif ($upcomingProjects->isEmpty())
                    <div class="dashboard-empty">
                        <span class="kpi-icon">@include('decora.icon', ['name' => 'folder'])</span>
                        <p class="empty-title">Belum ada event terjadwal</p>
                        <p>Event akan tampil setelah proyek dengan tanggal acara dibuat.</p>
                    </div>
                @else
                    <ul class="feed">
                        @foreach ($upcomingProjects as $project)
                            <li>
                                <span class="dot" aria-hidden="true"></span>
                                <div>
                                    <strong>{{ $project->name }}</strong>
                                    <span>{{ $project->event_date->locale('id')->translatedFormat('d M Y') }} · {{ $project->customer?->name ?? 'Tanpa pelanggan' }}{{ $project->venue ? ' · '.$project->venue : '' }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <div class="board">
            <section class="card">
                <div class="card-head">
                    <h2>Peringatan Inventory</h2>
                    <a href="{{ route('decora.inventory') }}">Lihat inventaris <span aria-hidden="true">↗</span></a>
                </div>
                <div class="dashboard-empty">
                    <span class="kpi-icon">@include('decora.icon', ['name' => 'box'])</span>
                    <p class="empty-title">Peringatan stok belum tersedia</p>
                    <p>Peringatan muncul setelah jumlah dan batas minimum stok tercatat.</p>
                </div>
                @if ($canSeeWarehouses)
                    <p class="warehouse-count">{{ $warehouseCount }} lokasi gudang tercatat</p>
                @endif
            </section>
            <section class="card">
                <div class="card-head">
                    <h2>Aktivitas Terbaru</h2>
                    @if ($canSeeActivities)
                        <a href="{{ url('/admin/log-aktivitas') }}">Lihat semua</a>
                    @endif
                </div>
                @if (! $canSeeActivities)
                    <p class="empty-title">Tidak tersedia untuk peran Anda</p>
                    <p>Riwayat perubahan hanya tampil bagi peran yang boleh membuka log aktivitas.</p>
                @elseif ($activities->isEmpty())
                    <p class="empty-title">Belum ada aktivitas</p>
                    <p>Perubahan pelanggan, vendor, kategori, dan gudang akan tampil di sini.</p>
                @else
                    <ul class="feed">
                        @foreach ($activities as $activity)
                            <li>
                                <span class="dot" aria-hidden="true"></span>
                                <div>
                                    <strong>{{ $activity['label'] }} — {{ $activity['subject'] }}</strong>
                                    <span>Oleh {{ $activity['actor'] }} · {{ $activity['time'] }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
