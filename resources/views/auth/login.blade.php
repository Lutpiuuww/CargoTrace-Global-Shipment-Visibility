<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f8fafc"><title>Masuk · CargoTrace</title>
  <link rel="stylesheet" href="{{ asset('css/cargotrace.css') }}">
  <link rel="stylesheet" href="{{ asset('css/experience.css') }}?v={{ filemtime(public_path('css/experience.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/mega-design.css') }}?v={{ filemtime(public_path('css/mega-design.css')) }}">
</head>
<body class="login-body mega-login">
  <main class="login-wrap">
    <div class="login-brand"><span class="brand-mark" aria-hidden="true">CT</span><span>CargoTrace</span></div>
    <div class="login-grid">
      <section class="login-intro">
        <p class="eyebrow">CARGOTRACE / RUANG KENDALI LOGISTIK</p>
        <h1>Dunia bergerak.<br><em>Tetap dalam jangkauan.</em></h1>
        <p>Dari darat hingga udara, setiap perjalanan tersambung dalam satu ruang kerja.</p>
        <img class="login-visual" src="{{ asset('images/cargotrace-hero.webp') }}" alt="Pengiriman kargo melalui truk, kapal, dan pesawat" width="1680" height="945">
      </section>
      <section class="login-panel" aria-labelledby="login-title">
        <p class="eyebrow">AKSES RUANG KERJA</p><h2 id="login-title">Selamat datang kembali.</h2>
        <p class="muted">Masuk menggunakan akun CargoTrace Anda.</p>
        @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        <form action="/login" method="post" class="stack">
          @csrf
          <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
          <div class="password-field">
            <label for="login-password">Kata sandi</label>
            <div class="password-input-wrap">
              <input id="login-password" type="password" name="password" autocomplete="current-password" required>
              <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-controls="login-password" aria-pressed="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path data-eye-slash d="m3 3 18 18" hidden/></svg>
              </button>
            </div>
          </div>
          <button class="button primary" type="submit">Masuk</button>
        </form>
      </section>
    </div>
    <p class="login-foot">CargoTrace · Global shipment visibility platform</p>
  </main>
<script src="{{ asset('js/experience.js') }}?v={{ filemtime(public_path('js/experience.js')) }}" defer></script>
</body>
</html>

