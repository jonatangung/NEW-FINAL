@extends('layouts.app')

@section('title', $holiday->exists ? 'Edit Hari Libur' : 'Tambah Hari Libur')

@section('content')
<div class="pagetitle">
  <h1>{{ $holiday->exists ? 'Edit Hari Libur' : 'Tambah Hari Libur' }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.holidays.index') }}">Hari Libur</a></li>
      <li class="breadcrumb-item active">{{ $holiday->exists ? 'Edit' : 'Tambah' }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <form method="POST" action="{{ $holiday->exists ? route('admin.holidays.update', $holiday) : route('admin.holidays.store') }}" class="row g-3">
        @csrf
        @if ($holiday->exists) @method('PUT') @endif

        <div class="col-md-4">
          <label for="date" class="form-label">Tanggal</label>
          <input type="date" name="date" id="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date', $holiday->exists ? $holiday->date->format('Y-m-d') : '') }}" required>
          @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-8">
          <label for="description" class="form-label">Keterangan</label>
          <input type="text" name="description" id="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $holiday->description) }}" required>
          @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="{{ route('admin.holidays.index') }}" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
