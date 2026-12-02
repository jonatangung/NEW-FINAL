@extends('layouts.app')

@section('title', 'Kelola Jabatan Guru')

@section('content')
<div class="pagetitle">
  <h1>Kelola Jabatan Guru</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.teachers.index') }}">Data Guru</a></li>
      <li class="breadcrumb-item active">Kelola Jabatan</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Daftar Jabatan</h5>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahJabatan">
          <i class="bi bi-plus-lg"></i> Tambah Jabatan
        </button>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Nama</th>
              <th>Kode</th>
              <th>Level Akses</th>
              <th>Status</th>
              <th>Guru</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($jabatan as $jabatanGuru)
              <tr>
                <td>{{ $jabatanGuru->nama }}</td>
                <td><code>{{ $jabatanGuru->kode }}</code></td>
                <td>{{ str_replace('_', ' ', $jabatanGuru->level_akses) }}</td>
                <td>
                  <span class="badge bg-{{ $jabatanGuru->aktif ? 'success' : 'secondary' }}">
                    {{ $jabatanGuru->aktif ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td>{{ $jabatanGuru->teachers_count }}</td>
                <td class="text-end text-nowrap">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditJabatan{{ $jabatanGuru->id }}" aria-label="Ubah jabatan">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="POST" action="{{ route('admin.jabatan-guru.toggle', $jabatanGuru) }}" class="d-inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-outline-warning">
                      {{ $jabatanGuru->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                  </form>
                  <form method="POST" action="{{ route('admin.jabatan-guru.destroy', $jabatanGuru) }}" class="d-inline"
                    @if ($jabatanGuru->teachers_count > 0) onsubmit="return confirm('Jabatan ini masih digunakan. Nonaktifkan jabatan sebagai gantinya?')" @else onsubmit="return confirm('Hapus jabatan ini?')" @endif>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($jabatanGuru->teachers_count > 0)>
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted">Belum ada jabatan guru.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{ $jabatan->links() }}
    </div>
  </div>
</section>

<div class="modal fade" id="modalTambahJabatan" tabindex="-1" aria-labelledby="modalTambahJabatanLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="modalTambahJabatanLabel"><i class="bi bi-person-badge text-primary me-2"></i>Tambah Jabatan Guru</h5>
          <p class="modal-subtitle">Isi data jabatan baru di bawah ini.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        @include('admin.jabatan-guru._form', ['jabatanGuru' => new \App\Models\JabatanGuru, 'inModal' => true, 'idPrefix' => 'add_', 'levels' => $levels])
      </div>
    </div>
  </div>
</div>

@foreach ($jabatan as $jabatanGuru)
  <div class="modal fade" id="modalEditJabatan{{ $jabatanGuru->id }}" tabindex="-1" aria-labelledby="modalEditJabatanLabel{{ $jabatanGuru->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title" id="modalEditJabatanLabel{{ $jabatanGuru->id }}"><i class="bi bi-person-badge text-primary me-2"></i>Edit Jabatan Guru</h5>
            <p class="modal-subtitle">Ubah data jabatan di bawah ini.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          @include('admin.jabatan-guru._form', ['jabatanGuru' => $jabatanGuru, 'inModal' => true, 'idPrefix' => 'edit_'.$jabatanGuru->id.'_', 'levels' => $levels])
        </div>
      </div>
    </div>
  </div>
@endforeach

@if ($errors->any() && old('_form'))
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var f = @json(old('_form'));
    var id = f === 'add_' ? 'modalTambahJabatan' : (f.startsWith('edit_') ? 'modalEditJabatan' + f.replace('edit_','').replace(/_$/,'') : null);
    if (id && document.getElementById(id)) bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show();
  });
</script>
@endif
@endsection
