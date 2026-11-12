@extends('layouts.app')

@section('title', 'Izin / Sakit Saya')

@section('content')
<div class="pagetitle">
  <h1>Izin / Sakit Saya</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('siswa.dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Pengajuan Izin / Sakit</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="row">
    <div class="col-lg-5">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Ajukan Izin / Sakit</h5>
          @include('siswa._leave-form')
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Riwayat Pengajuan <span>{{ $student->name }}</span></h5>
          @include('siswa._leave-list', ['pengajuan' => $pengajuan])
          {{ $pengajuan->links() }}
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
