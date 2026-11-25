@foreach(['vendor/gsap.min', 'vendor/ScrollTrigger.min', 'vendor/motion', 'vendor/lenis.min', 'page-motion'] as $motionScript)
<script defer src="{{ asset('js/'.$motionScript.'.js') }}?v={{ filemtime(public_path('js/'.$motionScript.'.js')) }}"></script>
@endforeach
