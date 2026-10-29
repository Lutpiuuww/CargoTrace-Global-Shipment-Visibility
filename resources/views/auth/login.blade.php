<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f8fafc"><title>Masuk · CargoTrace</title>
  <link rel="stylesheet" href="{{ asset('css/cargotrace.css') }}">
</head>
<body class="login-body">
  <main class="login-wrap">
    <div class="login-brand"><span class="brand-mark" aria-hidden="true">CT</span><span>CargoTrace</span></div>
    <div class="login-grid">
      <section class="login-intro">
        <p class="eyebrow">Global shipment visibility</p>
        <h1>Lihat setiap perjalanan. Tangani hambatan lebih awal.</h1>
        <p>Pantau status pengiriman, posisi terakhir, ETA, dan pengecualian dalam satu ruang kerja yang jelas.</p>
        <div class="route-motif" aria-hidden="true"><span>Jakarta</span><i></i><span>Singapore</span><i></i><span>Rotterdam</span></div>
      </section>
      <section class="login-panel" aria-labelledby="login-title">
        <p class="eyebrow">Ruang kerja</p><h2 id="login-title">Masuk ke akun Anda</h2>
        <p class="muted">Gunakan akun demo atau akun yang dibuat administrator.</p>
        @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        <form action="/login" method="post" class="stack">
          @csrf
          <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
          <label>Kata sandi <input type="password" name="password" autocomplete="current-password" required></label>
          <button class="button primary" type="submit">Masuk</button>
        </form>
      </section>
    </div>
    <p class="login-foot">CargoTrace · Global shipment visibility platform</p>
  </main>
</body>
</html>

