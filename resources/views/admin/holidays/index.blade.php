@extends('layouts.app')

@section('title', 'Hari Libur')

@section('content')
<div class="pagetitle">
  <h1>Hari Libur</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Hari Libur</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Daftar Hari Libur</h5>
        @if (auth()->user()->hasRole('admin'))
          <a href="{{ route('admin.holidays.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Hari Libur</a>
        @endif
      </div>

      <table class="table table-hover align-middle datatable">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Keterangan</th>
            @if (auth()->user()->hasRole('admin')) <th class="text-end">Aksi</th> @endif
          </tr>
        </thead>
        <tbody>
          @forelse ($holidays as $holiday)
            <tr>
              <td>{{ $holiday->date->translatedFormat('l, d F Y') }}</td>
              <td>{{ $holiday->description }}</td>
              @if (auth()->user()->hasRole('admin'))
                <td class="text-end">
                  <a href="{{ route('admin.holidays.edit', $holiday) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                  <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}" class="d-inline" onsubmit="return confirm('Hapus hari libur ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="3" class="text-center text-muted">Belum ada data hari libur.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection
