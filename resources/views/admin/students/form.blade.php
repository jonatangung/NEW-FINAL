@extends('layouts.app')

@section('title', $student->exists ? 'Edit Siswa' : 'Tambah Siswa')

@section('content')
<div class="pagetitle">
  <h1>{{ $student->exists ? 'Edit Siswa' : 'Tambah Siswa' }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.students.index') }}">Data Siswa</a></li>
      <li class="breadcrumb-item active">{{ $student->exists ? 'Edit' : 'Tambah' }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <form method="POST" action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}" class="row g-3">
        @csrf
        @if ($student->exists) @method('PUT') @endif

        <div class="col-md-4">
          <label for="nis" class="form-label">NIS</label>
          <input type="text" name="nis" id="nis" class="form-control @error('nis') is-invalid @enderror" value="{{ old('nis', $student->nis) }}" required>
          @error('nis') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-8">
          <label for="name" class="form-label">Nama</label>
          <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $student->name) }}" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="class_id" class="form-label">Kelas</label>
          <select name="class_id" id="class_id" class="form-select @error('class_id') is-invalid @enderror" required>
            <option value="">-- Pilih kelas --</option>
            @foreach ($classes as $id => $name)
              <option value="{{ $id }}" @selected(old('class_id', $student->class_id) == $id)>{{ $name }}</option>
            @endforeach
          </select>
          @error('class_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="barcode_value" class="form-label">Nilai Barcode</label>
          <input type="text" name="barcode_value" id="barcode_value" class="form-control @error('barcode_value') is-invalid @enderror" value="{{ old('barcode_value', $student->barcode_value) }}" required>
          @error('barcode_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="status" class="form-label">Status</label>
          <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="aktif" @selected(old('status', $student->status ?? 'aktif') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $student->status) === 'nonaktif')>Nonaktif</option>
          </select>
          @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label for="user_id" class="form-label">Akun Siswa (opsional)</label>
          <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror">
            <option value="">-- Tanpa akun --</option>
            @foreach ($candidateUsers as $id => $name)
              <option value="{{ $id }}" @selected(old('user_id', $student->user_id) == $id)>{{ $name }}</option>
            @endforeach
          </select>
          @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="{{ route('admin.students.index') }}" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
