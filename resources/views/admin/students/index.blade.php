@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
<div class="pagetitle">
  <h1>Data Siswa</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Data Siswa</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Daftar Siswa</h5>
        @if (auth()->user()->hasRole('admin'))
          <div>
            <a href="{{ route('admin.students.import') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Import Excel</a>
            <a href="{{ route('admin.students.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Siswa</a>
          </div>
        @endif
      </div>

      <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
          <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / NIS...">
        </div>
        <div class="col-md-3">
          <select name="class_id" class="form-select form-select-sm">
            <option value="">Semua kelas</option>
            @foreach ($classes as $kelas)
              <option value="{{ $kelas->id }}" @selected(request('class_id') == $kelas->id)>{{ $kelas->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-search"></i> Filter</button>
        </div>
      </form>

      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>NIS</th>
            <th>Nama</th>
            <th>Kelas</th>
            <th>Barcode</th>
            <th>Wajah</th>
            <th>Status</th>
            @if (auth()->user()->hasRole('admin')) <th class="text-end">Aksi</th> @endif
          </tr>
        </thead>
        <tbody>
          @forelse ($students as $student)
            <tr>
              <td>{{ $student->nis }}</td>
              <td>{{ $student->name }}</td>
              <td>{{ $student->kelas?->name }}</td>
              <td><code>{{ $student->barcode_value }}</code></td>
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
              @if (auth()->user()->hasRole('admin'))
                <td class="text-end">
                  <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                  <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="d-inline" onsubmit="return confirm('Hapus siswa ini? Seluruh riwayat absensinya ikut terhapus.')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted">Tidak ada data siswa.</td></tr>
          @endforelse
        </tbody>
      </table>

      {{ $students->links() }}
    </div>
  </div>
</section>
@endsection
