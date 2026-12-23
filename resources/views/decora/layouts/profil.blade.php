@php
    $user = auth()->user();
    $roles = $user->getRoleNames();
    $initials = collect(explode(' ', (string) $user->name))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    // Lonceng: penawaran yang sudah dikirim dan menunggu jawaban klien.
    $waitingQuotes = $user->can(\App\Support\ShieldPermission::make('viewAny', 'Quotation'))
        ? \App\Models\Quotation::query()->where('status', \App\Enums\QuotationStatus::Sent)->count()
        : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard Profil') — DECORA ERP</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=albert-sans:400,500,600,700,800" rel="stylesheet">
    <script>if (localStorage.getItem('decora-theme') === 'dark') document.documentElement.dataset.theme = 'dark';</script>
    <script>
        function decoraToggleTheme(btn) {
            const d = document.documentElement;
            const ganti = () => {
                const dark = d.dataset.theme !== 'dark';
                dark ? d.dataset.theme = 'dark' : delete d.dataset.theme;
                localStorage.setItem('decora-theme', dark ? 'dark' : 'light');
            };
            // Tanpa View Transition API atau saat pengguna memilih gerak dikurangi, tema langsung berganti.
            if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return ganti();
            const r = btn.getBoundingClientRect();
            const x = r.left + r.width / 2, y = r.top + r.height / 2;
            const jari = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
            document.startViewTransition(ganti).ready.then(() => d.animate(
                { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${jari}px at ${x}px ${y}px)`] },
                { duration: 560, easing: 'cubic-bezier(.65,0,.35,1)', pseudoElement: '::view-transition-new(root)' },
            )).catch(() => {});
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/decora.css') }}?v={{ filemtime(public_path('css/decora.css')) }}">
    <style>
        /* Palet terang "Pastel Krem" dari profil maknafinance (palette 1). */
        :root {
            /* Variabel dari decora.css dipetakan ke palet krem maknafinance, agar bagian dashboard ikut tema. */
            --bg: #f4ede7; --card: #faf3ed; --line: #e0d5c8; --muted: #675f57; --text: #2e2b27;
            --green: #46644d; --green-soft: #e4d2be; --navy: #919e97; --navy-2: #2c3538;
            --pp-font: "Albert Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            --pp-page: #f4ede7; --pp-card: #faf3ed; --pp-ink: #2e2b27; --pp-ink-2: #48433d; --pp-muted: #675f57;
            --pp-border: #e0d5c8; --pp-side: #919e97; --pp-side-ink: #1d221e; --pp-side-muted: #2c3538;
            --pp-beige: #e4d2be; --pp-sand: #e4d2be; --pp-mint: #cbcdc2; --pp-slate: #cfd2d1;
            --pp-rose: #ebcdbf; --pp-lilac: #ddd6e8; --pp-good: #46644d; --pp-bad: #a0412b;
            --pp-shadow: 0 2px 6px rgba(46,43,39,.05), 0 12px 28px rgba(46,43,39,.09);
            --pp-warn: #9a6b1f; --pp-warn-bg: #f3e3c4; --pp-warn-ink: #7a5316; --pp-bad-ink: #7a2e1f;
            --pp-glass: rgba(255,255,255,.55); --pp-group: rgba(255,255,255,.22); --pp-hover: rgba(255,255,255,.35);
            color-scheme: light;
        }
        /* Mode gelap: palet krem dibalik menjadi cokelat tua yang hangat. */
        :root[data-theme="dark"] {
            --bg: #1c1a18; --card: #262320; --line: #3a3530; --muted: #a69c91; --text: #ede6de;
            --green: #8fb898; --green-soft: #4a4034; --navy: #59665f; --navy-2: #c9d1cc;
            --pp-page: #1c1a18; --pp-card: #262320; --pp-ink: #ede6de; --pp-ink-2: #d3cac0; --pp-muted: #a69c91;
            --pp-border: #3a3530; --pp-side: #2b322e; --pp-side-ink: #e3e8e4; --pp-side-muted: #a9b4ae;
            --pp-beige: #4a4034; --pp-sand: #3f372d; --pp-mint: #313a33; --pp-slate: #30363a;
            --pp-rose: #4a3129; --pp-lilac: #37334a; --pp-good: #8fb898; --pp-bad: #e08a72;
            --pp-shadow: 0 2px 6px rgba(0,0,0,.25), 0 12px 28px rgba(0,0,0,.35);
            --pp-warn: #e0b062; --pp-warn-bg: #4a3c22; --pp-warn-ink: #f0cf8f; --pp-bad-ink: #f3b19f;
            --pp-glass: rgba(255,255,255,.06); --pp-group: rgba(255,255,255,.05); --pp-hover: rgba(255,255,255,.08);
            color-scheme: dark;
        }
        .pp-usermenu { margin-top: auto; position: relative; }
        .pp-usermenu > summary { list-style: none; cursor: pointer; }
        .pp-usermenu > summary::-webkit-details-marker { display: none; }
        .pp-usercard { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 22px; background: var(--pp-card); border: 1px solid var(--pp-border); }
        .pp-usercard .pp-avatar { flex: 0 0 auto; }
        .pp-usertext { flex: 1; min-width: 0; display: flex; flex-direction: column; line-height: 1.3; }
        .pp-usertext strong { font-size: 14px; color: var(--pp-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pp-usertext small { font-size: 12px; color: var(--pp-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pp-chev { width: 18px; height: 18px; color: var(--pp-muted); flex: 0 0 auto; }
        .pp-menu { position: absolute; left: 0; right: 0; bottom: calc(100% + 10px); background: var(--pp-card); border: 1px solid var(--pp-border); border-radius: 26px; padding: 14px 10px; box-shadow: var(--pp-shadow); z-index: 20; }
        .pp-menu-head { font-size: 12px; font-weight: 700; letter-spacing: .06em; color: var(--pp-muted); padding: 4px 14px 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pp-menu-item { display: flex; align-items: center; gap: 14px; width: 100%; padding: 11px 14px; border: 0; border-radius: 14px; background: none; color: var(--pp-ink); font: inherit; font-size: 15px; text-decoration: none; text-align: left; cursor: pointer; }
        .pp-menu-item svg { width: 20px; height: 20px; flex: 0 0 auto; color: var(--pp-muted); }
        .pp-menu-item:hover { background: rgba(70,100,77,.08); }
        .pp-menu-danger, .pp-menu-danger svg { color: var(--pp-bad); }
        .pp-menu-sep { border: 0; border-top: 1px solid var(--pp-border); margin: 8px 6px; }
        .pp-menu form { margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: var(--pp-page); color: var(--pp-ink); font-family: var(--pp-font); font-size: 14px; line-height: 1.45; }
        a { color: inherit; }
        .pp-shell { display: grid; grid-template-columns: 260px minmax(0, 1fr); min-height: 100vh; }
        @media (max-width: 1023px) { .pp-shell { grid-template-columns: 1fr; } .pp-side { display: none; } }

        /* Sidebar */
        .pp-side { background: var(--pp-side); padding: 16px 12px; display: flex; flex-direction: column; gap: 12px; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        .pp-me { display: flex; align-items: center; gap: 10px; padding: 8px 6px 4px; color: var(--pp-side-ink); text-decoration: none; }
        .pp-me strong { display: block; font-size: 14px; }
        .pp-me small { font-size: 12px; color: var(--pp-side-muted); }
        .pp-avatar { width: 40px; height: 40px; border-radius: 999px; display: flex; align-items: center; justify-content: center; font-weight: 700; background: var(--pp-beige); color: var(--pp-ink); flex-shrink: 0; }
        .pp-group { background: var(--pp-group); border-radius: 18px; padding: 8px; display: grid; gap: 6px; }
        .pp-group h3 { margin: 6px 8px; font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: var(--pp-side-muted); font-weight: 700; }
        .pp-link { display: block; padding: 9px 14px; border-radius: 999px; text-decoration: none; color: var(--pp-side-ink); font-size: 13px; }
        .pp-link:hover { background: var(--pp-hover); }
        .pp-link.is-active { background: var(--pp-card); color: var(--pp-ink); font-weight: 600; box-shadow: var(--pp-shadow); }

        /* Main */
        .pp-main { padding: 20px 28px 40px; min-width: 0; }
        .pp-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 24px; }
        .pp-crumb { font-size: 13px; color: var(--pp-muted); }
        .pp-crumb b { color: var(--pp-ink); font-weight: 600; }
        .pp-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .pp-pill { display: inline-flex; align-items: center; gap: 6px; min-height: 40px; padding: 8px 16px; border-radius: 999px; background: var(--pp-card); color: var(--pp-ink); border: 1px solid var(--pp-border); text-decoration: none; font-size: 13px; box-shadow: var(--pp-shadow); }
        .pp-pill--primary { background: var(--pp-side); color: var(--pp-side-ink); border-color: transparent; }
        .pp-pill--primary { min-height: 48px; padding: 10px 22px; font-size: 15px; font-weight: 500; }
        .pp-icon { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 48px; height: 48px; border-radius: 999px; background: var(--pp-card); border: 1px solid var(--pp-border); color: var(--pp-ink); cursor: pointer; text-decoration: none; padding: 0; box-shadow: var(--pp-shadow); }
        .pp-icon svg { width: 20px; height: 20px; }
        .pp-icon .pp-sun, :root[data-theme="dark"] .pp-icon .pp-moon { display: none; }
        :root[data-theme="dark"] .pp-icon .pp-sun { display: block; }
        .pp-dot { position: absolute; top: -4px; right: -4px; min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background: var(--pp-bad); color: #fff; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; border: 2px solid var(--pp-page); }
        :root[data-theme="dark"] .pp-dot { color: #1c1a18; }
        .pp-user { display: inline-flex; align-items: center; gap: 12px; min-height: 48px; padding: 4px 4px 4px 20px; border-radius: 999px; background: var(--pp-card); border: 1px solid var(--pp-border); text-decoration: none; font-size: 15px; box-shadow: var(--pp-shadow); }
        .pp-user .pp-avatar { width: 40px; height: 40px; font-size: 13px; }

        .pp-hero h1 { margin: 0; font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 700; letter-spacing: -.01em; }
        .pp-hero p { margin: 6px 0 0; color: var(--pp-muted); }
        .pp-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 26px 0 28px; }
        @media (min-width: 1100px) { .pp-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .pp-stat { border-radius: 18px; padding: 18px; box-shadow: var(--pp-shadow); min-width: 0; }
        .pp-stat__label { font-size: 11px; color: var(--pp-muted); text-transform: uppercase; letter-spacing: .05em; }
        .pp-stat__value { margin-top: 10px; font-size: 1.5rem; font-weight: 800; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
        .pp-stat__hint { margin-top: 4px; font-size: 12px; color: var(--pp-ink-2); }
        .pp-tone-mint { background: var(--pp-mint); } .pp-tone-sand { background: var(--pp-sand); } .pp-tone-lilac { background: var(--pp-lilac); }
        .pp-tone-rose { background: var(--pp-rose); } .pp-tone-beige { background: var(--pp-beige); } .pp-tone-slate { background: var(--pp-slate); }

        .pp-section-title { margin: 0 0 12px; font-size: 1.1rem; font-weight: 700; }
        .pp-pair { display: grid; gap: 16px; }
        @media (min-width: 1024px) { .pp-pair { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .pp-panel { border-radius: 18px; background: var(--pp-card); box-shadow: var(--pp-shadow); overflow: hidden; min-width: 0; }
        .pp-panel__head { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--pp-border); }
        .pp-panel__head h2 { margin: 0; font-size: 1rem; font-weight: 700; }
        .pp-panel__head a { font-size: 12px; color: var(--pp-muted); text-decoration: none; }
        .pp-list { display: grid; gap: 10px; padding: 12px; }
        .pp-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 14px; background: var(--pp-page); border: 1px solid var(--pp-border); }
        .pp-row__sub { font-size: 12px; color: var(--pp-muted); overflow-wrap: anywhere; }
        .pp-row__amount { font-weight: 700; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .pp-empty { padding: 16px; font-size: 13px; color: var(--pp-muted); }
        /* Semua widget punya panjang yang sama, baik dalam satu baris maupun antarbaris. */
        /* Lebar bagian dashboard disamakan dengan kartu di atasnya. */
        .pp-main .dashboard { max-width: none; margin: 0; padding: 0; }
        /* Area grafik ikut tema hangat, bukan biru bawaan decora.css. */
        .chart-card .plot { background: transparent; border-color: var(--pp-border); background-image: repeating-linear-gradient(rgba(0,0,0,0) 0, rgba(0,0,0,0) 28px, var(--pp-border) 28px, var(--pp-border) 29px); }
        .dashboard .board { align-items: stretch; }
        .dashboard .board > .card { height: 100%; min-height: 420px; }
        nav[role="navigation"] svg { width: 16px; height: 16px; flex: none; }
        .dp-pager { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-top: 14px; padding: 12px 16px; background: var(--pp-card); border-radius: 18px; box-shadow: var(--pp-shadow); font-size: 13px; color: var(--pp-muted); }
        .dp-ctrl { display: flex; align-items: center; gap: 12px; }
        .dp-page { font-weight: 700; color: var(--pp-ink); font-variant-numeric: tabular-nums; }
        .dp-btn { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 12px; border: 1px solid var(--pp-border); background: var(--pp-page); color: var(--pp-ink); font-size: 18px; text-decoration: none; }
        .dp-btn.is-disabled { opacity: .4; }
        /* Bagian dashboard dari decora.css memakai warna terangnya sendiri; disesuaikan saat mode gelap. */
        :root[data-theme="dark"] .pp-main .dashboard { --green: var(--pp-good); --green-soft: var(--pp-beige); }
        :root[data-theme="dark"] .pp-main .chip, :root[data-theme="dark"] .pp-main .period { background: var(--pp-page); color: var(--pp-ink); border-color: var(--pp-border); }
        :root[data-theme="dark"] .pp-main .dashboard-empty { background: var(--pp-page); }
        /* Animasi ganti tema: lingkaran membesar dari tombol, seperti di maknafinance (lihat decoraToggleTheme). */
        ::view-transition-old(root), ::view-transition-new(root) { animation: none; mix-blend-mode: normal; }
    </style>
</head>
<body>
<div class="pp-shell">
    <aside class="pp-side" aria-label="Menu">
        <a class="pp-me" href="{{ route('decora.profil') }}">
            <span class="pp-avatar">{{ $initials }}</span>
            <span><strong>{{ $user->name }}</strong><small style="display:block">{{ $user->email }}</small><small style="display:block">{{ $roles->isNotEmpty() ? $roles->implode(', ') : 'Belum ada peran' }}</small></span>
        </a>

        <div class="pp-group">
            <h3>Utama</h3>
            <a class="pp-link @yield('nav-dashboard')" href="{{ route('decora.profil') }}">Ringkasan</a>
        </div>

        <div class="pp-group">
            <h3>Penjualan & Proyek</h3>
            <a class="pp-link {{ request()->routeIs('decora.prospek.index') ? 'is-active' : '' }}" href="{{ route('decora.prospek.index') }}">Prospek</a>
            <a class="pp-link @yield('nav-project')" href="{{ route('decora.proyek.index') }}">Proyek</a>
            <a class="pp-link {{ request()->routeIs('decora.penawaran.*') ? 'is-active' : '' }}" href="{{ route('decora.penawaran.index') }}">Penawaran</a>
            <a class="pp-link {{ request()->routeIs('decora.produk.index') ? 'is-active' : '' }}" href="{{ route('decora.produk.index') }}">Produk</a>
            <a class="pp-link {{ request()->routeIs('decora.vendor.*') ? 'is-active' : '' }}" href="{{ route('decora.vendor.index') }}">Vendor</a>
        </div>

        <div class="pp-group">
            <h3>Operasional</h3>
            <a class="pp-link" href="{{ route('decora.module', 'proyek') }}">Proyek Dekorasi</a>
            <a class="pp-link @yield('nav-inventory')" href="{{ route('decora.inventory') }}">Gudang & Inventory</a>
            <a class="pp-link" href="{{ route('decora.module', 'logistik') }}">Logistik</a>
            <a class="pp-link" href="{{ route('decora.module', 'crew') }}">Crew & Produksi</a>
        </div>

        <div class="pp-group">
            <h3>Keuangan</h3>
            <a class="pp-link" href="{{ route('decora.module', 'penawaran') }}">Penawaran & Invoice</a>
            <a class="pp-link" href="{{ route('decora.module', 'laporan') }}">Laporan</a>
        </div>

        <div class="pp-group">
            <h3>Sistem</h3>
            <a class="pp-link" href="{{ url('/admin/pengaturan-perusahaan') }}">Profil Perusahaan</a>
            <a class="pp-link" href="{{ url('/admin/users') }}">Pengguna & Hak Akses</a>
            <a class="pp-link" href="{{ url('/admin/log-aktivitas') }}">Activity Log</a>
        </div>

        <details class="pp-usermenu">
            <summary class="pp-usercard">
                <span class="pp-avatar">{{ $initials }}</span>
                <span class="pp-usertext"><strong>{{ $user->name }}</strong><small>{{ $roles->isNotEmpty() ? $roles->first() : 'Belum ada peran' }} · {{ $user->email }}</small></span>
                <svg class="pp-chev" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m8 9 4-4 4 4M8 15l4 4 4-4"/></svg>
            </summary>
            <div class="pp-menu" role="menu">
                <div class="pp-menu-head">{{ mb_strtoupper($user->name) }} · {{ mb_strtoupper($roles->first() ?? 'Tanpa peran') }}</div>
                <a class="pp-menu-item" role="menuitem" href="{{ route('decora.profil.edit') }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
                    Edit profil
                </a>
                <a class="pp-menu-item" role="menuitem" href="{{ url('/admin/pengaturan-perusahaan') }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/></svg>
                    Pengaturan
                </a>
                <hr class="pp-menu-sep">
                <a class="pp-menu-item" role="menuitem" href="{{ url('/admin') }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/></svg>
                    Admin Panel
                </a>
                <hr class="pp-menu-sep">
                <form method="POST" action="{{ route('decora.logout') }}">
                    @csrf
                    <button type="submit" class="pp-menu-item pp-menu-danger" role="menuitem">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </details>
    </aside>

    <main class="pp-main">
        <div class="pp-top">
            <div class="pp-crumb">@yield('crumb')</div>
            <div class="pp-actions">
                <button type="button" class="pp-icon" aria-label="Ganti mode terang/gelap" onclick="decoraToggleTheme(this)">
                    <svg class="pp-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    <svg class="pp-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
                @if ($waitingQuotes !== null)
                    <a class="pp-icon" href="{{ route('decora.penawaran.index', ['status' => \App\Enums\QuotationStatus::Sent->value]) }}" aria-label="Penawaran menunggu jawaban klien: {{ $waitingQuotes }}" title="Penawaran menunggu jawaban klien">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        @if ($waitingQuotes > 0)<span class="pp-dot">{{ $waitingQuotes > 99 ? '99+' : $waitingQuotes }}</span>@endif
                    </a>
                @endif
                <a class="pp-user" href="{{ route('decora.profil') }}">
                    {{ $user->name }}
                    <span class="pp-avatar">{{ $initials }}</span>
                </a>
                <a class="pp-pill pp-pill--primary" href="{{ url('/admin/quotations/create') }}">+ Penawaran baru</a>
            </div>
        </div>

        @yield('content')
    </main>
</div>
</body>
</html>
