{{-- Self-contained: must render while assets are rebuilding or the app is down. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sedang pemeliharaan · Medquest Legal</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <style>
        * { box-sizing: border-box; margin: 0; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 1.5rem;
            background: #101399;
            color: #fff;
            font-family: ui-sans-serif, system-ui, sans-serif;
            line-height: 1.6;
        }
        main { width: 100%; max-width: 30rem; padding: 2.5rem 2rem; border-radius: 0.75rem; background: #fff; color: #14142b; text-align: center; }
        img { display: block; height: 2.5rem; width: auto; max-width: 100%; margin: 0 auto 2rem; }
        h1 { font-size: 1.75rem; line-height: 1.25; letter-spacing: -0.02em; margin-bottom: 0.75rem; }
        p { color: #565a75; }
        a {
            display: block;
            width: fit-content;
            margin: 1.75rem auto 0;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            background: #101399;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
        }
        a:hover { background: #0d0f7a; }
        a:focus-visible { outline: 3px solid #101399; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/img/logo_medquest.png'))) }}" alt="Medquest">
        <h1>Sedang dalam pemeliharaan</h1>
        <p>Medquest Legal sedang diperbarui dan sementara tidak tersedia. Silakan coba lagi beberapa menit lagi.</p>
        <a href="">Coba lagi</a>
    </main>
</body>
</html>
