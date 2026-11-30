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
      @include('admin.classes._form')
    </div>
  </div>
</section>
@endsection
