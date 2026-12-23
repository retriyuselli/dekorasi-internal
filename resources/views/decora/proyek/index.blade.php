@extends('decora.layouts.profil')

@section('title', 'Proyek')
@section('crumb')Penjualan & Proyek › <b>Proyek</b>@endsection
@section('nav-project', 'is-active')

@section('content')
    <style>
        .pr-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 16px; }
        .pr-head h1 { margin: 0; font-size: 1.6rem; font-weight: 700; }
        .pr-head p { margin: 4px 0 0; color: var(--pp-muted); font-size: 13px; }
        .pr-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 14px; }
        .pr-filter input { min-height: 40px; padding: 8px 16px; border-radius: 999px; border: 1px solid var(--pp-border); background: var(--pp-page); color: var(--pp-ink); font: inherit; font-size: 13px; min-width: 220px; }
        .pr-chip { padding: 7px 12px; border-radius: 999px; background: var(--pp-card); border: 1px solid var(--pp-border); color: var(--pp-ink); text-decoration: none; font-size: 12px; }
        .pr-chip.is-active { background: var(--pp-side); color: var(--pp-side-ink); border-color: transparent; }
        .pr-btn { min-height: 40px; padding: 8px 16px; border-radius: 999px; border: 1px solid var(--pp-border); background: var(--pp-card); color: var(--pp-ink); font: inherit; font-size: 13px; cursor: pointer; }
        .pr-table { width: 100%; border-collapse: collapse; background: var(--pp-card); border-radius: 18px; overflow: hidden; box-shadow: var(--pp-shadow); }
        .pr-table th, .pr-table td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--pp-border); font-size: 13px; vertical-align: middle; }
        .pr-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); }
        .pr-table a { color: var(--pp-ink); font-weight: 600; text-decoration: none; }
        .pr-table small { color: var(--pp-muted); font-size: 12px; }
        .pr-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--pp-beige); font-size: 12px; }
        .pr-badge--berjalan { background: var(--pp-warn-bg); color: var(--pp-warn-ink); }
        .pr-badge--selesai { background: var(--pp-mint); }
        .pr-badge--cancel { background: var(--pp-rose); color: var(--pp-bad-ink); }
        .pr-empty { padding: 26px; text-align: center; color: var(--pp-muted); }
        .pr-pager { margin-top: 12px; }
        .seg { display: inline-flex; padding: 4px; gap: 2px; border-radius: 999px; background: var(--pp-glass); border: 1px solid var(--pp-border); }
        .seg a { padding: 7px 18px; border-radius: 999px; color: var(--pp-muted); font-size: 13px; font-weight: 600; text-decoration: none; }
        .seg a.is-active { background: var(--pp-side); color: var(--pp-side-ink); }
        .pr-split { justify-content: space-between; margin-bottom: 14px; }
        .pr-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .pr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; }
        .pr-card { background: var(--pp-card); border-radius: 18px; padding: 18px; box-shadow: var(--pp-shadow); display: flex; flex-direction: column; gap: 8px; color: inherit; text-decoration: none; }
        a.pr-card:hover { box-shadow: 0 2px 6px rgba(46,43,39,.08), 0 16px 34px rgba(46,43,39,.14); }
        .pr-card strong { font-size: 15px; }
        .pr-card small, .pr-card .muted { color: var(--pp-muted); font-size: 13px; }
    </style>

    <header class="pr-head">
        <div>
            <h1>Proyek</h1>
            <p>Daftar acara yang sedang dan pernah dikerjakan.</p>
        </div>
    </header>

    <form class="pr-filter" method="get" action="{{ route('decora.proyek.index') }}">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau kode proyek" maxlength="100">
        @if ($filters['status'] !== '')<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <button class="pr-btn" type="submit">Cari</button>
    </form>

    <div class="pr-filter pr-split">
    <nav class="pr-chips" aria-label="Filter status">
        <a class="pr-chip {{ $filters['status'] === '' ? 'is-active' : '' }}" href="{{ route('decora.proyek.index', array_filter(['q' => $filters['q'], 'view' => $viewMode === 'grid' ? 'grid' : null])) }}">Semua</a>
        @foreach ($statuses as $status)
            <a class="pr-chip {{ $filters['status'] === $status->value ? 'is-active' : '' }}" href="{{ route('decora.proyek.index', array_filter(['q' => $filters['q'], 'status' => $status->value, 'view' => $viewMode === 'grid' ? 'grid' : null])) }}">{{ $status->label() }}</a>
        @endforeach
    </nav>
        <nav class="seg" aria-label="Tampilan">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'tabel']) }}" class="{{ $viewMode === 'tabel' ? 'is-active' : '' }}">Tabel</a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}" class="{{ $viewMode === 'grid' ? 'is-active' : '' }}">Grid</a>
        </nav>
    </div>

    @if ($viewMode === 'grid')
        <div class="pr-grid">
            @forelse ($projects as $project)
                <a class="pr-card" href="{{ route('decora.proyek.show', $project) }}">
                    <span class="pr-badge pr-badge--{{ $project->status->value }}" style="align-self:flex-start">{{ $project->status->label() }}</span>
                    <strong>{{ $project->name }}</strong>
                    <small>{{ $project->code }} · {{ $project->prospect?->name ?? 'Tanpa prospek' }}</small>
                    <span class="muted">{{ $project->event_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</span>
                    <span class="muted">{{ $project->venue ?: '—' }}</span>
                    <span class="muted">PJ: {{ $project->projectManager?->name ?? '—' }}</span>
                </a>
            @empty
                <p class="pr-empty" style="grid-column:1/-1">Belum ada proyek{{ $filters['q'] !== '' || $filters['status'] !== '' ? ' yang cocok dengan pencarian ini' : '' }}.</p>
            @endforelse
        </div>
    @else
        <table class="pr-table">
            <thead>
                <tr>
                    <th>Proyek</th>
                    <th>Tanggal acara</th>
                    <th>Lokasi</th>
                    <th>Penanggung jawab</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr>
                        <td>
                            <a href="{{ route('decora.proyek.show', $project) }}">{{ $project->name }}</a><br>
                            <small>{{ $project->code }} · {{ $project->prospect?->name ?? 'Tanpa prospek' }}</small>
                        </td>
                        <td>{{ $project->event_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                        <td>{{ $project->venue ?: '—' }}</td>
                        <td>{{ $project->projectManager?->name ?? '—' }}</td>
                        <td><span class="pr-badge pr-badge--{{ $project->status->value }}">{{ $project->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="pr-empty">Belum ada proyek{{ $filters['q'] !== '' || $filters['status'] !== '' ? ' yang cocok dengan pencarian ini' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @include('decora.partials.pager', ['paginator' => $projects])
@endsection
