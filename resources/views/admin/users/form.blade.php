@extends('layouts.app')

@section('title', $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="pagetitle">
  <h1>{{ $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Pengguna</a></li>
      <li class="breadcrumb-item active">{{ $user->exists ? 'Edit' : 'Tambah' }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      @include('admin.users._form')
    </div>
  </div>
</section>
@endsection
