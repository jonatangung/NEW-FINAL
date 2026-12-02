@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="pagetitle">
  <h1>Pengguna</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Pengguna</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Daftar Pengguna</h5>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahUser"><i class="bi bi-plus-lg"></i> Tambah Pengguna</button>
      </div>

      <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
          <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / username...">
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-search"></i> Cari</button>
          <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
        </div>
      </form>

      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Username</th>
            <th>Role</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($users as $user)
            <tr>
              <td>{{ $user->name }}</td>
              <td>{{ $user->username }}</td>
              <td><span class="badge bg-primary">{{ $user->roleLabel() }}</span></td>
              <td>
                @if ($user->is_active)
                  <span class="badge bg-success">Aktif</span>
                @else
                  <span class="badge bg-secondary">Nonaktif</span>
                @endif
                @if ($user->is_online)
                  <span class="badge bg-info text-dark">Online</span>
                @else
                  <span class="badge bg-light text-dark border">Offline</span>
                @endif
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditUser{{ $user->id }}"><i class="bi bi-pencil"></i></button>
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted">Belum ada data pengguna.</td></tr>
          @endforelse
        </tbody>
      </table>

      {{ $users->links() }}
    </div>
  </div>
</section>

<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-labelledby="modalTambahUserLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="modalTambahUserLabel"><i class="bi bi-person-plus text-primary me-2"></i>Tambah Pengguna</h5>
          <p class="modal-subtitle">Isi data pengguna baru di bawah ini.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        @include('admin.users._form', ['user' => new \App\Models\User, 'inModal' => true, 'idPrefix' => 'add_'])
      </div>
    </div>
  </div>
</div>

@foreach ($users as $user)
  <div class="modal fade" id="modalEditUser{{ $user->id }}" tabindex="-1" aria-labelledby="modalEditUserLabel{{ $user->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title" id="modalEditUserLabel{{ $user->id }}"><i class="bi bi-person-plus text-primary me-2"></i>Edit Pengguna</h5>
            <p class="modal-subtitle">Ubah data pengguna di bawah ini.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          @include('admin.users._form', ['user' => $user, 'inModal' => true, 'idPrefix' => 'edit_'.$user->id.'_'])
        </div>
      </div>
    </div>
  </div>
@endforeach

@if ($errors->any() && old('_form'))
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var f = @json(old('_form'));
    var id = f === 'add_' ? 'modalTambahUser' : (f.startsWith('edit_') ? 'modalEditUser' + f.replace('edit_','').replace(/_$/,'') : null);
    if (id && document.getElementById(id)) bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show();
  });
</script>
@endif
@endsection
