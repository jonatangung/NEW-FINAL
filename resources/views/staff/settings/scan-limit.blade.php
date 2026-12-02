@extends('layouts.app')

@section('title', 'Batas Scan')

@section('content')
<div class="pagetitle">
  <h1>Pengaturan Batas Scan</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('scan.station') }}">Scan Station</a></li>
      <li class="breadcrumb-item active">Batas Scan</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Atur Waktu Scan Absensi</h5>
      <p class="text-muted">
        Scan absensi ditutup setelah batas waktu ini. Batas scan harus sama dengan atau setelah batas terlambat ({{ $batasTerlambat }}).
      </p>

      <form method="POST" action="{{ route('staff.settings.scan-limit.update') }}" class="row g-3">
        @csrf
        @method('PUT')

        <div class="col-md-4">
          <label for="batas_scan" class="form-label">Batas Scan</label>
          <input
            type="time"
            name="batas_scan"
            id="batas_scan"
            class="form-control @error('batas_scan') is-invalid @enderror"
            value="{{ old('batas_scan', $batasScan) }}"
            required
          >
          @error('batas_scan')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan Batas Scan</button>
          <a href="{{ route('scan.station') }}" class="btn btn-outline-secondary">Kembali ke Scan Station</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
