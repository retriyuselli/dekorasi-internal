@extends('decora.layouts.profil')

@section('title', $title)
@section('crumb')Daftar › <b>{{ $title }}</b>@endsection

@section('content')
    <style>
        .dd-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        .dd-head h1 { margin: 0; font-size: 1.5rem; font-weight: 700; }
        .dd-sub { margin: 4px 0 0; color: var(--pp-muted); font-size: 14px; }
        .dd-tools { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .dd-seg { display: inline-flex; padding: 4px; gap: 2px; border-radius: 999px; background: var(--pp-glass); border: 1px solid var(--pp-border); }
        .dd-seg a { padding: 7px 18px; border-radius: 999px; color: var(--pp-muted); font-size: 13px; font-weight: 600; text-decoration: none; }
        .dd-seg a.is-active { background: var(--pp-side); color: var(--pp-side-ink); }
        .dd-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
        .dd-search { display: flex; gap: 8px; align-items: center; }
        .dd-search input { height: 40px; min-width: 240px; border: 1px solid var(--pp-border); border-radius: 999px; padding: 0 16px; font: inherit; background: var(--pp-card); color: var(--pp-ink); }
        .dd-search button, .dd-btn { height: 40px; padding: 0 16px; border-radius: 999px; border: 0; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
        .dd-search button { background: var(--pp-side); color: var(--pp-side-ink); }
        .dd-btn { background: var(--pp-card); color: var(--pp-ink); border: 1px solid var(--pp-border); }
        .dd-btn.is-active { background: var(--pp-side); color: var(--pp-side-ink); border-color: transparent; }
        .dd-table { width: 100%; border-collapse: collapse; background: var(--pp-card); border-radius: 18px; overflow: hidden; box-shadow: var(--pp-shadow); }
        .dd-table th, .dd-table td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--pp-border); font-size: 13px; }
        .dd-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); }
        .dd-table td:first-child { font-weight: 600; }
        .dd-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
        .dd-card { background: var(--pp-card); border-radius: 18px; padding: 18px; box-shadow: var(--pp-shadow); display: flex; flex-direction: column; gap: 10px; }
        .dd-card h3 { margin: 0; font-size: 16px; font-weight: 700; }
        .dd-card dl { margin: 0; display: grid; gap: 6px; font-size: 13px; }
        .dd-card dt { color: var(--pp-muted); font-size: 11px; text-transform: uppercase; letter-spacing: .05em; }
        .dd-card dd { margin: 0; }
        .dd-badge { align-self: flex-start; padding: 3px 10px; border-radius: 999px; background: var(--pp-beige); font-size: 12px; }
        .dd-empty { padding: 24px; text-align: center; color: var(--pp-muted); grid-column: 1 / -1; }
        .dd-link { cursor: pointer; }
        .dd-link:hover td { background: rgba(70,100,77,.06); }
        .dd-link td a { color: var(--pp-ink); font-weight: 600; text-decoration: none; }
        .dd-card { color: inherit; text-decoration: none; }
        a.dd-card:hover { box-shadow: 0 2px 6px rgba(46,43,39,.08), 0 16px 34px rgba(46,43,39,.14); }
    </style>

    <div class="dd-head">
        <div>
            <h1>{{ $title }}</h1>
            <p class="dd-sub">{{ $subtitle }}</p>
        </div>
    </div>

    <div class="dd-bar">
        <div class="dd-tools">
            <form class="dd-search" method="GET">
                @if (($viewMode ?? 'tabel') === 'grid')<input type="hidden" name="view" value="grid">@endif
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari {{ strtolower($title) }}">
                <button type="submit">Cari</button>
            </form>
            <a class="dd-btn" href="{{ $adminUrl }}">Kelola di admin</a>
        </div>
        @if (($canChangeView ?? false))
            <nav class="dd-seg" aria-label="Tampilan">
                <a class="{{ ($viewMode ?? 'tabel') === 'tabel' ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['view' => 'tabel']) }}">Tabel</a>
                <a class="{{ ($viewMode ?? 'tabel') === 'grid' ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}">Grid</a>
            </nav>
        @endif
    </div>

    @if (($viewMode ?? 'tabel') === 'grid')
        <div class="dd-grid">
            @forelse ($items as $row)
                @php($tag = isset($row['url']) ? 'a' : 'div')
                <{{ $tag }} class="dd-card" @isset($row['url']) href="{{ $row['url'] }}" @endisset>
                    <span class="dd-badge">{{ $row['card']['badge'] }}</span>
                    <h3>{{ $row['card']['title'] }}</h3>
                    <dl>
                        @foreach ($row['card']['lines'] as [$label, $value])
                            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                </{{ $tag }}>
            @empty
                <p class="dd-empty">Belum ada data{{ $q !== '' ? ' untuk pencarian ini' : '' }}.</p>
            @endforelse
        </div>
    @else
        <table class="dd-table">
            <thead>
                <tr>
                    @foreach ($headers as $header)<th>{{ $header }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $row)
                    <tr @if ($row['url']) class="dd-link" onclick="window.location='{{ $row['url'] }}'" @endif>
                        @foreach ($row['cells'] as $i => $cell)
                            <td>@if ($i === 0 && $row['url'])<a href="{{ $row['url'] }}">{{ $cell }}</a>@else{{ $cell }}@endif</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headers) }}" class="dd-empty">Belum ada data{{ $q !== '' ? ' untuk pencarian ini' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @include('decora.partials.pager', ['paginator' => $items])
@endsection
