<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <link rel="icon" href="/favicon.ico" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>LaporCak — Laporan dan Portal Catatan Aktivitas Kinerja</title>
    <meta name="description" content="LaporCak — Laporan dan Portal Catatan Aktivitas Kinerja DPMPTSP Kota Surabaya" />
    <style>
      /* Splash awal berbranding: tampil INSTAN selama bundle JS diunduh/di-parse,
         lalu di-fade-out oleh main.jsx saat aplikasi siap. */
      /* Splash "Panji Merdeka": panji upacara marun + emas Garuda + motif kawung. */
      #boot { position: fixed; inset: 0; z-index: 9999; display: flex; flex-direction: column;
        align-items: center; justify-content: center; overflow: hidden; opacity: 1;
        transition: opacity .5s ease, transform .5s ease;
        background: linear-gradient(135deg, #7a0f1a 0%, #6e1023 52%, #490a17 100%);
        font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
      #boot::before { content: ''; position: absolute; inset: 0; opacity: .5;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='30' height='30'%3E%3Cg fill='none' stroke='%23e0a526' stroke-opacity='0.16'%3E%3Ccircle cx='15' cy='15' r='10'/%3E%3Ccircle cx='0' cy='0' r='10'/%3E%3Ccircle cx='30' cy='0' r='10'/%3E%3Ccircle cx='0' cy='30' r='10'/%3E%3Ccircle cx='30' cy='30' r='10'/%3E%3C/g%3E%3C/svg%3E"); }
      #boot.boot-hide { opacity: 0; transform: scale(1.06); pointer-events: none; }
      #boot .boot-deco { position: absolute; border-radius: 50%; filter: blur(60px); }
      #boot .d1 { top: -90px; right: -90px; width: 320px; height: 320px; background: rgba(224,165,38,.20); }
      #boot .d2 { bottom: -110px; left: -80px; width: 320px; height: 320px; background: rgba(206,17,38,.30); }
      #boot .boot-in { position: relative; text-align: center; padding: 0 24px; }
      #boot .boot-logo { width: 96px; height: 96px; margin: 0 auto; border-radius: 24px; background: #fff;
        box-shadow: 0 0 0 3px rgba(224,165,38,.55), 0 20px 40px rgba(0,0,0,.4); display: grid; place-items: center; animation: boot-pop .6s cubic-bezier(.22,1,.36,1) both; }
      #boot .boot-logo img { width: 60px; height: 60px; object-fit: contain; animation: boot-float 3s ease-in-out infinite; }
      #boot .boot-title { margin-top: 26px; color: #fff; font-size: 30px; font-weight: 800; letter-spacing: -.02em; }
      #boot .boot-sub { margin-top: 6px; color: rgba(245,225,190,.9); font-size: 13px; }
      #boot .boot-bar { margin: 34px auto 0; width: 192px; height: 6px; border-radius: 999px; background: rgba(255,255,255,.15); overflow: hidden; }
      #boot .boot-bar > span { display: block; height: 100%; border-radius: 999px;
        background: linear-gradient(90deg,#ce1126,#df5a1c,#e0a526); animation: boot-bar 1.6s ease-in-out infinite; }
      #boot .boot-memuat { margin-top: 12px; color: rgba(245,225,190,.6); font-size: 11px; letter-spacing: .22em; text-transform: uppercase; }
      #boot .boot-copy { position: absolute; bottom: 24px; color: rgba(245,225,190,.55); font-size: 12px; }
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
        <div class="boot-bar"><span></span></div>
        <div class="boot-memuat">Memuat…</div>
      </div>
      <div class="boot-copy">© {{ date('Y') }} DPMPTSP Kota Surabaya</div>
    </div>
  </body>
</html>
