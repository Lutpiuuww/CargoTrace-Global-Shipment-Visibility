<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f8fafc"><title>Sign in · CargoTrace</title>
  <link rel="stylesheet" href="{{ asset('css/cargotrace-bundle.css') }}?v={{ filemtime(public_path('css/cargotrace-bundle.css')) }}">
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/cargotrace-mark.svg') }}">
</head>
<body class="login-body mega-login">
  <div class="language-control login-language"><label for="login-language">Language</label><select id="login-language" data-language-select aria-label="Language" translate="no"></select></div>
  <main class="login-wrap">
    <div class="login-brand"><img class="brand-logo" src="{{ asset('images/cargotrace-logo.svg') }}" alt="CargoTrace — Global shipment visibility" width="258" height="64"></div>
    <div class="login-grid">
      <section class="login-intro">
        <p class="eyebrow">CARGOTRACE / GLOBAL LOGISTICS WORKSPACE</p>
        <h1>The world moves.<br><em>Stay connected.</em></h1>
        <p>Every journey connected, across land, sea and air.</p>
        <img class="login-visual" src="{{ asset('images/cargotrace-hero.webp') }}" alt="Cargo transport by truck, ship and aircraft" width="1680" height="945">
      </section>
      <section class="login-panel" aria-labelledby="login-title">
        <p class="eyebrow">WORKSPACE ACCESS</p><h2 id="login-title">Welcome back.</h2>
        <p class="muted">Sign in with your CargoTrace account.</p>
        @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        <form action="/login" method="post" class="stack">
          @csrf
          <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
          <div class="password-field">
            <label for="login-password">Password</label>
            <div class="password-input-wrap">
              <input id="login-password" type="password" name="password" autocomplete="current-password" required>
              <button class="password-toggle" type="button" aria-label="Show password" aria-controls="login-password" aria-pressed="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path data-eye-slash d="m3 3 18 18" hidden/></svg>
              </button>
            </div>
          </div>
          <button class="button primary" type="submit">Sign in</button>
        </form>
      </section>
    </div>
    <p class="login-foot">CargoTrace · Global shipment visibility platform</p>
  </main>
<script src="{{ asset('js/locale-catalog.js') }}?v={{ filemtime(public_path('js/locale-catalog.js')) }}" defer></script>
<script src="{{ asset('js/i18n.js') }}?v={{ filemtime(public_path('js/i18n.js')) }}" defer></script>
<script src="{{ asset('js/experience.js') }}?v={{ filemtime(public_path('js/experience.js')) }}" defer></script>
</body>
</html>

