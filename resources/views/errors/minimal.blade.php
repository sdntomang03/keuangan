<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | SI-KEUANGAN</title>
    <style>
        :root {
            --ink:#172033; --muted:#64748b; --accent:#4f46e5; --accent-soft:#eef2ff;
            --border:#e2e8f0; --surface:#fff; --background:#f5f7fb;
        }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif; color:var(--ink); background:var(--background); }
        .page { min-height:100vh; display:grid; grid-template-rows:72px 1fr 54px; position:relative; overflow:hidden; }
        .page::before { content:""; position:absolute; width:520px; height:520px; border-radius:999px; background:rgba(79,70,229,.07); filter:blur(2px); right:-280px; top:-300px; pointer-events:none; }
        .page::after { content:""; position:absolute; width:360px; height:360px; border-radius:999px; background:rgba(14,165,233,.055); left:-220px; bottom:-240px; pointer-events:none; }
        header { z-index:2; display:flex; align-items:center; padding:0 clamp(20px,6vw,72px); background:rgba(255,255,255,.92); border-bottom:1px solid var(--border); backdrop-filter:blur(12px); }
        .brand { display:flex; align-items:center; gap:11px; font-size:15px; font-weight:850; letter-spacing:.035em; }
        .brand-mark { width:38px; height:38px; display:grid; place-items:center; border-radius:11px; color:#fff; background:linear-gradient(135deg,#3730a3,#6366f1); box-shadow:0 8px 18px rgba(79,70,229,.22); font-size:13px; }
        main { z-index:1; display:grid; place-items:center; padding:44px 20px; }
        .card { width:min(760px,100%); padding:52px clamp(24px,7vw,72px); text-align:center; background:rgba(255,255,255,.96); border:1px solid rgba(226,232,240,.92); border-radius:24px; box-shadow:0 24px 70px rgba(15,23,42,.10),0 2px 8px rgba(15,23,42,.04); }
        .icon { width:72px; height:72px; margin:0 auto 20px; display:grid; place-items:center; border-radius:20px; color:var(--accent); background:var(--accent-soft); border:1px solid #dfe4ff; }
        .icon svg { width:34px; height:34px; }
        .code { display:inline-flex; align-items:center; height:28px; padding:0 11px; border-radius:999px; color:#4338ca; background:#eef2ff; font-size:12px; font-weight:800; letter-spacing:.16em; }
        h1 { margin:16px 0 12px; font-size:clamp(34px,6vw,52px); line-height:1.08; letter-spacing:-.04em; }
        .description { max-width:560px; margin:0 auto; color:var(--muted); font-size:16px; line-height:1.72; }
        .actions { display:flex; justify-content:center; gap:12px; margin-top:30px; }
        .button { min-width:132px; height:46px; display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:0 18px; border-radius:11px; border:1px solid #cbd5e1; background:#fff; color:var(--ink); text-decoration:none; font-size:14px; font-weight:750; box-shadow:0 1px 2px rgba(15,23,42,.04); }
        .button.primary { border-color:var(--accent); background:var(--accent); color:#fff; box-shadow:0 10px 22px rgba(79,70,229,.22); }
        footer { z-index:1; display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:12px; }
        @media (max-width:640px) {
            .page { grid-template-rows:64px 1fr 48px; }
            .card { padding:38px 22px; border-radius:18px; }
            .actions { flex-direction:column; }
            .button { width:100%; }
        }
        @media (prefers-reduced-motion:no-preference) {
            .card { animation:error-enter .45s ease-out both; }
            @keyframes error-enter { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
        }
    </style>
</head>
<body>
    <div class="page">
        <header>
            <div class="brand"><span class="brand-mark">SK</span><span>SI-KEUANGAN</span></div>
        </header>
        <main>
            <section class="card" role="alert" aria-labelledby="error-title">
                <div class="icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 3 3.8 6v5.2c0 5.1 3.5 8.6 8.2 9.8 4.7-1.2 8.2-4.7 8.2-9.8V6L12 3Z"/>
                        <path d="M12 8v4.5M12 16h.01"/>
                    </svg>
                </div>
                <div class="code">ERROR · @yield('code')</div>
                <h1 id="error-title">@yield('message')</h1>
                <p class="description">@yield('description')</p>
                <div class="actions">
                    <a class="button" href="javascript:history.back()">Kembali</a>
                    <a class="button primary" href="{{ url('/') }}">Ke Beranda</a>
                </div>
            </section>
        </main>
        <footer>&copy; {{ date('Y') }} SI-KEUANGAN</footer>
    </div>
</body>
</html>
