@extends('layouts.app')

@section('title', $jabatanGuru->exists ? 'Ubah Jabatan Guru' : 'Tambah Jabatan Guru')

@section('content')
<div class="pagetitle">
  <h1>{{ $jabatanGuru->exists ? 'Ubah Jabatan Guru' : 'Tambah Jabatan Guru' }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.teachers.index') }}">Data Guru</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.jabatan-guru.index') }}">Kelola Jabatan</a></li>
      <li class="breadcrumb-item active">{{ $jabatanGuru->exists ? 'Ubah' : 'Tambah' }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <form method="POST"
        action="{{ $jabatanGuru->exists ? route('admin.jabatan-guru.update', $jabatanGuru) : route('admin.jabatan-guru.store') }}"
        class="row g-3">
        @csrf
        @if ($jabatanGuru->exists) @method('PUT') @endif

        <div class="col-md-6">
          <label for="nama" class="form-label">Nama Jabatan</label>
          <input type="text" name="nama" id="nama" maxlength="100" required
            class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $jabatanGuru->nama) }}">
          @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label for="kode" class="form-label">Kode Unik</label>
          <input type="text" name="kode" id="kode" maxlength="50" required
            class="form-control @error('kode') is-invalid @enderror" value="{{ old('kode', $jabatanGuru->kode) }}">
          @error('kode') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label for="level_akses" class="form-label">Level Akses</label>
          <select name="level_akses" id="level_akses" class="form-select @error('level_akses') is-invalid @enderror" required>
            <option value="">-- Pilih level akses --</option>
            @foreach ($levels as $value => $label)
              <option value="{{ $value }}" @selected(old('level_akses', $jabatanGuru->level_akses) === $value)>{{ $label }}</option>
            @endforeach
          </select>
          @error('level_akses') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="{{ route('admin.jabatan-guru.index') }}" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
