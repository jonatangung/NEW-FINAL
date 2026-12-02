@extends('layouts.app')

@section('title', 'Absensi Saya')

@section('content')
<div class="pagetitle">
  <h1>Absensi Saya</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('siswa.dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Absensi Saya</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Riwayat Absensi ({{ $student->name }})</h5>

      <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
          <label class="form-label">Bulan</label>
          <input type="month" name="bulan" value="{{ $bulan }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button class="btn btn-primary btn-sm me-1" type="submit">Lihat</button>
          <a href="{{ route('siswa.attendances.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Status</th>
              <th>Jam Masuk</th>
              <th>Catatan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($data as $a)
              @php
                $badge = 'secondary';
                $label = ucfirst($a->status);
                if ($a->status == 'hadir') $badge = 'success';
                elseif ($a->status == 'terlambat') $badge = 'warning';
                elseif ($a->status == 'izin') $badge = 'info';
                elseif ($a->status == 'sakit') $badge = 'primary';
                elseif ($a->status == 'alpha') $badge = 'danger';
              @endphp
              <tr>
                <td>{{ $a->date ? \Carbon\Carbon::parse($a->date)->format('d/m/Y') : '-' }}</td>
                <td><span class="badge bg-{{ $badge }}">{{ $label }}</span></td>
                <td>{{ $a->check_in_at ? $a->check_in_at->format('H:i:s') : '-' }}</td>
                <td>{{ $a->note ?? '-' }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted">Belum ada data absensi bulan ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
@endsection
