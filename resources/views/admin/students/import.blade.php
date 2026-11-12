@extends('layouts.app')

@section('title', 'Import Siswa')

@section('content')
<div class="pagetitle">
  <h1>Import Siswa dari Excel</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.students.index') }}">Data Siswa</a></li>
      <li class="breadcrumb-item active">Import</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <div class="alert alert-info">
        Format kolom (baris pertama adalah header): <code>nis</code>, <code>name</code>, <code>class_name</code>, <code>barcode_value</code>.
        Kolom <code>barcode_value</code> boleh kosong (otomatis <code>SISWA-&lt;nis&gt;</code>).
        Nilai <code>class_name</code> harus sama persis dengan nama kelas yang sudah ada.
        Baris dengan NIS yang sudah ada akan diperbarui (upsert).
        <div class="mt-2">
          <a href="{{ route('admin.students.import.template') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i> Unduh Template</a>
        </div>
      </div>

      <form method="POST" action="{{ route('admin.students.import.store') }}" enctype="multipart/form-data" class="row g-3">
        @csrf

        <div class="col-12">
          <label for="file" class="form-label">File Excel / CSV</label>
          <input type="file" name="file" id="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls,.csv" required>
          @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i> Import</button>
          <a href="{{ route('admin.students.index') }}" class="btn btn-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
