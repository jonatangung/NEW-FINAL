@extends('layouts.app')

@section('title', 'Daftar Wajah')

@section('content')
<div class="pagetitle">
  <h1>Daftar Wajah</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Pendaftaran Wajah Siswa</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Pilih Kelas</h5>

      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label for="class_id" class="form-label">Kelas</label>
          <select name="class_id" id="class_id" class="form-select">
            <option value="">— Pilih kelas —</option>
            @foreach ($daftarKelas as $k)
              <option value="{{ $k->id }}" @selected(request('class_id') == $k->id)>{{ $k->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Tampilkan Siswa</button>
          <a href="{{ route('admin.face-enrollment.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset</a>
        </div>
      </form>

      <p class="text-muted small mb-0 mt-3">
        Yang disimpan hanya angka descriptor wajah (128 angka per sampel), <strong>bukan foto</strong>.
        Butuh 3–5 sampel per siswa agar verifikasi 1:1 di Scan Station akurat.
      </p>
    </div>
  </div>

  @if (! $kelas)
    <div class="card">
      <div class="card-body text-center py-5">
        <i class="bi bi-person-bounding-box display-3 text-muted"></i>
        <h5 class="card-title mt-3">Pilih kelas terlebih dahulu</h5>
        <p class="text-muted mb-0">Daftar siswa dan status wajahnya akan muncul di sini.</p>
      </div>
    </div>
  @else
    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Siswa Kelas {{ $kelas->name }}</h5>

        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>NIS</th>
                <th>Nama</th>
                <th>Status Wajah</th>
                <th>Sampel</th>
                <th>Terdaftar Pada</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($siswa as $s)
                @php
                  $jumlah = $s->face_samples_count;
                  $terdaftar = $jumlah >= 3;
                @endphp
                <tr>
                  <td>{{ $s->nis }}</td>
                  <td>{{ $s->name }}</td>
                  <td>
                    @if ($terdaftar)
                      <span class="badge bg-success">Sudah</span>
                    @else
                      <span class="badge bg-secondary">Belum</span>
                    @endif
                  </td>
                  <td>{{ $jumlah }}</td>
                  <td class="text-nowrap">
                    {{ $s->face_enrolled_at ? $s->face_enrolled_at->translatedFormat('d M Y H:i') : '—' }}
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="{{ route('admin.face-enrollment.edit', $s) }}" class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-camera me-1"></i> {{ $terdaftar ? 'Ulangi' : 'Daftarkan' }}
                    </a>

                    @if ($terdaftar)
                      <form method="POST" action="{{ route('admin.face-enrollment.destroy', $s) }}" class="d-inline"
                        onsubmit="return confirm('Hapus data wajah siswa ini? Siswa tidak bisa absen dengan wajah sampai didaftarkan ulang.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Hapus</button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted">Tidak ada siswa di kelas {{ $kelas->name }}.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif
</section>
@endsection