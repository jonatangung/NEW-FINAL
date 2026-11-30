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
      @include('admin.holidays._form')
    </div>
  </div>
</section>
@endsection
