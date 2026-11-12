@extends('layouts.app')

@section('title', 'Siswa Kelas Saya')

@section('content')
<div class="pagetitle">
  <h1>Siswa Kelas Saya</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('guru.dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Siswa Kelas Saya</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Daftar Siswa</h5>
      <p class="text-muted small">
        Kelas binaan:
        @foreach ($kelasList as $k)
          <span class="badge bg-primary-subtle text-primary me-1">{{ $k->name }}</span>
        @endforeach
      </p>

      <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
          <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari nama / NIS...">
        </div>
        <div class="col-md-3">
          <select name="status" class="form-select form-select-sm">
            <option value="">Semua status</option>
            <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
          </select>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-search"></i> Filter</button>
          <a href="{{ route('guru.students.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>NIS</th>
              <th>Nama</th>
              <th>Kelas</th>
              <th>Wajah</th>
              <th>Status Akun</th>
              <th>Hari Ini</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($students as $student)
              <tr>
                <td>{{ $student->nis }}</td>
                <td>{{ $student->name }}</td>
                <td>{{ $student->kelas?->name }}</td>
                <td>
                  @if ($student->face_enrolled_at)
                    <span class="badge bg-success">Terdaftar</span>
                  @else
                    <span class="badge bg-secondary">Belum</span>
                  @endif
                </td>
                <td>
                  @if ($student->status === \App\Models\Student::STATUS_AKTIF)
                    <span class="badge bg-success">Aktif</span>
                  @else
                    <span class="badge bg-secondary">Nonaktif</span>
                  @endif
                </td>
                <td>
                  @if ($status = $statusHariIni->get($student->id))
                    <x-status-badge :status="$status->status" />
                    <span class="small text-muted ms-1">{{ $status->check_in_at?->format('H:i') }}</span>
                  @else
                    <span class="badge bg-secondary">Belum scan</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted">Tidak ada data siswa.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{ $students->links() }}
    </div>
  </div>
</section>
@endsection
