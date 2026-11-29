<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f8fafc"><meta name="csrf-token" content="{{ csrf_token() }}">
  <title>CargoTrace · Workspace</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="stylesheet" href="{{ asset('css/maplibre-gl.css') }}?v={{ filemtime(public_path('css/maplibre-gl.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/cargotrace-bundle.css') }}?v={{ filemtime(public_path('css/cargotrace-bundle.css')) }}">
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/cargotrace-mark.svg') }}">
</head>
<body>
<a class="skip-link" href="#content">Skip to content</a>
<div class="shell horizontal-workspace mega-workspace" id="shell" data-user='@json(["id" => auth()->id(), "name" => auth()->user()->name, "role" => auth()->user()->role->value])'>
  <aside class="sidebar" id="sidebar">
    <a href="/app" class="brand"><img class="brand-logo" src="{{ asset('images/cargotrace-logo.svg') }}" alt="CargoTrace — Global shipment visibility" width="258" height="64"></a>
    <form id="global-search" class="sidebar-search" role="search">
      <label for="global-search-input">Search shipments</label>
      <div class="sidebar-search-field"><input id="global-search-input" type="search" placeholder="Shipment number"><button type="submit" aria-label="Search shipments"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg></button></div>
    </form>
    <nav class="nav" aria-label="Main navigation">
      <button data-view="dashboard" class="nav-item active">Overview</button>
      <button data-view="shipments" class="nav-item">Shipments</button>
      <button data-view="map" class="nav-item">Global map</button>
      <button data-view="exceptions" class="nav-item operational">Exceptions</button>
      <button data-view="notifications" class="nav-item">Notifications <span id="nav-unread"></span></button>
      <a href="{{ route('orders.index') }}" class="nav-item">Orders &amp; payments</a>
      <button data-view="carriers" class="nav-item operational">Carriers</button>
      <button data-view="locations" class="nav-item operational">Locations</button>
      <button data-view="users" class="nav-item administrator">Users</button>
      <button data-view="settings" class="nav-item operational">Delay rules</button>
      <button data-view="audits" class="nav-item administrator">Audit history</button>
    </nav>
    <div class="sidebar-bottom">
      <div class="language-control"><label for="workspace-language">Language</label><select id="workspace-language" data-language-select aria-label="Language" translate="no"></select></div>
      <div class="sidebar-foot"><span class="avatar" id="avatar" aria-hidden="true"><svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="3.25"/><path d="M5 20v-1.5a7 7 0 0 1 14 0V20" stroke-linecap="round"/></svg></span><div><strong id="sidebar-name"></strong><small id="sidebar-role"></small></div></div>
      <div class="sidebar-session"><span id="clock"></span><form id="logout-form" action="/logout" method="post">@csrf<button type="submit">Sign out</button></form></div>
    </div>
  </aside>
  <div class="main-wrap">
    <button id="menu-toggle" class="mobile-nav-toggle" type="button" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 4h14v2H3zm0 5h14v2H3zm0 5h14v2H3z"/></svg><span>Menu</span></button>
    <button id="nav-backdrop" class="nav-backdrop" type="button" aria-label="Close menu" hidden></button>
    <main id="content" class="content" tabindex="-1"><div class="loading">Loading workspace…</div></main>
  </div>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<dialog id="logout-confirmation" class="confirm-dialog" aria-labelledby="logout-title" aria-describedby="logout-description">
  <div class="confirm-dialog-content">
    <h2 id="logout-title">Sign out of CargoTrace?</h2>
    <p id="logout-description">Your session will end. Sign in again to return to your workspace.</p>
    <div class="confirm-dialog-actions">
      <button class="button subtle" type="button" data-cancel-logout autofocus>Stay signed in</button>
      <button class="button primary" type="button" data-confirm-logout>Sign out</button>
    </div>
  </div>
</dialog>
<script src="{{ asset('js/map-base.js') }}?v={{ filemtime(public_path('js/map-base.js')) }}" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous" defer></script>
<script src="{{ asset('js/locale-catalog.js') }}?v={{ filemtime(public_path('js/locale-catalog.js')) }}" defer></script>
<script src="{{ asset('js/booking-locale.js') }}?v={{ filemtime(public_path('js/booking-locale.js')) }}" defer></script>
<script src="{{ asset('js/i18n.js') }}?v={{ filemtime(public_path('js/i18n.js')) }}" defer></script>
<script src="{{ asset('js/cargotrace.js') }}?v={{ filemtime(public_path('js/cargotrace.js')) }}" defer></script>
<script src="{{ asset('js/cargo-motion.js') }}?v={{ filemtime(public_path('js/cargo-motion.js')) }}" defer></script>
<script src="{{ asset('js/operations.js') }}?v={{ filemtime(public_path('js/operations.js')) }}" defer></script>
<script src="{{ asset('js/global-ux.js') }}?v={{ filemtime(public_path('js/global-ux.js')) }}" defer></script>
<script src="{{ asset('js/premium-experience.js') }}?v={{ filemtime(public_path('js/premium-experience.js')) }}" defer></script>
<script src="{{ asset('js/global-map-3d.js') }}?v={{ filemtime(public_path('js/global-map-3d.js')) }}" defer></script>
<script src="{{ asset('js/cargo-assistant.js') }}?v={{ filemtime(public_path('js/cargo-assistant.js')) }}" defer></script>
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
@include('partials.page-motion')
</body>
</html>

