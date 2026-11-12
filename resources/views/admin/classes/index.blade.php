@extends('layouts.app')

@section('title', 'Data Kelas')

@section('content')
<div class="pagetitle">
  <h1>Data Kelas</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Data Kelas</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Daftar Kelas</h5>
        @if (auth()->user()->hasRole('admin'))
          <a href="{{ route('admin.classes.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Kelas</a>
        @endif
      </div>

      <table class="table table-hover align-middle datatable">
        <thead>
          <tr>
            <th>Nama Kelas</th>
            <th>Tingkat</th>
            <th>Tahun Ajaran</th>
            <th>Wali Kelas</th>
            <th>Jumlah Siswa</th>
            @if (auth()->user()->hasRole('admin')) <th class="text-end">Aksi</th> @endif
          </tr>
        </thead>
        <tbody>
          @forelse ($classes as $kelas)
            <tr>
              <td>{{ $kelas->name }}</td>
              <td>{{ $kelas->grade }}</td>
              <td>{{ $kelas->academic_year }}</td>
              <td>{{ $kelas->homeroomTeacher?->name ?? '-' }}</td>
              <td>{{ $kelas->students_count }}</td>
              @if (auth()->user()->hasRole('admin'))
                <td class="text-end">
                  <a href="{{ route('admin.classes.edit', $kelas) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                  <form method="POST" action="{{ route('admin.classes.destroy', $kelas) }}" class="d-inline" onsubmit="return confirm('Hapus kelas ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted">Belum ada data kelas.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection
