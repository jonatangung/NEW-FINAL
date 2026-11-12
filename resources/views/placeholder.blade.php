@extends('layouts.app')

@section('title', $judul)

@section('content')
<div class="pagetitle">
  <h1>{{ $judul }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ auth()->user()->dashboardRoute() }}">Home</a></li>
      <li class="breadcrumb-item active">{{ $judul }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="bi bi-tools display-3 text-muted"></i>
      <h5 class="card-title mt-3">Halaman ini belum tersedia</h5>
      <p class="text-muted mb-0">
        Fitur <strong>{{ $judul }}</strong> akan dikerjakan pada <strong>{{ $fase }}</strong>.
      </p>
      <a href="{{ auth()->user()->dashboardRoute() }}" class="btn btn-primary btn-sm mt-3">
        <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
      </a>
    </div>
  </div>
</section>
@endsection
