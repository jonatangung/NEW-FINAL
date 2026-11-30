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
      @include('admin.jabatan-guru._form')
    </div>
  </div>
</section>
@endsection
