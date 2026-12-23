<div class="dashboard">
        <section class="kpis" aria-label="Ringkasan operasional">
            <article class="kpi">
                <div class="kpi-top"><span class="kpi-icon">@include('decora.icon', ['name' => 'folder'])</span><p>Proyek Aktif</p></div>
                <strong>{{ $canSeeProjects ? $activeProjectCount : '—' }}</strong>
                <span>{{ $canSeeProjects ? 'Pending atau sedang berjalan' : 'Tidak tersedia untuk peran Anda' }}</span>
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
                    <div>
                        <p style="margin:0 0 4px;font-size:12px;color:var(--muted)">Grafik pencapaian</p>
                        <h2>Target vs realisasi per bulan</h2>
                    </div>
                    <span class="chip">Tahun {{ now()->year }}</span>
                </div>
                <div class="plot">
                    @php
                        $maxRevenue = collect($revenueByMonth)->max(fn (array $bar): float => max($bar['target'], $bar['value'])) ?: 0;
                        $pct = fn (float $amount): float => $maxRevenue > 0 ? round($amount / $maxRevenue * 100, 2) : 0;
                    @endphp
                    @if (! $canSeeRevenue)
                        <div class="dashboard-empty">
                            <p class="empty-title">Tidak tersedia untuk peran Anda</p>
                            <p>Grafik pencapaian hanya tampil bagi peran yang boleh melihat pembayaran.</p>
                        </div>
                    @elseif ($maxRevenue <= 0)
                        <div class="dashboard-empty">
                            <span class="kpi-icon">@include('decora.icon', ['name' => 'chart'])</span>
                            <p class="empty-title">Belum ada data pencapaian</p>
                            <p>Tagihan dan pembayaran yang tercatat akan tampil di grafik ini.</p>
                        </div>
                    @else
                        <div style="display:flex;align-items:flex-end;gap:10px;height:220px;padding-top:8px;border-bottom:1px solid var(--pp-border);">
                            @foreach ($revenueByMonth as $bar)
                                @php $achieved = $bar['target'] > 0 && $bar['value'] >= $bar['target']; @endphp
                                <div title="{{ $bar['label'] }} — Target {{ \App\Support\Money::rupiah($bar['target']) }} · Realisasi {{ \App\Support\Money::rupiah($bar['value']) }}" style="flex:1;display:flex;flex-direction:column;align-items:center;height:100%;">
                                    <div style="flex:1;width:100%;display:flex;align-items:flex-end;justify-content:center;gap:4px;">
                                        <div style="width:40%;max-width:18px;height:{{ $pct($bar['target']) }}%;background:var(--pp-beige);border-radius:6px 6px 0 0;"></div>
                                        <div style="width:40%;max-width:18px;height:{{ $pct($bar['value']) }}%;background:{{ $achieved ? 'var(--pp-good)' : 'var(--pp-side)' }};border-radius:6px 6px 0 0;"></div>
                                    </div>
                                    <span style="font-size:12px;margin-top:8px;">{{ $bar['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="legend">
                    <span><i class="swatch" style="background:var(--pp-beige)"></i> Target</span>
                    <span><i class="swatch" style="background:var(--pp-side)"></i> Pencapaian</span>
                    <span><i class="swatch" style="background:var(--pp-good)"></i> Tercapai</span>
                </div>
            </section>
            <section class="card">
                <div class="card-head">
                    <h2>Jadwal Event Mendatang</h2>
                    @if ($canSeeProjects)
                        <a href="{{ route('decora.proyek.index') }}">Lihat proyek <span aria-hidden="true">↗</span></a>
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
                                    <strong><a href="{{ route('decora.proyek.show', $project) }}">{{ $project->name }}</a></strong>
                                    <span>{{ $project->event_date->locale('id')->translatedFormat('d M Y') }} · {{ $project->prospect?->name ?? 'Tanpa prospek' }}{{ $project->venue ? ' · '.$project->venue : '' }}</span>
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
                @if (! $canSeeItems)
                    <div class="dashboard-empty">
                        <p class="empty-title">Tidak tersedia untuk peran Anda</p>
                        <p>Peringatan stok hanya tampil bagi peran yang boleh membuka data barang.</p>
                    </div>
                @elseif ($lowStock->isEmpty())
                    <div class="dashboard-empty">
                        <span class="kpi-icon">@include('decora.icon', ['name' => 'box'])</span>
                        <p class="empty-title">Stok aman</p>
                        <p>Tidak ada barang yang sudah di bawah stok minimum. Atur batasnya di data barang.</p>
                    </div>
                @else
                    <ul class="pp-list" style="list-style:none;margin:0;padding:0;display:grid;gap:10px;">
                        @foreach ($lowStock as $row)
                            <li style="display:flex;justify-content:space-between;gap:12px;align-items:center;padding:10px 12px;border:1px solid var(--line);border-radius:12px;">
                                <div>
                                    <strong>{{ $row['name'] }}</strong>
                                    <div style="font-size:12px;color:var(--muted)">{{ $row['code'] }} · minimum {{ \App\Support\Money::quantity($row['min']) }} {{ $row['unit'] }}</div>
                                </div>
                                <span style="font-weight:700;color:{{ $row['stock'] <= 0 ? 'var(--pp-bad)' : 'var(--pp-warn)' }};white-space:nowrap">{{ \App\Support\Money::quantity($row['stock']) }} {{ $row['unit'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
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
