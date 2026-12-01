@extends('layouts.app')

@section('title', 'Laporan Saya')

@push('styles')
@include('reports._matrix_styles')
<style>
@media print { .sidebar, .header, .pagetitle nav, .no-print, .footer { display: none !important; } .main { margin: 0 !important; padding: 0 !important; } .card { box-shadow: none !important; } }
</style>
@endpush

@section('content')
<div class="pagetitle">
  <h1>Laporan Kehadiran Saya</h1>
  <nav><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('siswa.dashboard') }}">Home</a></li><li class="breadcrumb-item active">Laporan</li></ol></nav>
</div>

<section class="section">
  <div class="card no-print"><div class="card-body">
    <h5 class="card-title">Filter</h5>
    <form method="GET" class="row g-2">
      <div class="col-md-2"><label class="form-label">Mode Periode</label><select name="mode" class="form-select form-select-sm"><option value="bulan" @selected($mode=='bulan')>Bulan</option><option value="rentang" @selected($mode=='rentang')>Rentang Tanggal</option></select></div>
      <div class="col-md-2"><label class="form-label">Bulan</label><input type="month" name="bulan" value="{{ $bulan }}" class="form-control form-control-sm"></div>
      <div class="col-md-2"><label class="form-label">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="form-control form-control-sm"></div>
      <div class="col-md-2"><label class="form-label">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="form-control form-control-sm"></div>
      <div class="col-12">
        <button class="btn btn-primary btn-sm" type="submit">Tampilkan</button>
        <a href="{{ route('siswa.reports.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()">Cetak</button>
        <a href="{{ route('siswa.reports.export', request()->query()) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</a>
        <a href="{{ route('siswa.reports.export-pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
      </div>
    </form>
  </div></div>

  <div class="row">
    <div class="col-lg-4"><div class="card info-card"><div class="card-body"><h5 class="card-title">Persentase Hadir</h5><h6>{{ $persenTotal === null ? '-' : number_format($persenTotal, 2).'%' }}</h6><p class="text-muted small mb-0">Hari efektif: {{ $hariEfektif }}</p></div></div></div>
  </div>

  <div class="card"><div class="card-body"><h5 class="card-title">Tren Harian</h5><div id="chartTren"></div></div></div>

  <div class="card">
    <div class="card-body">
      <ul class="nav nav-tabs nav-tabs-bordered no-print" role="tablist">
        <li class="nav-item"><button class="nav-link {{ request('tab', 'matriks') === 'matriks' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-matriks" type="button">Buku Absen Bulanan</button></li>
        <li class="nav-item"><button class="nav-link {{ request('tab') === 'detail' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-detail" type="button">Laporan Hadir Detail</button></li>
      </ul>
      <div class="tab-content pt-3">
        <div class="tab-pane fade {{ request('tab', 'matriks') === 'matriks' ? 'show active' : '' }}" id="tab-matriks">
          <h5 class="card-title">Matriks Absensi</h5>
          @include('reports._matrix', ['matrix' => $matrix])
        </div>
        <div class="tab-pane fade {{ request('tab') === 'detail' ? 'show active' : '' }}" id="tab-detail">
          <h5 class="card-title">Detail Kehadiran Harian</h5>
          <div class="table-responsive">
            <table class="table table-hover align-middle table-sm">
              <thead><tr><th>NIS/NISN</th><th>Nama</th><th>Kelas</th><th>Tanggal</th><th>Hari</th><th>Kehadiran</th><th>Keterangan</th><th>Scan Wajah Berhasil</th></tr></thead>
              <tbody>
                @forelse ($detailRows as $d)
                  <tr><td>{{ $d['nis'] }}</td><td>{{ $d['name'] }}</td><td>{{ $d['kelas'] }}</td><td class="text-nowrap">{{ $d['tanggal'] }}</td><td>{{ $d['hari'] }}</td><td>{{ $d['kehadiran'] }}</td><td>{{ $d['keterangan'] }}</td><td>@if ($d['scan_wajah'] === 'Ya')<span class="badge bg-success">Ya</span>@else<span class="badge bg-secondary">Tidak</span>@endif</td></tr>
                @empty
                  <tr><td colspan="8" class="text-center text-muted">Tidak ada data.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="mt-2">{{ $detailRows->links() }}</div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
  new ApexCharts(document.querySelector("#chartTren"), {
    series: [{ name: "Kehadiran", data: @json($trenData) }],
    chart: { type: 'line', height: 300 }, colors: ["#F97316"], stroke: { curve: 'smooth', width: 3 },
    xaxis: { categories: @json($trenLabels), labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
    yaxis: { min: 0, max: 100, labels: { style: { colors: "#8A7466", fontSize: "12px" } } },
    grid: { borderColor: "#F3E3D3", strokeDashArray: 4 }, tooltip: { theme: "light" }
  }).render();
</script>
@endpush
