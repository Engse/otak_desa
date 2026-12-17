{{-- Layout halaman error (404/403/419/422/429/500/503) bertema aurora. Variabel: $code, $title, $message, $icon --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{{ $code }} — {{ $title }} · {{ config('portal.village') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <style>
        body { margin: 0; font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .box { position: relative; max-width: 34rem; padding: 2rem; text-align: center; }
        .code { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; font-weight: 700; font-variant-numeric: tabular-nums; font-size: clamp(4.5rem, 20vw, 8rem); line-height: 1; }
        h1 { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; font-size: 1.5rem; font-weight: 700; margin: .5rem 0; }
        p { color: #bcd3ea; line-height: 1.7; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; margin-top: 1.5rem; }
    </style>
</head>
<body class="aurora">
    <main class="box">
        <p class="code gradient-text">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        @isset($detail)<p style="font-size:.85rem;opacity:.8">{{ $detail }}</p>@endisset
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-glow">Kembali ke Beranda</a>
            <a href="javascript:history.back()" class="btn btn-ghost">Halaman sebelumnya</a>
        </div>
    </main>
</body>
</html>
