<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <meta name="robots" content="noindex">
    {{-- Stile provvisorio: la grafica definitiva arriva con il frontend pubblico. --}}
    <style>
        :root { --pietra:#F5F2EC; --inchiostro:#17202B; --rosso:#B8361F; --blu:#1F3A5F; }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--pietra); color:var(--inchiostro); font:16px/1.55 system-ui, sans-serif; }
        main { max-width:40rem; margin:0 auto; padding:2rem 1.25rem 4rem; }
        a { color:var(--blu); }
        h1 { font-size:1.9rem; line-height:1.15; margin:.5rem 0 1rem; }
        .intro { margin-bottom:2rem; }
        .campo { margin-bottom:1.25rem; }
        label { display:block; font-weight:600; margin-bottom:.35rem; }
        input[type=text], input[type=email], input[type=tel], select, textarea {
            width:100%; padding:.7rem .8rem; font:inherit; color:inherit; background:#fff;
            border:1px solid #c9c2b6; border-radius:4px;
        }
        input:focus, select:focus, textarea:focus { outline:2px solid var(--blu); outline-offset:1px; }
        .aiuto { font-size:.875rem; color:#555; margin-top:.25rem; }
        .errore { color:var(--rosso); font-size:.9rem; margin-top:.25rem; }
        .consenso { display:flex; gap:.6rem; align-items:flex-start; font-weight:400; }
        .consenso input { margin-top:.3rem; width:1.1rem; height:1.1rem; }
        .trappola { position:absolute; left:-10000px; width:1px; height:1px; overflow:hidden; }
        button { background:var(--rosso); color:#fff; border:0; border-radius:4px; padding:.8rem 1.5rem; font:inherit; font-weight:600; cursor:pointer; }
        .esito { background:#fff; border-left:4px solid var(--blu); padding:1rem; margin-bottom:2rem; }
        .scheda { background:#fff; padding:1rem 1.25rem; border-radius:4px; margin-bottom:2rem; }
        .scheda p { margin:.25rem 0; }
    </style>
</head>
<body>
<main>
    <p><a href="{{ url('/') }}">{{ config('app.name') }}</a></p>
    <h1>{{ $title }}</h1>

    @if (session('status'))
        <div class="esito" role="status">{{ session('status') }}</div>
    @endif

    {{ $slot }}
</main>
</body>
</html>
