<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice — {{ $project->name }}</title>
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; font-family: Arial, Helvetica, sans-serif; color: #111; background: #f3f3f3; }
        body { display: flex; flex-direction: column; }
        .bar { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; padding: 14px 20px; background: #fff; border-bottom: 1px solid #ddd; }
        .bar__kicker { margin: 0 0 2px; font-size: 11px; letter-spacing: 1px; text-transform: uppercase; color: #666; }
        .bar__title { margin: 0; font-size: 18px; }
        .bar__actions { display: flex; gap: 8px; }
        .btn { display: inline-flex; align-items: center; padding: 8px 14px; border-radius: 6px; border: 1px solid #111; text-decoration: none; font-size: 13px; color: #111; background: #fff; }
        .btn--primary { background: #111; color: #fff; }
        .viewer { flex: 1; min-height: 0; padding: 16px; }
        .viewer iframe { width: 100%; height: 100%; border: 1px solid #ccc; background: #fff; }
    </style>
</head>
<body>
    <div class="bar">
        <div>
            <p class="bar__kicker">Invoice PDF</p>
            <h1 class="bar__title">{{ $project->name }} · {{ $invoice->number }}</h1>
        </div>
        <div class="bar__actions">
            <a class="btn btn--primary" href="{{ route('decora.print.project.invoice.file', $project) }}">Download PDF</a>
            <a class="btn" href="{{ \App\Filament\Resources\Projects\ProjectResource::getUrl('laba-rugi', ['record' => $project]) }}">Kembali</a>
        </div>
    </div>

    <div class="viewer">
        <iframe title="Pratinjau invoice PDF" src="{{ route('decora.print.project.invoice.stream', $project) }}"></iframe>
    </div>
</body>
</html>
