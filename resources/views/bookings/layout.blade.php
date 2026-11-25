<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', 'Orders & payments') · CargoTrace</title>
    <link rel="icon" href="{{ asset('images/cargotrace-mark.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/cargotrace-bundle.css') }}?v={{ filemtime(public_path('css/cargotrace-bundle.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}?v={{ filemtime(public_path('css/bookings.css')) }}">
</head>
<body class="booking-workspace">
<a class="skip-link" href="#booking-content">Skip to content</a>
<header class="booking-header">
    <a href="{{ route('app') }}"><img src="{{ asset('images/cargotrace-logo.svg') }}" alt="CargoTrace" width="230" height="58"></a>
    <div class="booking-account"><span>{{ auth()->user()->name }}</span><label>Language <select data-language-select translate="no"></select></label></div>
</header>
<nav class="booking-nav" aria-label="Booking navigation">
    <a href="{{ route('app') }}">Tracking workspace</a>
    <a href="{{ route('orders.index') }}" @if(request()->routeIs('orders.index', 'orders.show')) aria-current="page" @endif>Orders &amp; payments</a>
    @if(auth()->user()->role === \App\Enums\UserRole::CUSTOMER)
        <a href="{{ route('orders.create') }}" @if(request()->routeIs('orders.create', 'orders.quote')) aria-current="page" @endif>Book a shipment</a>
    @else
        <a href="{{ route('orders.tariffs') }}" @if(request()->routeIs('orders.tariffs')) aria-current="page" @endif>Booking tariffs</a>
    @endif
</nav>
<main id="booking-content" class="booking-main">
    @if(session('notice')) <div class="booking-notice" role="status">{{ session('notice') }}</div> @endif
    @if($errors->any())
        <div class="booking-errors" role="alert"><strong>Please check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<div id="shell" data-user='@json(["id" => auth()->id()])' hidden></div>
<script src="{{ asset('js/locale-catalog.js') }}" defer></script>
<script src="{{ asset('js/booking-locale.js') }}" defer></script>
<script src="{{ asset('js/i18n.js') }}" defer></script>
<script src="{{ asset('js/bookings.js') }}" defer></script>
@include('partials.page-motion')
</body>
</html>
