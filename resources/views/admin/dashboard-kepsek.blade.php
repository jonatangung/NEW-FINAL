@extends('layouts.app')

@section('title', 'Dashboard Kepala Sekolah')

@php
  $persenHariIniLabel = $persenHariIni === null ? '—' : $persenHariIni.'%';
  $persenBulanLabel = $persenBulan === null ? '—' : $persenBulan.'%';
  $subHariIni = $today['hadir'].' hadir · '.$today['terlambat'].' terlambat';
  $subBelumScan = 'Izin '.$today['izin'].' · Sakit '.$today['sakit'].' · Alpha '.$today['alpha'];
@endphp

@section('content')
<div class="pagetitle">
  <h1>Dashboard Kepala Sekolah</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Monitoring Kehadiran</li>
    </ol>
  </nav>
</div>

<section class="section dashboard">
  <div class="row">
    <div class="col-lg-12">
      <div class="card">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0">Monitoring Kehadiran</h5>
            <span class="text-muted small">Periode {{ $from->translatedFormat('d F Y') }} — {{ $to->translatedFormat('d F Y') }} · hari efektif {{ $hariEfektif }}</span>
          </div>
          <form method="GET" class="d-flex gap-2">
            <select name="month" class="form-select form-select-sm" style="min-width: 180px" onchange="this.form.submit()">
              @foreach ($bulanTersedia as $b)
                <option value="{{ $b['value'] }}" @selected($b['value'] === $month)>{{ $b['label'] }}</option>
              @endforeach
            </select>
            <noscript><button class="btn btn-outline-primary btn-sm" type="submit">Tampilkan</button></noscript>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Kehadiran Hari Ini" icon="bi-calendar-day" variant="sales"
        :value="$persenHariIniLabel" :sub="$subHariIni" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Kehadiran Bulan Ini" icon="bi-graph-up" variant="customers"
        :value="$persenBulanLabel" sub="Seluruh kelas" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Belum Scan Hari Ini" icon="bi-upc-scan" variant="revenue"
        :value="number_format($today['belum_scan'])" :sub="$subBelumScan" />
    </div>
    <div class="col-xxl-3 col-md-6">
      <x-info-card label="Hari Efektif" icon="bi-calendar-week" variant="sales"
        :value="number_format($hariEfektif)"
        sub="Hari sekolah dikurangi libur" />
    </div>
  </div>

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Kehadiran per Kelas <span>(%)</span></h5>
          @if ($recap->isEmpty())
            <p class="text-muted text-center py-4 mb-0">Belum ada data kelas.</p>
          @else
            <div id="chartKelas"></div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Tren Harian <span>(jumlah siswa)</span></h5>
          @if (count($trenHarian['labels']) === 0)
            <p class="text-muted text-center py-4 mb-0">Belum ada absensi pada periode ini.</p>
          @else
            <div id="chartHarian"></div>
          @endif
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">5 Kelas dengan Kehadiran Terendah</h5>
          @if ($kelasTerendah->isEmpty())
            <p class="text-muted text-center py-4 mb-0">Belum ada data kehadiran kelas pada periode ini.</p>
          @else
            <table class="table table-sm align-middle">
              <thead>
                <tr><th>#</th><th>Kelas</th><th class="text-end">Hadir</th><th class="text-end">Alpha</th><th class="text-end">%</th></tr>
              </thead>
              <tbody>
                @foreach ($kelasTerendah as $i => $r)
                  <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r->name }}</td>
                    <td class="text-end">{{ $r->hadir + $r->terlambat }}</td>
                    <td class="text-end">{{ $r->alpha }}</td>
                    <td class="text-end"><span class="badge bg-{{ $r->persen < 75 ? 'danger' : 'warning' }}">{{ $r->persen }}%</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">10 Siswa Alpha Terbanyak</h5>
          @if ($alphaTerbanyak->isEmpty())
            <p class="text-muted text-center py-4 mb-0">Tidak ada siswa dengan alpha pada periode ini.</p>
          @else
            <table class="table table-sm align-middle">
              <thead>
                <tr><th>#</th><th>Nama</th><th>Kelas</th><th class="text-end">Alpha</th><th class="text-end">%</th></tr>
              </thead>
              <tbody>
                @foreach ($alphaTerbanyak as $i => $r)
                  <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r['name'] }}</td>
                    <td>{{ $r['class_name'] }}</td>
                    <td class="text-end"><span class="badge bg-danger">{{ $r['alpha'] }}</span></td>
                    <td class="text-end">{{ $r['persen'] ?? '—' }}%</td>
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
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Rekap per Kelas</h5>
          @if ($recap->isEmpty())
            <p class="text-muted text-center py-4 mb-0">Belum ada data kelas.</p>
          @else
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead>
                  <tr>
                    <th>Kelas</th>
                    <th class="text-end">Siswa Aktif</th>
                    <th class="text-end">Hadir</th>
                    <th class="text-end">Terlambat</th>
                    <th class="text-end">Izin</th>
                    <th class="text-end">Sakit</th>
                    <th class="text-end">Alpha</th>
                    <th class="text-end">Kehadiran</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($recap as $r)
                    <tr>
                      <td>{{ $r->name }}</td>
                      <td class="text-end">{{ $r->active_count }}</td>
                      <td class="text-end">{{ $r->hadir }}</td>
                      <td class="text-end">{{ $r->terlambat }}</td>
                      <td class="text-end">{{ $r->izin }}</td>
                      <td class="text-end">{{ $r->sakit }}</td>
                      <td class="text-end">{{ $r->alpha }}</td>
                      <td class="text-end">{{ $r->persen === null ? '—' : $r->persen.'%' }}</td>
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

  <p class="text-muted small mb-0"><i class="bi bi-lock"></i> Halaman ini hanya untuk membaca. Perubahan data hanya dapat dilakukan oleh Administrator.</p>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
  const persenKelas = @json($chartKelas);

  if (document.querySelector("#chartKelas")) {
    new ApexCharts(document.querySelector("#chartKelas"), {
      series: [{ name: "Kehadiran", data: persenKelas.map(k => k.persen) }],
      chart: { height: 320, type: "bar", toolbar: { show: false } },
      plotOptions: { bar: { borderRadius: 6, horizontal: true, barHeight: "60%" } },
      dataLabels: { enabled: false },
      xaxis: { categories: persenKelas.map(k => k.name), labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
      yaxis: { min: 0, max: 100, labels: { style: { colors: "#8A7466", fontSize: "12px" }, formatter: (v) => v + "%" } },
      grid: { borderColor: "#F3E3D3", strokeDashArray: 4 },
      colors: ["#F97316"],
      tooltip: { theme: "light" }
    }).render();
  }

  if (document.querySelector("#chartHarian")) {
    new ApexCharts(document.querySelector("#chartHarian"), {
      series: @json($trenHarian['series']),
      chart: { height: 320, type: "bar", stacked: true, toolbar: { show: false } },
      plotOptions: { bar: { borderRadius: 4, columnWidth: "55%" } },
      dataLabels: { enabled: false },
      xaxis: { categories: @json($trenHarian['labels']), labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
      yaxis: { labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
      grid: { borderColor: "#F3E3D3", strokeDashArray: 4 },
      colors: ["#16A34A", "#D97706", "#F97316", "#FB923C", "#DC2626"],
      legend: { position: "bottom" },
      tooltip: { theme: "light" }
    }).render();
  }
</script>
@endpush
