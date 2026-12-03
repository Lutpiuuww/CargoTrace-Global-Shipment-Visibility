@php($registering = $registering ?? false)
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f8fafc"><title>{{ $registering ? 'Create account' : 'Sign in' }} · CargoTrace</title>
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
        <svg class="login-route-animation" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">
          <path class="login-route-line" d="M25 385 C115 385 144 300 205 285 S336 233 352 92" fill="none"/>
          <circle class="login-route-terminal" cx="25" cy="385" r="5"/>
          <circle class="login-route-terminal" cx="352" cy="92" r="5"/>
          <circle class="login-route-vehicle" r="7"><animateMotion dur="8s" repeatCount="indefinite" path="M25 385 C115 385 144 300 205 285 S336 233 352 92"/></circle>
        </svg>
      </section>
      <section class="login-panel" aria-labelledby="login-title">
        <p class="eyebrow">WORKSPACE ACCESS</p><h2 id="login-title">{{ $registering ? 'Create your customer account' : 'Welcome back.' }}</h2>
        @unless($registering)<p class="muted">Sign in with your CargoTrace account.</p>@endunless
        @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        <form action="{{ $registering ? route('register') : route('login') }}" method="post" class="stack">
          @csrf
          @if($registering)
          <label>Name <input type="text" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required autofocus></label>
          @endif
          <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required @if(!$registering) autofocus @endif></label>
          <div class="password-field">
            <label for="login-password">Password</label>
            <div class="password-input-wrap">
              <input id="login-password" type="password" name="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" @if($registering) minlength="12" maxlength="128" aria-describedby="password-hint" @endif required>
              <button class="password-toggle" type="button" aria-label="Show password" aria-controls="login-password" aria-pressed="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path data-eye-slash d="m3 3 18 18" hidden/></svg>
              </button>
            </div>
          </div>
          @if($registering)
          <small id="password-hint">Use at least 12 characters.</small>
          <label>Confirm password <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
          @endif
          <button class="button primary" type="submit">{{ $registering ? 'Create account' : 'Sign in' }}</button>
        </form>
        <p><span>{{ $registering ? 'Already have an account?' : 'New to CargoTrace?' }}</span>
          <a href="{{ $registering ? route('login') : route('register') }}">{{ $registering ? 'Sign in' : 'Create account' }}</a></p>
      </section>
    </div>
    <p class="login-foot">CargoTrace · Global shipment visibility platform</p>
  </main>
<script src="{{ asset('js/locale-catalog.js') }}?v={{ filemtime(public_path('js/locale-catalog.js')) }}" defer></script>
<script src="{{ asset('js/i18n.js') }}?v={{ filemtime(public_path('js/i18n.js')) }}" defer></script>
<script src="{{ asset('js/experience.js') }}?v={{ filemtime(public_path('js/experience.js')) }}" defer></script>
@include('partials.page-motion')
</body>
</html>

