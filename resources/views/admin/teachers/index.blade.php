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
          <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Guru</a>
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
                  <a href="{{ route('admin.teachers.edit', $teacher) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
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
@endsection
