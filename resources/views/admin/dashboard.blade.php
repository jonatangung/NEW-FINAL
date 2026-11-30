@extends('layouts.app')

@section('title', 'Dashboard')

@php
  $hadirHariIni = $today['hadir'] + $today['terlambat'];
  $persenBulanLabel = $persenBulanIni === null ? '—' : $persenBulanIni.'%';
  $subBelumScan = 'Izin '.$today['izin'].' · Sakit '.$today['sakit'].' · Alpha '.$today['alpha'];
  $alphaTerakhir = $lastProcessed
      ? \Illuminate\Support\Carbon::parse($lastProcessed)->translatedFormat('d F Y')
      : 'Belum pernah';
@endphp

@section('content')
<div class="pagetitle">
  <h1>Dashboard</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Dashboard Administrator</li>
    </ol>
  </nav>
</div>

<section class="section dashboard">
  <div class="row">
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Siswa Aktif" :value="number_format($jumlahSiswa)" icon="bi-people" variant="customers"
        :href="route('admin.students.index')" sub="Terdaftar tahun ini" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Guru" :value="number_format($jumlahGuru)" icon="bi-person-badge" variant="sales"
        :href="route('admin.teachers.index')" sub="Termasuk wali kelas" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Kelas" :value="number_format($jumlahKelas)" icon="bi-door-closed" variant="revenue"
        :href="route('admin.classes.index')" sub="Rombongan belajar" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Kehadiran Bulan Ini" icon="bi-graph-up-arrow" variant="sales"
        :value="$persenBulanLabel" sub="Hadir + terlambat / hari efektif" />
    </div>

    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Hadir Hari Ini" icon="bi-calendar-check" variant="customers"
        :value="number_format($hadirHariIni)" :sub="$today['terlambat'].' terlambat'" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Belum Scan Hari Ini" icon="bi-upc-scan" variant="revenue"
        :value="number_format($today['belum_scan'])" :href="route('scan.station')" :sub="$subBelumScan" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Wajah Belum Terdaftar" icon="bi-person-x" variant="sales"
        :value="number_format($belumWajah)" :href="route('admin.students.index')" sub="Wajib untuk verifikasi 1:1" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Auto-Alpha Terakhir" icon="bi-clock-history" variant="revenue"
        :value="$alphaTerakhir" sub="Terakhir diproses oleh scheduler" />
    </div>
  </div>

  <div class="row">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Tren Kehadiran 6 Bulan Terakhir <span>(%)</span></h5>
          <div id="trendChart"></div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Pintasan</h5>
          <div class="d-grid gap-2">
            <a href="{{ route('scan.station') }}" class="btn btn-primary btn-sm"><i class="bi bi-upc-scan me-1"></i> Buka Scan Station</a>
            <a href="{{ route('admin.students.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-plus me-1"></i> Tambah Siswa</a>
            <a href="{{ route('admin.students.import') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-excel me-1"></i> Import Siswa (Excel)</a>
            <a href="{{ route('admin.classes.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-door-closed me-1"></i> Atur Kelas &amp; Wali</a>
            <a href="{{ route('admin.holidays.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar-event me-1"></i> Atur Hari Libur</a>
            <a href="{{ route('admin.settings.edit') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-gear me-1"></i> Pengaturan Jam &amp; Threshold</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">10 Log Scan Gagal Terbaru</h5>

          @if ($logGagal->isEmpty())
            <div class="text-center text-muted py-4">
              <i class="bi bi-inbox display-6"></i>
              <p class="mb-0 mt-2">Belum ada log scan gagal. Log muncul setelah Scan Station dipakai.</p>
            </div>
          @else
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead>
                  <tr>
                    <th>Waktu</th>
                    <th>NIS / Input</th>
                    <th>Siswa</th>
                    <th>Hasil</th>
                    <th class="text-end">Skor Wajah</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($logGagal as $log)
                    <tr>
                      <td>{{ $log->created_at?->translatedFormat('d/m/Y H:i') }}</td>
                      <td><code>{{ $log->scan_input }}</code></td>
                      <td>{{ $log->student?->name ?? '—' }}</td>
                      <td><span class="badge bg-danger">{{ $log->resultLabel() }}</span></td>
                      <td class="text-end">{{ $log->face_score ?? '—' }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
  new ApexCharts(document.querySelector("#trendChart"), {
    series: [{ name: "Kehadiran", data: @json($trend['values']) }],
    chart: { height: 320, type: "area", toolbar: { show: false } },
    dataLabels: { enabled: false },
    stroke: { curve: "smooth", width: 3, colors: ["#F97316"] },
    fill: {
      type: "gradient",
      gradient: { shade: "light", type: "vertical", opacityFrom: 0.35, opacityTo: 0.02, colorStops: [{ offset: 0, color: "#F97316", opacity: 0.35 }, { offset: 100, color: "#FFF7ED", opacity: 0 }] }
    },
    colors: ["#F97316"],
    grid: { borderColor: "#F3E3D3", strokeDashArray: 4 },
    xaxis: {
      categories: @json($trend['labels']),
      labels: { style: { colors: "#8A7466", fontSize: "12px" } }
    },
    yaxis: {
      min: 0, max: 100,
      labels: { style: { colors: "#8A7466", fontSize: "12px" }, formatter: (v) => v + "%" }
    },
    tooltip: { theme: "light", y: { formatter: (v) => (v === null ? "Tidak ada data" : v + "%") } }
  }).render();
</script>
@endpush
