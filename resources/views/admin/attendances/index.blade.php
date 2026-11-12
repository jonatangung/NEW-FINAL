@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
<div class="pagetitle">
  <h1>Absensi</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Absensi</li>
    </ol>
  </nav>
</div>

<section class="section">
  @if ($bukanHariSekolah)
    <div class="alert alert-warning">Bukan hari sekolah</div>
  @endif

  <div class="row">
    <div class="col-lg-2 col-md-4"><div class="card info-card"><div class="card-body"><h5 class="card-title">Hadir</h5><h6>{{ $ringkasan['hadir'] }}</h6></div></div></div>
    <div class="col-lg-2 col-md-4"><div class="card info-card"><div class="card-body"><h5 class="card-title">Terlambat</h5><h6>{{ $ringkasan['terlambat'] }}</h6></div></div></div>
    <div class="col-lg-2 col-md-4"><div class="card info-card"><div class="card-body"><h5 class="card-title">Izin</h5><h6>{{ $ringkasan['izin'] }}</h6></div></div></div>
    <div class="col-lg-2 col-md-4"><div class="card info-card"><div class="card-body"><h5 class="card-title">Sakit</h5><h6>{{ $ringkasan['sakit'] }}</h6></div></div></div>
    <div class="col-lg-2 col-md-4"><div class="card info-card"><div class="card-body"><h5 class="card-title">Alpha</h5><h6>{{ $ringkasan['alpha'] }}</h6></div></div></div>
    <div class="col-lg-2 col-md-4"><div class="card info-card"><div class="card-body"><h5 class="card-title">Belum Scan</h5><h6>{{ $ringkasan['belum_scan'] }}</h6></div></div></div>
  </div>

  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Daftar Absensi</h5>

      <form method="GET" class="row g-2 mb-3">
        <div class="col-md-2">
          <label class="form-label">Tanggal</label>
          <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
          <label class="form-label">Kelas</label>
          <select name="class_id" class="form-select form-select-sm">
            <option value="">Semua Kelas</option>
            @foreach ($daftarKelas as $k)
              <option value="{{ $k->id }}" @selected((string)$classId === (string)$k->id)>{{ $k->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Status</label>
          <select name="status" class="form-select form-select-sm">
            <option value="semua" @selected($statusFilter=='semua')>Semua</option>
            <option value="hadir" @selected($statusFilter=='hadir')>Hadir</option>
            <option value="terlambat" @selected($statusFilter=='terlambat')>Terlambat</option>
            <option value="izin" @selected($statusFilter=='izin')>Izin</option>
            <option value="sakit" @selected($statusFilter=='sakit')>Sakit</option>
            <option value="alpha" @selected($statusFilter=='alpha')>Alpha</option>
            <option value="belum_scan" @selected($statusFilter=='belum_scan')>Belum scan</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Cari Nama/NIS</label>
          <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Nama atau NIS">
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button class="btn btn-primary btn-sm me-1" type="submit">Filter</button>
          <a href="{{ route('admin.attendances.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>NIS</th>
              <th>Nama</th>
              <th>Kelas</th>
              <th>Status</th>
              <th>Jam Masuk</th>
              <th>Metode</th>
              <th>Catatan</th>
              @if ($bisaKoreksi)
                <th>Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @forelse ($baris as $b)
              @php
                $st = $b['status'];
                $a = $b['attendance'];
                $badge = 'secondary';
                $label = 'Belum scan';
                if ($st == 'hadir') { $badge = 'success'; $label = 'Hadir'; }
                elseif ($st == 'terlambat') { $badge = 'warning'; $label = 'Terlambat'; }
                elseif ($st == 'izin') { $badge = 'info'; $label = 'Izin'; }
                elseif ($st == 'sakit') { $badge = 'primary'; $label = 'Sakit'; }
                elseif ($st == 'alpha') { $badge = 'danger'; $label = 'Alpha'; }

                $metode = '-';
                if ($a) {
                  if ($a->method == 'barcode') $metode = 'Wajah via QR';
                  elseif ($a->method == 'qr_face') $metode = 'Wajah via QR';
                  elseif ($a->method == 'barcode_face') $metode = 'Wajah via Scan Station';
                  elseif ($a->method == 'manual') $metode = 'Manual';
                  elseif ($a->method == 'system') $metode = 'Otomatis';
                  else $metode = $a->method;
                }
              @endphp
              <tr>
                <td>{{ $b['student']->nis }}</td>
                <td>{{ $b['student']->name }}</td>
                <td>{{ $b['student']->kelas ? $b['student']->kelas->name : '-' }}</td>
                <td><span class="badge bg-{{ $badge }}">{{ $label }}</span></td>
                <td>{{ $a && $a->check_in_at ? $a->check_in_at->format('H:i:s') : '-' }}</td>
                <td>{{ $metode }}</td>
                <td>{{ $a ? $a->note : '-' }}</td>
                @if ($bisaKoreksi)
                  <td>
                    <button class="btn btn-sm btn-outline-warning" type="button" data-bs-toggle="collapse" data-bs-target="#koreksi{{ $b['student']->id }}">Koreksi</button>
                  </td>
                @endif
              </tr>
              @if ($bisaKoreksi)
              <tr class="collapse" id="koreksi{{ $b['student']->id }}">
                <td colspan="8">
                  <form method="POST" action="{{ route('admin.attendances.koreksi') }}" class="row g-2 align-items-end p-2 bg-light">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $b['student']->id }}">
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                    <div class="col-md-3">
                      <label class="form-label">Status Baru</label>
                      <select name="status_baru" class="form-select form-select-sm" required>
                        <option value="hadir">Hadir</option>
                        <option value="terlambat">Terlambat</option>
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="alpha">Alpha</option>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Alasan (wajib, min 5 karakter)</label>
                      <input type="text" name="alasan" class="form-control form-control-sm" required minlength="5">
                    </div>
                    <div class="col-md-3">
                      <button type="submit" class="btn btn-sm btn-warning">Simpan Koreksi</button>
                    </div>
                  </form>
                </td>
              </tr>
              @endif
            @empty
              <tr><td colspan="{{ $bisaKoreksi ? 8 : 7 }}" class="text-center text-muted">Tidak ada data siswa.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
@endsection
