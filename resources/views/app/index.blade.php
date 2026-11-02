<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f8fafc"><meta name="csrf-token" content="{{ csrf_token() }}">
  <title>CargoTrace · Ruang kerja</title>
  <link rel="stylesheet" href="{{ asset('css/cargotrace.css') }}">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="stylesheet" href="{{ asset('css/operations.css') }}?v={{ filemtime(public_path('css/operations.css')) }}">
</head>
<body>
<div class="shell" id="shell" data-user='@json(["id" => auth()->id(), "name" => auth()->user()->name, "role" => auth()->user()->role->value])'>
  <aside class="sidebar" id="sidebar">
    <a href="/app" class="brand"><span class="brand-mark" aria-hidden="true">CT</span><span>CargoTrace<small>Shipment visibility</small></span></a>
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
    <div class="sidebar-foot"><span class="avatar" id="avatar"></span><div><strong id="sidebar-name"></strong><small id="sidebar-role"></small></div></div>
  </aside>
  <div class="main-wrap">
    <header class="topbar"><button id="menu-toggle" class="icon-button mobile-only" aria-label="Buka menu" aria-expanded="false"><svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 15a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/></svg></button><div class="operations-title"><strong id="breadcrumb">Global Operations</strong><small>Visibilitas pengiriman dan fasilitas dunia</small></div><form id="global-search" role="search"><label class="sr-only" for="global-search-input">Cari pengiriman</label><input id="global-search-input" placeholder="Cari nomor pengiriman..."></form><div class="topbar-actions"><span id="clock"></span><form action="/logout" method="post">@csrf<button class="button subtle" type="submit">Keluar</button></form></div></header>
    <main id="content" class="content" tabindex="-1"><div class="loading">Memuat ruang kerja…</div></main>
  </div>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous" defer></script>
<script src="{{ asset('js/cargotrace.js') }}?v={{ filemtime(public_path('js/cargotrace.js')) }}" defer></script>
<script src="{{ asset('js/operations.js') }}?v={{ filemtime(public_path('js/operations.js')) }}" defer></script>
</body>
</html>

