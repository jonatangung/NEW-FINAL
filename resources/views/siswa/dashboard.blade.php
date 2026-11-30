@extends('layouts.app')

@section('title', 'Rekap Saya')

@php
  $warna = ['hadir' => 'success', 'terlambat' => 'warning', 'izin' => 'primary', 'sakit' => 'info', 'alpha' => 'danger'];
@endphp

@section('content')
<div class="pagetitle">
  <h1>Rekap Saya</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('siswa.dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">{{ $student?->name ?? 'Belum terhubung' }}</li>
    </ol>
  </nav>
</div>

@if (! $student)
  <section class="section">
    <div class="card">
      <div class="card-body text-center py-5">
        <i class="bi bi-person-x display-3 text-muted"></i>
        <h5 class="card-title mt-3">Akun Anda belum terhubung ke data siswa</h5>
        <p class="text-muted mb-0">Hubungi Administrator agar NIS Anda dikaitkan dengan akun ini.</p>
      </div>
    </div>
  </section>
@else
  @php
    $hadir = $rekap['hadir'] ?? 0;
    $terlambat = $rekap['terlambat'] ?? 0;
    $izin = $rekap['izin'] ?? 0;
    $sakit = $rekap['sakit'] ?? 0;
    $alpha = $rekap['alpha'] ?? 0;
    $persenLabel = ($rekap['persen'] ?? null) === null ? '—' : $rekap['persen'].'%';
    $subBulan = $from->translatedFormat('F Y').' · '.$hariEfektif.' hari efektif';
    $subHadir = $hadir.' hadir · '.$terlambat.' terlambat';
    $subIzinSakit = $izin.' izin · '.$sakit.' sakit';
  @endphp

  <section class="section dashboard">
    <div class="row">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="card-title mb-0">{{ $student->name }}</h5>
              <span class="text-muted small">NIS {{ $student->nis }} · Kelas {{ $student->kelas?->name ?? '—' }}</span>
            </div>
            <div class="text-end">
              <span class="text-muted small d-block">Status hari ini</span>
              @if ($absenHariIni)
                <x-status-badge :status="$absenHariIni->status" />
                <span class="small text-muted ms-1">{{ $absenHariIni->check_in_at?->format('H:i') }}</span>
              @else
                <span class="badge bg-secondary">Belum scan</span>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Kehadiran Bulan Ini" icon="bi-graph-up" variant="customers"
          :value="$persenLabel" :sub="$subBulan" />
      </div>
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Hadir + Terlambat" icon="bi-check2-circle" variant="sales"
          :value="number_format($hadir + $terlambat)" :sub="$subHadir" />
      </div>
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Izin / Sakit" icon="bi-envelope-exclamation" variant="revenue"
          :value="number_format($izin + $sakit)" :sub="$subIzinSakit" />
      </div>
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Alpha" icon="bi-x-circle" variant="sales"
          :value="number_format($alpha)" sub="Tanpa keterangan" />
      </div>
    </div>

    <div class="row">
      <div class="col-lg-7">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Kalender Kehadiran <span>{{ ucfirst($from->translatedFormat('F Y')) }}</span></h5>

            <div class="text-center mb-2">
              @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                <div class="d-inline-block text-muted small fw-semibold" style="width: 14.28%">{{ $hari }}</div>
              @endforeach
            </div>

            @foreach ($kalender as $minggu)
              <div class="text-center mb-1">
                @foreach ($minggu as $sel)
                  <div class="d-inline-block p-1" style="width: 14.28%">
                    <div class="rounded d-flex align-items-center justify-content-center fw-semibold
                      {{ $sel['status'] ? 'bg-'.$warna[$sel['status']].' text-white' : ($sel['inMonth'] ? 'bg-light' : 'text-white-50') }}
                      {{ $sel['isToday'] ? 'border border-dark border-2' : '' }}"
                      style="height: 38px"
                      @if ($sel['status']) title="{{ ucfirst($sel['status']) }}" @endif>
                      {{ $sel['day'] }}
                    </div>
                  </div>
                @endforeach
              </div>
            @endforeach

            <div class="d-flex flex-wrap gap-2 mt-3 small">
              @foreach ($warna as $status => $c)
                <span><span class="badge bg-{{ $c }}">&nbsp;</span> {{ ucfirst($status) }}</span>
              @endforeach
              <span><span class="badge bg-light border">&nbsp;</span> Tidak ada data</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Riwayat 10 Hari Terakhir</h5>

            @if ($riwayat->isEmpty())
              <p class="text-muted text-center py-4 mb-0">Belum ada riwayat absensi.</p>
            @else
              <table class="table table-sm align-middle">
                <thead>
                  <tr><th>Tanggal</th><th>Jam Masuk</th><th>Status</th></tr>
                </thead>
                <tbody>
                  @foreach ($riwayat as $item)
                    <tr>
                      <td class="text-nowrap">{{ $item->date->translatedFormat('d/m/Y') }}</td>
                      <td>{{ $item->check_in_at?->format('H:i') ?? '—' }}</td>
                      <td><x-status-badge :status="$item->status" /></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-5">
        <div class="card h-100">
          <div class="card-body d-flex flex-column">
            <h5 class="card-title">Ajukan Izin / Sakit</h5>
            <p class="text-muted">Butuh izin atau sedang sakit? Ajukan pengajuan baru melalui formulir.</p>
            <div class="mt-auto">
              <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#modalIzinSakit">
                <i class="bi bi-plus-lg me-1"></i> Buat Pengajuan
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <h5 class="card-title mb-0">Status Pengajuan</h5>
              <a href="{{ route('siswa.leave-requests.index') }}" class="btn btn-outline-primary btn-sm">Lihat semua</a>
            </div>
            <div class="mt-3">
              @include('siswa._leave-list', ['pengajuan' => $pengajuan])
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  @include('siswa._leave-modal')
@endif
@endsection
