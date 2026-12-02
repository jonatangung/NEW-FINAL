@extends('layouts.app')

@section('title', 'Data Guru')

@section('content')
<div class="pagetitle">
  <h1>Data Guru</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Data Guru</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Daftar Guru</h5>
        @if (auth()->user()->hasRole('admin'))
          <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahGuru"><i class="bi bi-plus-lg"></i> Tambah Guru</button>
        @endif
      </div>

      <table class="table table-hover align-middle datatable">
        <thead>
          <tr>
            <th>NIP</th>
            <th>Nama</th>
            <th>Username</th>
            <th>Jabatan</th>
            <th>Wali Kelas</th>
            @if (auth()->user()->hasRole('admin')) <th class="text-end">Aksi</th> @endif
          </tr>
        </thead>
        <tbody>
          @forelse ($teachers as $teacher)
            <tr>
              <td>{{ $teacher->nip }}</td>
              <td>{{ $teacher->name }}</td>
              <td>{{ $teacher->user?->username ?? '-' }}</td>
              <td>{{ $teacher->jabatanGuru->pluck('nama')->implode(', ') ?: '-' }}</td>
              <td>{{ $teacher->homeroomClasses->pluck('name')->implode(', ') ?: '-' }}</td>
              @if (auth()->user()->hasRole('admin'))
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditGuru{{ $teacher->id }}"><i class="bi bi-pencil"></i></button>
                  <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="d-inline" onsubmit="return confirm('Hapus data guru ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted">Belum ada data guru.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>

@if (auth()->user()->hasRole('admin'))
  <div class="modal fade" id="modalTambahGuru" tabindex="-1" aria-labelledby="modalTambahGuruLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title" id="modalTambahGuruLabel"><i class="bi bi-person-badge text-primary me-2"></i>Tambah Guru</h5>
            <p class="modal-subtitle">Isi data guru baru di bawah ini.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          @include('admin.teachers._form', ['teacher' => new \App\Models\Teacher, 'inModal' => true, 'idPrefix' => 'add_', 'jabatanNonaktifTerpilih' => collect()])
        </div>
      </div>
    </div>
  </div>

  @foreach ($teachers as $teacher)
    <div class="modal fade" id="modalEditGuru{{ $teacher->id }}" tabindex="-1" aria-labelledby="modalEditGuruLabel{{ $teacher->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <h5 class="modal-title" id="modalEditGuruLabel{{ $teacher->id }}"><i class="bi bi-person-badge text-primary me-2"></i>Edit Guru</h5>
              <p class="modal-subtitle">Ubah data guru di bawah ini.</p>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @include('admin.teachers._form', ['teacher' => $teacher, 'inModal' => true, 'idPrefix' => 'edit_'.$teacher->id.'_', 'candidateUsers' => $candidateUsersFor($teacher->user_id), 'jabatanNonaktifTerpilih' => $teacher->jabatanGuru->where('aktif', false)])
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
    var id = f === 'add_' ? 'modalTambahGuru' : (f.startsWith('edit_') ? 'modalEditGuru' + f.replace('edit_','').replace(/_$/,'') : null);
    if (id && document.getElementById(id)) bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show();
  });
</script>
@endif
@endsection
