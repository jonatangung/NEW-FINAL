@extends('layouts.guest')

@section('title', '403 - Akses Ditolak')

@section('content')
<section class="section error-404 min-vh-100 d-flex flex-column align-items-center justify-content-center">
  <h1>403</h1>
  <h2>Akses Ditolak.</h2>
  <p class="text-center">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
  <a class="btn btn-primary" href="{{ auth()->check() ? auth()->user()->dashboardRoute() : route('login') }}">Kembali</a>
</section>
@endsection
