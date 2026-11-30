@extends('layouts.app')

@section('title', 'Izin / Sakit Kelas')

@section('content')
<div class="pagetitle">
  <h1>Izin / Sakit Kelas {{ $kelas->name }}</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('guru.dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Izin / Sakit Kelas</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Daftar Pengajuan Pending</h5>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Jenis</th>
              <th>Tanggal</th>
              <th>Siswa</th>
              <th>Kelas</th>
              <th>Alasan</th>
              <th>Status</th>
              <th>Catatan</th>
              <th>Lampiran</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($pengajuan as $item)
              <tr>
                <td class="text-capitalize">{{ $item->type }}</td>
                <td class="text-nowrap">
                  {{ $item->date_from->translatedFormat('d/m/Y') }}
                  @if ($item->date_to->toDateString() !== $item->date_from->toDateString()) — {{ $item->date_to->translatedFormat('d/m/Y') }} @endif
                </td>
                <td>{{ $item->student->name }}</td>
                <td>{{ $item->student->kelas ? $item->student->kelas->name : '-' }}</td>
                <td class="text-truncate" style="max-width: 220px">{{ $item->reason }}</td>
                <td><x-status-badge :status="$item->status" /></td>
                <td class="text-muted small">{{ $item->review_note ?? '-' }}</td>
                <td>
                  @if ($item->attachment)
                    <a href="{{ route('guru.izin-sakit.attachment', $item->id) }}" target="_blank">Lihat</a>
                  @else
                    -
                  @endif
                </td>
                <td>
                  @if ($item->status == 'pending')
                    <form method="POST" action="{{ route('guru.leave-requests.setujui', $item->id) }}" class="d-flex align-items-center gap-1">
                      @csrf
                      @method('POST')
                      <input type="text" name="review_note" class="form-control form-control-sm" style="width: 180px" required minlength="5" placeholder="Catatan wajib (min 5)">
                      <button type="submit" class="btn btn-sm btn-success">Setujui</button>
                      <button type="submit" formaction="{{ route('guru.leave-requests.tolak', $item->id) }}" class="btn btn-sm btn-danger">Tolak</button>
                    </form>
                  @elseif ($item->status == 'approved')
                    <span class="badge bg-success">Berhasil</span>
                  @else
                    <span class="badge bg-danger">Ditolak</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="text-center text-muted">Belum ada pengajuan izin/sakit pending.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
@endsection
