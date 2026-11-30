<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Verifikasi Kehadiran') - {{ config('app.name') }}</title>
  <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <!-- Custom Theme CSS -->
  <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">
  @stack('styles')
</head>
<body class="bg-light">
  <header class="bg-white border-bottom">
    <div class="container py-3 fw-semibold">{{ config('app.name') }}</div>
  </header>
  <main id="main" class="container py-4">
    @yield('content')
  </main>
  <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  @stack('scripts')
</body>
</html>
