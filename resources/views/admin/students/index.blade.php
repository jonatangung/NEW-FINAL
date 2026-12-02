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
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa"><i class="bi bi-plus-lg"></i> Tambah Siswa</button>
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
            @foreach ($classes as $id => $name)
              <option value="{{ $id }}" @selected((string) request('class_id') === (string) $id)>{{ $name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-search"></i> Filter</button>
          <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
        </div>
      </form>

      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>NIS</th>
            <th>Nama</th>
            <th>Kelas</th>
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
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditSiswa{{ $student->id }}"><i class="bi bi-pencil"></i></button>
                  <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="d-inline" onsubmit="return confirm('Hapus siswa ini? Seluruh riwayat absensinya ikut terhapus.')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted">Tidak ada data siswa.</td></tr>
          @endforelse
        </tbody>
      </table>

      {{ $students->links() }}
    </div>
  </div>
</section>

@if (auth()->user()->hasRole('admin'))
  <div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-labelledby="modalTambahSiswaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title" id="modalTambahSiswaLabel"><i class="bi bi-person-plus text-primary me-2"></i>Tambah Siswa</h5>
            <p class="modal-subtitle">Isi data siswa baru di bawah ini.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          @include('admin.students._form', ['student' => new \App\Models\Student, 'inModal' => true, 'idPrefix' => 'add_'])
        </div>
      </div>
    </div>
  </div>

  @foreach ($students as $student)
    <div class="modal fade" id="modalEditSiswa{{ $student->id }}" tabindex="-1" aria-labelledby="modalEditSiswaLabel{{ $student->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <h5 class="modal-title" id="modalEditSiswaLabel{{ $student->id }}"><i class="bi bi-person-plus text-primary me-2"></i>Edit Siswa</h5>
              <p class="modal-subtitle">Ubah data siswa di bawah ini.</p>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @include('admin.students._form', ['student' => $student, 'inModal' => true, 'idPrefix' => 'edit_'.$student->id.'_', 'candidateUsers' => $candidateUsersFor($student->user_id)])
          </div>
        </div>
      </div>
    </div>
  @endforeach
@endif

@if ($errors->any() && old('_form'))
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var f = @json(old('_form'));
    var id = f === 'add_' ? 'modalTambahSiswa' : (f.startsWith('edit_') ? 'modalEditSiswa' + f.replace('edit_','').replace(/_$/,'') : null);
    if (id && document.getElementById(id)) bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show();
  });
</script>
@endif
@endsection
