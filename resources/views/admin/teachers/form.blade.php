@extends('layouts.app')

@section('title', $teacher->exists ? 'Edit Guru' : 'Tambah Guru')

@section('content')
<div class="pagetitle">
  <h1>{{ $teacher->exists ? 'Edit Guru' : 'Tambah Guru' }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.teachers.index') }}">Data Guru</a></li>
      <li class="breadcrumb-item active">{{ $teacher->exists ? 'Edit' : 'Tambah' }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <form method="POST" action="{{ $teacher->exists ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}" class="row g-3">
        @csrf
        @if ($teacher->exists) @method('PUT') @endif

        <div class="col-12">
          <label for="user_id" class="form-label">Akun Pengguna (role guru)</label>
          <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
            <option value="">-- Pilih akun --</option>
            @foreach ($candidateUsers as $id => $name)
              <option value="{{ $id }}" @selected(old('user_id', $teacher->user_id) == $id)>{{ $name }}</option>
            @endforeach
          </select>
          @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label for="nip" class="form-label">NIP</label>
          <input type="text" name="nip" id="nip" class="form-control @error('nip') is-invalid @enderror" value="{{ old('nip', $teacher->nip) }}" required>
          @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label for="name" class="form-label">Nama</label>
          <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $teacher->name) }}" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <label for="jabatan_ids" class="form-label">Jabatan Guru</label>
          <select name="jabatan_ids[]" id="jabatan_ids" class="form-select @error('jabatan_ids') is-invalid @enderror @error('jabatan_ids.*') is-invalid @enderror" multiple size="6">
            @foreach ($jabatanAktif as $jabatan)
              <option value="{{ $jabatan->id }}" @selected(in_array($jabatan->id, old('jabatan_ids', $teacher->jabatanGuru->where('aktif', true)->pluck('id')->all())))>
                {{ $jabatan->nama }}
              </option>
            @endforeach
          </select>
          <div class="form-text">Gunakan Ctrl (Windows) atau Command (Mac) untuk memilih beberapa jabatan.</div>
          @error('jabatan_ids') <div class="invalid-feedback">{{ $message }}</div> @enderror
          @error('jabatan_ids.*') <div class="invalid-feedback">{{ $message }}</div> @enderror
          @if ($jabatanNonaktifTerpilih->isNotEmpty())
            <div class="form-text text-warning">
              Jabatan nonaktif yang sudah ditetapkan tetap terhubung:
              {{ $jabatanNonaktifTerpilih->pluck('nama')->implode(', ') }}.
            </div>
          @endif
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan</button>
          <a href="{{ route('admin.teachers.index') }}" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
