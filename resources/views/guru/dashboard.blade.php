@extends('layouts.app')

@section('title', $kelas ? 'Kelas '.$kelas->name : 'Dashboard Guru')

@section('content')
<div class="pagetitle">
  <h1>{{ $kelas ? 'Kelas '.$kelas->name : 'Dashboard Guru' }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('guru.dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">{{ $kelas ? $kelas->name : 'Belum ada kelas' }}</li>
    </ol>
  </nav>
</div>

@if (! $kelas)
  <section class="section">
    <div class="card">
      <div class="card-body text-center py-5">
        <i class="bi bi-door-open display-3 text-muted"></i>
        <h5 class="card-title mt-3">Anda belum ditetapkan sebagai wali kelas</h5>
        <p class="text-muted mb-0">Hubungi Administrator untuk mengatur kelas binaan Anda.</p>
      </div>
    </div>
  </section>
@else
  @php
    $izinSakitHariIni = $today['izin'] + $today['sakit'];
    $subIzinSakit = 'Izin '.$today['izin'].' · Sakit '.$today['sakit'];
    $subBelumScan = 'dari '.$students->count().' siswa aktif';
    $persenKelasLabel = $rekapKelas?->persen === null ? '—' : $rekapKelas->persen.'%';
    $subKehadiran = $from->translatedFormat('F Y').' · alpha '.($rekapKelas?->alpha ?? 0);
  @endphp

  <section class="section dashboard">
    <div class="row">
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Hadir Hari Ini" icon="bi-calendar-check" variant="customers"
          :value="number_format($today['hadir'])" :sub="$today['terlambat'].' terlambat'" />
      </div>
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Izin / Sakit Hari Ini" icon="bi-envelope-exclamation" variant="sales"
          :value="number_format($izinSakitHariIni)" :sub="$subIzinSakit" />
      </div>
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Belum Scan Hari Ini" icon="bi-upc-scan" variant="revenue"
          :value="number_format($today['belum_scan'])" :sub="$subBelumScan" />
      </div>
      <div class="col-xxl-3 col-md-6">
        <x-info-card label="Kehadiran Bulan Ini" icon="bi-graph-up" variant="sales"
          :value="$persenKelasLabel" :sub="$subKehadiran" />
      </div>
    </div>

    @if ($izinPending > 0)
      <div class="alert alert-warning d-flex justify-content-between align-items-center" role="alert">
        <div><i class="bi bi-exclamation-triangle me-1"></i> Ada <strong>{{ $izinPending }}</strong> pengajuan izin/sakit menunggu persetujuan Anda.</div>
        <a href="{{ route('guru.leave-requests.index') }}" class="btn btn-sm btn-warning">Tinjau <i class="bi bi-arrow-right"></i></a>
      </div>
    @endif

    <div class="row">
      <div class="col-lg-8">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Siswa Kelas {{ $kelas->name }} <span>{{ $from->translatedFormat('F Y') }}</span></h5>

            @if ($students->isEmpty())
              <p class="text-muted text-center py-4 mb-0">Belum ada siswa aktif di kelas ini.</p>
            @else
              <div class="table-responsive">
                <table class="table table-hover align-middle">
                  <thead>
                    <tr>
                      <th>NIS</th>
                      <th>Nama</th>
                      <th>Hari Ini</th>
                      <th class="text-end">H</th>
                      <th class="text-end">T</th>
                      <th class="text-end">I</th>
                      <th class="text-end">S</th>
                      <th class="text-end">A</th>
                      <th class="text-end">%</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($students as $student)
                      @php($r = $recap[$student->id] ?? null)
                      <tr>
                        <td>{{ $student->nis }}</td>
                        <td>{{ $student->name }}</td>
                        <td>
                          @if ($status = $statusHariIni->get($student->id))
                            <x-status-badge :status="$status->status" />
                            <span class="small text-muted ms-1">{{ $status->check_in_at?->format('H:i') }}</span>
                          @else
                            <span class="badge bg-secondary">Belum scan</span>
                          @endif
                        </td>
                        <td class="text-end">{{ $r['hadir'] ?? 0 }}</td>
                        <td class="text-end">{{ $r['terlambat'] ?? 0 }}</td>
                        <td class="text-end">{{ $r['izin'] ?? 0 }}</td>
                        <td class="text-end">{{ $r['sakit'] ?? 0 }}</td>
                        <td class="text-end">{{ $r['alpha'] ?? 0 }}</td>
                        <td class="text-end">{{ $r['persen'] ?? '—' }}%</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              <p class="text-muted small mb-0">Keterangan kolom: H = Hadir, T = Terlambat, I = Izin, S = Sakit, A = Alpha.</p>
            @endif
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Perlu Perhatian <span>alpha ≥ 3 atau kehadiran &lt; 75%</span></h5>

            @if ($perhatian->isEmpty())
              <div class="text-center text-muted py-4">
                <i class="bi bi-emoji-smile display-6"></i>
                <p class="mb-0 mt-2">Semua siswa dalam kondisi baik bulan ini.</p>
              </div>
            @else
              <ul class="list-group list-group-flush">
                @foreach ($perhatian as $p)
                  <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <div>
                      <div class="fw-semibold">{{ $p['name'] }}</div>
                      <small class="text-muted">Alpha {{ $p['alpha'] }} · kehadiran {{ $p['persen'] ?? 0 }}%</small>
                    </div>
                    <span class="badge bg-danger">{{ $p['persen'] ?? 0 }}%</span>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
      </div>
    </div>
  </section>
@endif
@endsection
