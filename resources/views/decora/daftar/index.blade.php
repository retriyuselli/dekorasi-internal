@extends('decora.layouts.profil')

@section('title', $title)
@section('crumb')Daftar › <b>{{ $title }}</b>@endsection

@section('content')
    <style>
        .dd-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        .dd-head h1 { margin: 0; font-size: 1.5rem; font-weight: 700; }
        .dd-search { display: flex; gap: 8px; align-items: center; }
        .dd-search input { height: 40px; min-width: 240px; border: 1px solid var(--pp-border); border-radius: 999px; padding: 0 16px; font: inherit; background: #fffdfa; color: var(--pp-ink); }
        .dd-search button, .dd-admin { height: 40px; padding: 0 16px; border-radius: 999px; border: 0; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
        .dd-search button { background: var(--pp-side); color: var(--pp-side-ink); }
        .dd-admin { background: var(--pp-card); color: var(--pp-ink); border: 1px solid var(--pp-border); }
        .dd-table { width: 100%; border-collapse: collapse; background: var(--pp-card); border-radius: 18px; overflow: hidden; box-shadow: var(--pp-shadow); }
        .dd-table th, .dd-table td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--pp-border); font-size: 13px; }
        .dd-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); }
        .dd-table td:first-child { font-weight: 600; }
        .dd-empty { padding: 24px; text-align: center; color: var(--pp-muted); }
    </style>

    <div class="dd-head">
        <h1>{{ $title }}</h1>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <form class="dd-search" method="GET">
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari {{ strtolower($title) }}">
                <button type="submit">Cari</button>
            </form>
            <a class="dd-admin" href="{{ $adminUrl }}">Kelola di admin</a>
        </div>
    </div>

    <table class="dd-table">
        <thead>
            <tr>
                @foreach ($headers as $header)<th>{{ $header }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $row)
                <tr>
                    @foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}" class="dd-empty">Belum ada data{{ $q !== '' ? ' untuk pencarian ini' : '' }}.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:14px">{{ $items->links() }}</div>
@endsection
