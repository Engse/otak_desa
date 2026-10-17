{{-- Layout halaman error (404/403/419/422/429/500/503) bertema aurora. Variabel: $code, $title, $message, $icon --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{{ $code }} — {{ $title }} · {{ config('portal.village') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;800&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <style>
        body { margin: 0; font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .box { position: relative; max-width: 34rem; padding: 2rem; text-align: center; }
        .code { font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 800; font-size: clamp(5rem, 22vw, 9rem); line-height: 1; }
        h1 { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.6rem; margin: .5rem 0; }
        p { color: #bcd3ea; line-height: 1.7; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; margin-top: 1.5rem; }
    </style>
</head>
<body class="aurora">
    <div class="blob" style="width: 24rem; height: 24rem; top: -6rem; left: -4rem; background: rgba(34,211,238,.5)"></div>
    <div class="blob" style="width: 22rem; height: 22rem; bottom: -6rem; right: -4rem; background: rgba(124,92,255,.45); animation-delay: -6s"></div>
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
