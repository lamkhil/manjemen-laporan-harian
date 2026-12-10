<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <link rel="icon" href="/favicon.ico" />
    <link rel="manifest" href="/manifest.webmanifest" />
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png" />
    <meta name="theme-color" content="#d21227" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-title" content="LaporCak" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>LaporCak — Laporan dan Portal Catatan Aktivitas Kinerja</title>
    <meta name="description" content="LaporCak — Laporan dan Portal Catatan Aktivitas Kinerja DPMPTSP Kota Surabaya" />
    <style>
      /* Splash awal berbranding: tampil INSTAN selama bundle JS diunduh/di-parse,
         lalu di-fade-out oleh main.jsx saat aplikasi siap. */
      /* Latar merah→oranye, logo di tengah, loading di bawah. */
      #boot { position: fixed; inset: 0; z-index: 9999; display: flex; flex-direction: column;
        align-items: center; justify-content: center; overflow: hidden; opacity: 1;
        transition: opacity .5s ease, transform .5s ease;
        background: linear-gradient(140deg, #d21227 0%, #e5401d 52%, #f0722a 100%);
        font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
      #boot::before { content: ''; position: absolute; inset: 0; opacity: .5;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='30' height='30'%3E%3Cg fill='none' stroke='%23ffd98a' stroke-opacity='0.16'%3E%3Ccircle cx='15' cy='15' r='10'/%3E%3Ccircle cx='0' cy='0' r='10'/%3E%3Ccircle cx='30' cy='0' r='10'/%3E%3Ccircle cx='0' cy='30' r='10'/%3E%3Ccircle cx='30' cy='30' r='10'/%3E%3C/g%3E%3C/svg%3E"); }
      #boot.boot-hide { opacity: 0; transform: scale(1.06); pointer-events: none; }
      #boot .boot-deco { position: absolute; border-radius: 50%; filter: blur(60px); }
      #boot .d1 { top: -90px; right: -90px; width: 320px; height: 320px; background: rgba(255,205,120,.28); }
      #boot .d2 { bottom: -110px; left: -80px; width: 320px; height: 320px; background: rgba(255,120,60,.30); }
      /* ── Tengah: logo ── */
      #boot .boot-in { position: relative; text-align: center; padding: 0 24px; }
      #boot .boot-logo { margin: 0 auto; display: grid; place-items: center;
        animation: boot-pop .6s cubic-bezier(.22,1,.36,1) both; }
      #boot .boot-logo img { width: 148px; height: 148px; object-fit: contain;
        filter: drop-shadow(0 16px 34px rgba(90,10,10,.4)); animation: boot-float 3s ease-in-out infinite; }
      #boot .boot-title { margin-top: 24px; color: #fff; font-size: 30px; font-weight: 800; letter-spacing: -.02em; }
      #boot .boot-sub { margin-top: 6px; color: rgba(255,238,215,.92); font-size: 13px; }
      /* ── Bawah: loading ── */
      #boot .boot-bottom { position: absolute; left: 0; right: 0; bottom: 58px;
        display: flex; flex-direction: column; align-items: center; gap: 12px; }
      #boot .boot-bar { width: 192px; height: 6px; border-radius: 999px; background: rgba(255,255,255,.22); overflow: hidden; }
      #boot .boot-bar > span { display: block; height: 100%; border-radius: 999px;
        background: linear-gradient(90deg,#fff,#ffe0b3,#ffd98a); animation: boot-bar 1.6s ease-in-out infinite; }
      #boot .boot-memuat { color: rgba(255,238,215,.85); font-size: 11px; letter-spacing: .22em; text-transform: uppercase; }
      #boot .boot-copy { position: absolute; bottom: 24px; color: rgba(255,238,215,.6); font-size: 12px; }
      @keyframes boot-pop { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.06); } 100% { opacity: 1; transform: scale(1); } }
      @keyframes boot-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-7px); } }
      @keyframes boot-bar { 0% { width: 0; } 70% { width: 85%; } 100% { width: 100%; } }
    </style>
    @viteReactRefresh
    @vite('resources/js/main.jsx')
  </head>
  <body class="bg-[#f4efe4]">
    <div id="root"></div>
    <div id="boot">
      <div class="boot-deco d1"></div>
      <div class="boot-deco d2"></div>
      <div class="boot-in">
        <div class="boot-logo"><img src="/logo.png" alt="LaporCak" /></div>
        <div class="boot-title">LaporCak</div>
        <div class="boot-sub">Laporan dan Portal Catatan Aktivitas Kinerja</div>
      </div>
      <div class="boot-bottom">
        <div class="boot-bar"><span></span></div>
        <div class="boot-memuat">Memuat…</div>
      </div>
      <div class="boot-copy">© {{ date('Y') }} DPMPTSP Kota Surabaya</div>
    </div>
  </body>
</html>
