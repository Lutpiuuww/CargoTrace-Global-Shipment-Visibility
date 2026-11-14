<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f8fafc"><meta name="csrf-token" content="{{ csrf_token() }}">
  <title>CargoTrace · Ruang kerja</title>
  <link rel="stylesheet" href="{{ asset('css/cargotrace.css') }}">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="stylesheet" href="{{ asset('css/operations.css') }}?v={{ filemtime(public_path('css/operations.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/experience.css') }}?v={{ filemtime(public_path('css/experience.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/workspace.css') }}?v={{ filemtime(public_path('css/workspace.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/customer-premium.css') }}?v={{ filemtime(public_path('css/customer-premium.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/mega-design.css') }}?v={{ filemtime(public_path('css/mega-design.css')) }}">
</head>
<body>
<div class="shell horizontal-workspace mega-workspace" id="shell" data-user='@json(["id" => auth()->id(), "name" => auth()->user()->name, "role" => auth()->user()->role->value])'>
  <aside class="sidebar" id="sidebar">
    <a href="/app" class="brand"><span class="brand-mark" aria-hidden="true">CT</span><span>CargoTrace<small>Shipment visibility</small></span></a>
    <form id="global-search" class="sidebar-search" role="search">
      <label for="global-search-input">Cari pengiriman</label>
      <div class="sidebar-search-field"><input id="global-search-input" type="search" placeholder="Nomor pengiriman"><button type="submit" aria-label="Cari pengiriman"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg></button></div>
    </form>
    <nav class="nav" aria-label="Navigasi utama">
      <button data-view="dashboard" class="nav-item active">Ringkasan</button>
      <button data-view="shipments" class="nav-item">Pengiriman</button>
      <button data-view="map" class="nav-item">Peta global</button>
      <button data-view="exceptions" class="nav-item operational">Pengecualian</button>
      <button data-view="notifications" class="nav-item">Notifikasi <span id="nav-unread"></span></button>
      <button data-view="carriers" class="nav-item operational">Pengangkut</button>
      <button data-view="locations" class="nav-item operational">Lokasi</button>
      <button data-view="users" class="nav-item administrator">Akun pengguna</button>
      <button data-view="settings" class="nav-item operational">Ambang keterlambatan</button>
      <button data-view="audits" class="nav-item administrator">Riwayat audit</button>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-foot"><span class="avatar" id="avatar"></span><div><strong id="sidebar-name"></strong><small id="sidebar-role"></small></div></div>
      <div class="sidebar-session"><span id="clock"></span><form id="logout-form" action="/logout" method="post">@csrf<button type="submit">Keluar</button></form></div>
    </div>
  </aside>
  <div class="main-wrap">
    <button id="menu-toggle" class="mobile-nav-toggle" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false"><svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 4h14v2H3zm0 5h14v2H3zm0 5h14v2H3z"/></svg><span>Menu</span></button>
    <button id="nav-backdrop" class="nav-backdrop" type="button" aria-label="Tutup menu" hidden></button>
    <main id="content" class="content" tabindex="-1"><div class="loading">Memuat ruang kerja…</div></main>
  </div>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<dialog id="logout-confirmation" class="confirm-dialog" aria-labelledby="logout-title" aria-describedby="logout-description">
  <div class="confirm-dialog-content">
    <h2 id="logout-title">Keluar dari CargoTrace?</h2>
    <p id="logout-description">Sesi Anda akan diakhiri. Anda perlu masuk kembali untuk membuka ruang kerja.</p>
    <div class="confirm-dialog-actions">
      <button class="button subtle" type="button" data-cancel-logout autofocus>Tetap di sini</button>
      <button class="button primary" type="button" data-confirm-logout>Keluar</button>
    </div>
  </div>
</dialog>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous" defer></script>
<script src="{{ asset('js/cargotrace.js') }}?v={{ filemtime(public_path('js/cargotrace.js')) }}" defer></script>
<script src="{{ asset('js/operations.js') }}?v={{ filemtime(public_path('js/operations.js')) }}" defer></script>
<script src="{{ asset('js/experience.js') }}?v={{ filemtime(public_path('js/experience.js')) }}" defer></script>
<script>
  (() => {
    const logoutForm = document.getElementById('logout-form');
    const dialog = document.getElementById('logout-confirmation');
    if (!logoutForm || !dialog) return;

    logoutForm.addEventListener('submit', event => {
      event.preventDefault();
      dialog.showModal();
    });
    dialog.querySelector('[data-cancel-logout]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-confirm-logout]').addEventListener('click', () => {
      dialog.close();
      logoutForm.submit();
    });
  })();
</script>
</body>
</html>

