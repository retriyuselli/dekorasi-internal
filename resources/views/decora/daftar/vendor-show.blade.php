@extends('decora.layouts.profil')

@section('title', $vendor->name)
@section('crumb')Vendor › <b>{{ $vendor->name }}</b>@endsection

@section('content')
    <style>
        .vs-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 18px; }
        .vs-head h1 { margin: 0; font-size: 1.5rem; font-weight: 700; }
        .vs-head p { margin: 4px 0 0; color: var(--pp-muted); font-size: 14px; }
        .vs-btn { height: 40px; padding: 0 16px; border-radius: 999px; border: 1px solid var(--pp-border); background: var(--pp-card); color: var(--pp-ink); font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; }
        .vs-info { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; margin-bottom: 22px; }
        .vs-info div { background: var(--pp-card); border-radius: 18px; padding: 16px 18px; box-shadow: var(--pp-shadow); }
        .vs-info dt { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); margin-bottom: 4px; }
        .vs-info dd { margin: 0; font-size: 14px; }
        .vs-section h2 { font-size: 16px; font-weight: 700; margin: 0 0 10px; }
        .vs-table { width: 100%; border-collapse: collapse; background: var(--pp-card); border-radius: 18px; overflow: hidden; box-shadow: var(--pp-shadow); }
        .vs-table th, .vs-table td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--pp-border); font-size: 13px; }
        .vs-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--pp-muted); }
        .vs-table .num { text-align: right; font-variant-numeric: tabular-nums; }
        .vs-empty { padding: 24px; text-align: center; color: var(--pp-muted); }
    </style>

    <div class="vs-head">
        <div>
            <h1>{{ $vendor->name }}</h1>
            <p>{{ $vendor->category?->label() ?? 'Tanpa kategori' }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="vs-btn" href="{{ route('decora.vendor.index') }}">Kembali ke daftar</a>
            <a class="vs-btn" href="{{ $adminUrl }}">Kelola di admin</a>
        </div>
    </div>

    <dl class="vs-info">
        <div><dt>Kontak</dt><dd>{{ $vendor->contact_person ?: '—' }}</dd></div>
        <div><dt>Telepon</dt><dd>{{ $vendor->phone ?: '—' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $vendor->email ?: '—' }}</dd></div>
        <div><dt>Alamat</dt><dd>{{ $vendor->address ?: '—' }}</dd></div>
    </dl>

    <section class="vs-section">
        <h2>Barang dari vendor ini</h2>
        <table class="vs-table">
            <thead>
                <tr>
                    <th>Nama barang</th>
                    <th class="num">Harga modal</th>
                    <th class="num">Harga jual</th>
                    <th class="num">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td class="num">{{ \App\Support\Money::rupiah($item->cost_price) }}</td>
                        <td class="num">{{ \App\Support\Money::rupiah($item->sell_price) }}</td>
                        <td class="num">{{ \App\Support\Money::quantity($item->quantity) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="vs-empty">Vendor ini belum punya barang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
