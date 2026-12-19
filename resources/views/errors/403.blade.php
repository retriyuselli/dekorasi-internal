<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 | Akses ditolak</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=albert-sans:400,600,700" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f5f5f4;
            color: #1c1917;
            font-family: 'Albert Sans', system-ui, sans-serif;
        }
        main { text-align: center; padding: 24px; max-width: 420px; }
        .code { font-size: 72px; font-weight: 700; line-height: 1; margin: 0 0 8px; letter-spacing: -2px; }
        h1 { font-size: 22px; margin: 0 0 12px; font-weight: 600; }
        p { margin: 0 0 24px; color: #57534e; line-height: 1.5; }
        a {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 8px;
            background: #1c1917;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }
        a:hover { background: #44403c; }
    </style>
</head>
<body>
    <main>
        <p class="code">403</p>
        <h1>Akses ditolak</h1>
        <p>Halaman ini tidak tersedia untuk akun Anda. Jika Anda merasa seharusnya bisa membukanya, hubungi Super Admin.</p>
        <a href="{{ url('/admin') }}">Kembali ke dasbor</a>
    </main>
</body>
</html>
