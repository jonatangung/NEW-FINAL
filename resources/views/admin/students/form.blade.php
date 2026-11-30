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
      @include('admin.students._form')
    </div>
  </div>
</section>
@endsection
