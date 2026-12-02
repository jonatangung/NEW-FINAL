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
          <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahLibur"><i class="bi bi-plus-lg"></i> Tambah Hari Libur</button>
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
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditLibur{{ $holiday->id }}"><i class="bi bi-pencil"></i></button>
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

@if (auth()->user()->hasRole('admin'))
  <div class="modal fade" id="modalTambahLibur" tabindex="-1" aria-labelledby="modalTambahLiburLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title" id="modalTambahLiburLabel"><i class="bi bi-calendar-event text-primary me-2"></i>Tambah Hari Libur</h5>
            <p class="modal-subtitle">Isi data hari libur baru di bawah ini.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          @include('admin.holidays._form', ['holiday' => new \App\Models\Holiday, 'inModal' => true, 'idPrefix' => 'add_'])
        </div>
      </div>
    </div>
  </div>

  @foreach ($holidays as $holiday)
    <div class="modal fade" id="modalEditLibur{{ $holiday->id }}" tabindex="-1" aria-labelledby="modalEditLiburLabel{{ $holiday->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <h5 class="modal-title" id="modalEditLiburLabel{{ $holiday->id }}"><i class="bi bi-calendar-event text-primary me-2"></i>Edit Hari Libur</h5>
              <p class="modal-subtitle">Ubah data hari libur di bawah ini.</p>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @include('admin.holidays._form', ['holiday' => $holiday, 'inModal' => true, 'idPrefix' => 'edit_'.$holiday->id.'_'])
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
    var id = f === 'add_' ? 'modalTambahLibur' : (f.startsWith('edit_') ? 'modalEditLibur' + f.replace('edit_','').replace(/_$/,'') : null);
    if (id && document.getElementById(id)) bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show();
  });
</script>
@endif
@endsection
