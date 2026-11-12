@extends('layouts.app')

@section('title', $kelas->exists ? 'Edit Kelas' : 'Tambah Kelas')

@section('content')
<div class="pagetitle">
  <h1>{{ $kelas->exists ? 'Edit Kelas' : 'Tambah Kelas' }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.classes.index') }}">Data Kelas</a></li>
      <li class="breadcrumb-item active">{{ $kelas->exists ? 'Edit' : 'Tambah' }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <form method="POST" action="{{ $kelas->exists ? route('admin.classes.update', $kelas) : route('admin.classes.store') }}" class="row g-3">
        @csrf
        @if ($kelas->exists) @method('PUT') @endif

        <div class="col-md-4">
          <label for="name" class="form-label">Nama Kelas</label>
          <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $kelas->name) }}" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="grade" class="form-label">Tingkat</label>
          <input type="text" name="grade" id="grade" class="form-control @error('grade') is-invalid @enderror" value="{{ old('grade', $kelas->grade) }}" required>
          @error('grade') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="academic_year" class="form-label">Tahun Ajaran</label>
          <input type="text" name="academic_year" id="academic_year" class="form-control @error('academic_year') is-invalid @enderror" value="{{ old('academic_year', $kelas->academic_year) }}" placeholder="2026/2027" required>
          @error('academic_year') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <label for="homeroom_teacher_id" class="form-label">Wali Kelas</label>
          <select name="homeroom_teacher_id" id="homeroom_teacher_id" class="form-select @error('homeroom_teacher_id') is-invalid @enderror">
            <option value="">-- Belum ditentukan --</option>
            @foreach ($teachers as $id => $name)
              <option value="{{ $id }}" @selected(old('homeroom_teacher_id', $kelas->homeroom_teacher_id) == $id)>{{ $name }}</option>
            @endforeach
          </select>
          @error('homeroom_teacher_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="{{ route('admin.classes.index') }}" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
