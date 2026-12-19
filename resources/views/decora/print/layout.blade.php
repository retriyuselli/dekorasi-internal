<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('doc-title')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=albert-sans:400,600,700" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Albert Sans', Arial, Helvetica, sans-serif; color: #111; font-size: 13px; margin: 0; padding: 32px; background: #fff; }
        .toolbar { margin-bottom: 16px; }
        .toolbar button { padding: 8px 14px; border: 1px solid #999; border-radius: 6px; background: #f5f5f5; cursor: pointer; }
        header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 18px; }
        header h1 { font-size: 18px; margin: 0 0 4px; }
        header p { margin: 0; color: #444; line-height: 1.5; }
        .doc-title { text-align: right; }
        .doc-title h2 { font-size: 20px; margin: 0 0 6px; letter-spacing: 1px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        .meta dl { display: grid; grid-template-columns: 120px 1fr; gap: 4px 10px; margin: 0; }
        .meta dt { color: #555; }
        .meta dd { margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border-bottom: 1px solid #ccc; padding: 7px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f3f3; border-bottom: 1px solid #111; }
        .num { text-align: right; white-space: nowrap; }
        .vendor-group { margin-top: 8px; font-size: 12px; color: #444; }
        .vendor-group + .vendor-group { margin-top: 14px; }
        ol.components { margin: 2px 0 0; padding-left: 18px; }
        .totals { width: 320px; margin-left: auto; }
        .totals td { border: none; padding: 4px 6px; }
        .totals .grand td { border-top: 1px solid #111; font-weight: bold; font-size: 14px; }
        .terms { margin-top: 18px; white-space: pre-line; }
        .signature { margin-top: 48px; width: 260px; }
        .signature .line { margin-top: 64px; border-top: 1px solid #111; padding-top: 4px; }
        @media print {
            .toolbar { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak / simpan sebagai PDF</button>
    </div>
    @yield('content')
</body>
</html>
