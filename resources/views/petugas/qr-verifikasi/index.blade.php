@extends('layouts.app')

@section('title', 'QR Verifikasi Kehadiran')

@section('content')
<div class="pagetitle">
  <h1>QR Verifikasi Kehadiran</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('scan.station') }}">Home</a></li>
      <li class="breadcrumb-item active">QR Verifikasi Kehadiran</li>
    </ol>
  </nav>
</div>

<section class="section">
  @if ($sesi)
    <div class="card">
      <div class="card-body text-center">
        <h5 class="card-title">Sesi Verifikasi Aktif</h5>
        <p class="mb-1">Kelas: {{ $sesi->kelas?->name ?? 'Semua kelas' }}</p>
        <p class="text-muted">Pindai QR untuk membuka halaman verifikasi kehadiran.</p>
        <img src="{{ $qrCodeDataUri }}" alt="QR verifikasi kehadiran" width="280" height="280" class="img-fluid">
        <p class="mt-3 mb-1">Sesi berakhir dalam</p>
        <p id="countdown" class="fs-3 fw-bold" data-remaining-seconds="{{ max(0, (int) ceil(now()->diffInSeconds($sesi->expired_at))) }}">--:--</p>
        <form method="POST" action="{{ route('petugas.qr-verifikasi.close', $sesi->id) }}">
          @csrf
          <button type="submit" class="btn btn-danger">Tutup Sesi</button>
        </form>
      </div>
    </div>
  @else
    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Buat Sesi QR</h5>
        <p class="text-muted">QR berlaku selama 15 menit. Pilih kelas atau biarkan pilihan semua kelas.</p>
        <form method="POST" action="{{ route('petugas.qr-verifikasi.store') }}" class="row g-3">
          @csrf
          <div class="col-md-6">
            <label for="kelas_id" class="form-label">Kelas</label>
            <select id="kelas_id" name="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror">
              <option value="">Semua kelas</option>
              @foreach ($daftarKelas as $kelas)
                <option value="{{ $kelas->id }}" @selected(old('kelas_id') == $kelas->id)>{{ $kelas->name }}</option>
              @endforeach
            </select>
            @error('kelas_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary">Buat Sesi</button>
          </div>
        </form>
      </div>
    </div>
  @endif
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const countdown = document.getElementById('countdown');

    if (!countdown) {
      return;
    }

    let remainingSeconds = Number(countdown.dataset.remainingSeconds);

    function updateCountdown() {
      const minutes = Math.floor(remainingSeconds / 60);
      const seconds = remainingSeconds % 60;

      countdown.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');

      if (remainingSeconds <= 0) {
        window.location.reload();

        return;
      }

      remainingSeconds--;
    }

    updateCountdown();
    window.setInterval(updateCountdown, 1000);
  });
</script>
@endpush
