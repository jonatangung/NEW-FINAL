@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="pagetitle">
  <h1>Profil Saya</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ auth()->user()->dashboardRoute() }}">Home</a></li>
      <li class="breadcrumb-item active">Profil Saya</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Informasi Akun</h5>
      <dl class="row mb-3">
        <dt class="col-sm-3">Nama</dt>
        <dd class="col-sm-9">{{ $user->name }}</dd>

        <dt class="col-sm-3">Username</dt>
        <dd class="col-sm-9">{{ $user->username }}</dd>

        <dt class="col-sm-3">Peran</dt>
        <dd class="col-sm-9">{{ $user->roleLabel() }}</dd>
      </dl>
      <a href="{{ route('profile.edit') }}" class="btn btn-primary">Ubah Profil</a>
    </div>
  </div>
</section>
@endsection
