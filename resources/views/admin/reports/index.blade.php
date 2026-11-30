@extends('layouts.app')

@section('title', 'Laporan')

@push('styles')
<style>
@media print {
  .sidebar, .header, .pagetitle nav, .no-print, .footer { display: none !important; }
  .main { margin: 0 !important; padding: 0 !important; }
  .card { box-shadow: none !important; }
}
</style>
@endpush

@section('content')
<div class="pagetitle">
  <h1>Laporan Kehadiran</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Laporan</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card no-print">
    <div class="card-body">
      <h5 class="card-title">Filter</h5>
      <form method="GET" class="row g-2">
        <div class="col-md-2">
          <label class="form-label">Mode Periode</label>
          <select name="mode" class="form-select form-select-sm">
            <option value="bulan" @selected($mode=='bulan')>Bulan</option>
            <option value="rentang" @selected($mode=='rentang')>Rentang Tanggal</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Bulan</label>
          <input type="month" name="bulan" value="{{ $bulan }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
          <label class="form-label">Dari</label>
          <input type="date" name="dari" value="{{ $dari }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
          <label class="form-label">Sampai</label>
          <input type="date" name="sampai" value="{{ $sampai }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
          <label class="form-label">Kelas</label>
          <select name="class_id" class="form-select form-select-sm">
            <option value="">Semua Kelas</option>
            @foreach ($daftarKelas as $k)
              <option value="{{ $k->id }}" @selected((string)$classId === (string)$k->id)>{{ $k->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Cari Nama/NIS</label>
          <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm">
        </div>
        <div class="col-12">
          <button class="btn btn-primary btn-sm" type="submit">Terapkan</button>
          <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-sm">Reset</a>
          <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()">Cetak</button>
          <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</a>
          <a href="{{ route('reports.export-pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
        </div>
      </form>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-4">
      <div class="card info-card">
        <div class="card-body">
          <h5 class="card-title">Persentase Hadir</h5>
          <h6>{{ $persenTotal === null ? '-' : $persenTotal.'%' }}</h6>
          <p class="text-muted small mb-0">Hari efektif: {{ $hariEfektif }}</p>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Persen per Kelas</h5>
          <div id="chartKelas"></div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Tren Harian Persen Hadir</h5>
          <div id="chartTren"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Persen per Kelas (Tabel)</h5>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Kelas</th><th>Persen</th></tr></thead>
          <tbody>
            @foreach ($rekapKelas as $rk)
              <tr><td>{{ $rk->name }}</td><td>{{ $rk->persen === null ? '-' : $rk->persen.'%' }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Rekap per Siswa</h5>
      <div class="table-responsive">
        <table class="table table-hover align-middle datatable">
          <thead>
            <tr>
              <th>NIS</th>
              <th>Nama</th>
              <th>Kelas</th>
              <th>Tgl Masuk</th>
              <th>Hadir</th>
              <th>Terlambat</th>
              <th>Izin</th>
              <th>Sakit</th>
              <th>Alpha</th>
              <th>Scan Wajah</th>
              <th>Manual</th>
              <th>Persen</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($rows as $r)
              @php
                $badge = 'secondary';
                if ($r['persen'] !== null) {
                  if ($r['persen'] >= 90) $badge = 'success';
                  elseif ($r['persen'] >= 75) $badge = 'warning';
                  else $badge = 'danger';
                }
              @endphp
              <tr>
                <td>{{ $r['nis'] }}</td>
                <td>{{ $r['name'] }}</td>
                <td>{{ $r['kelas'] }}</td>
                <td class="text-nowrap">{{ $r['tanggal_masuk'] ?? '-' }}</td>
                <td>{{ $r['hadir'] }}</td>
                <td>{{ $r['terlambat'] }}</td>
                <td>{{ $r['izin'] }}</td>
                <td>{{ $r['sakit'] }}</td>
                <td>{{ $r['alpha'] }}</td>
                <td>{{ $r['scan_wajah'] }}</td>
                <td>{{ $r['manual'] }}</td>
                <td><span class="badge bg-{{ $badge }}">{{ $r['persen'] === null ? '-' : $r['persen'].'%' }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
  new ApexCharts(document.querySelector("#chartKelas"), {
    series: [{ name: "Persen Hadir", data: @json(collect($chartKelas)->pluck('persen')) }],
    chart: { type: 'bar', height: 300 },
    plotOptions: { bar: { borderRadius: 6, horizontal: true } },
    xaxis: { categories: @json(collect($chartKelas)->pluck('name')), labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
    yaxis: { min: 0, max: 100, labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
    grid: { borderColor: "#F3E3D3", strokeDashArray: 4 },
    colors: ["#F97316"],
    tooltip: { theme: "light" }
  }).render();

  new ApexCharts(document.querySelector("#chartTren"), {
    series: [{ name: "Persen Hadir", data: @json($trenData) }],
    chart: { type: 'line', height: 300 },
    colors: ["#F97316"],
    stroke: { curve: 'smooth', width: 3 },
    xaxis: { categories: @json($trenLabels), labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
    yaxis: { min: 0, max: 100, labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
    grid: { borderColor: "#F3E3D3", strokeDashArray: 4 },
    tooltip: { theme: "light" }
  }).render();
</script>
@endpush
