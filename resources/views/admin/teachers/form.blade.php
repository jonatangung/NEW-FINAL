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
      @include('admin.teachers._form')
    </div>
  </div>
</section>
@endsection
