@extends('layouts.app')

@section('title', 'Pengaturan Akun')

@section('content')
<div class="pagetitle">
  <h1>Pengaturan Akun</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ auth()->user()->dashboardRoute() }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('profile.index') }}">Profil Saya</a></li>
      <li class="breadcrumb-item active">Pengaturan Akun</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Perbarui Informasi Akun</h5>
      <form method="POST" action="{{ route('profile.update') }}" class="row g-3">
        @csrf
        @method('PUT')

        <div class="col-12">
          <label for="name" class="form-label">Nama</label>
          <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" maxlength="100" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <label for="username" class="form-label">Username</label>
          <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}" maxlength="50" required>
          @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="{{ route('profile.index') }}" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
