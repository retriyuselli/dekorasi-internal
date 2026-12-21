<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Masuk — DECORA ERP</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=albert-sans:400,500,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/decora-auth.css') }}?v={{ filemtime(public_path('css/decora-auth.css')) }}">
    <style>
        :root {
            --page: #f4ede7; --card: #faf3ed; --border: #e0d5c8; --ink: #2e2b27; --muted: #675f57;
            --side: #919e97; --side-ink: #1d221e; --beige: #e4d2be;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: "Albert Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            background: var(--page); color: var(--ink); font-size: 15px; line-height: 1.5;
            min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
        }
        .brand-panel {
            background: var(--side); color: var(--side-ink);
            padding: 56px 64px; display: flex; flex-direction: column; justify-content: space-between; gap: 48px;
        }
        .brand { display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; font-weight: 700; font-size: 20px; }
        .mark { width: 42px; height: 42px; border-radius: 14px; background: var(--side-ink); color: var(--beige); display: grid; place-items: center; }
        .mark svg { width: 22px; height: 22px; }
        .brand small { font-size: 12px; font-weight: 600; opacity: .7; letter-spacing: .08em; margin-left: 4px; }
        .pitch h2 { margin: 0 0 14px; font-size: 40px; line-height: 1.12; letter-spacing: -.02em; font-weight: 800; max-width: 14ch; }
        .pitch p { margin: 0; color: var(--side-ink); opacity: .78; max-width: 40ch; }
        .modules { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
        .modules li { background: rgba(255,255,255,.22); border-radius: 999px; padding: 10px 18px; font-size: 14px; font-weight: 600; }
        .form-side { display: flex; align-items: center; justify-content: center; padding: 40px 24px; }
        .card {
            width: 100%; max-width: 400px; background: var(--card); border: 1px solid var(--border);
            border-radius: 28px; padding: 40px 36px; box-shadow: 0 2px 6px rgba(46,43,39,.05), 0 12px 28px rgba(46,43,39,.09);
        }
        .card h1 { margin: 0 0 6px; font-size: 26px; font-weight: 800; letter-spacing: -.01em; }
        .lead { margin: 0 0 28px; color: var(--muted); font-size: 14px; }
        .back { display: block; text-align: center; margin-top: 22px; color: var(--muted); font-size: 14px; text-decoration: none; }
        .back:hover { color: var(--ink); }
        @media (max-width: 900px) {
            body { grid-template-columns: 1fr; }
            .brand-panel { padding: 32px 28px; gap: 28px; }
            .pitch h2 { font-size: 28px; }
            .modules { display: none; }
            .form-side { padding: 32px 20px 48px; }
        }
    </style>
</head>
<body class="auth">
    <section class="brand-panel" aria-label="DECORA ERP">
        <a class="brand" href="{{ route('decora.home') }}">
            <span class="mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 20V10a7 7 0 0 1 14 0v10M9 20V12a3 3 0 0 1 6 0v8M3 20h18"/></svg></span>
            <span>dekorasi<small>ERP</small></span>
        </a>

        <div class="pitch">
            <h2>Kelola setiap acara dari satu tempat.</h2>
            <p>Penawaran, proyek, inventaris, dan keuangan terhubung dalam satu ruang kerja.</p>
        </div>

        <ul class="modules">
            <li>Penawaran dan proyek</li>
            <li>Gudang dan inventaris</li>
            <li>Invoice dan pembayaran</li>
        </ul>
    </section>

    <section class="form-side">
        <main class="card">
            <h1>Masuk</h1>
            <p class="lead">Gunakan akun internal perusahaan untuk melanjutkan.</p>

            @include('decora.auth._form')

            <a class="back" href="{{ route('decora.home') }}">Kembali ke beranda</a>
        </main>
    </section>
</body>
</html>
