@extends('layouts.app')

@section('title', 'Log Scan')

@section('content')
<div class="pagetitle">
  <h1>Log Scan</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Log Scan</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Log Scan</h5>

      {{-- Filter tanggal & hasil --}}
      <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
          <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
          <select name="result" class="form-select form-select-sm">
            <option value="">Semua hasil</option>
            @foreach ($results as $nilai => $label)
              <option value="{{ $nilai }}" @selected(request('result') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-search"></i> Filter</button>
          <a href="{{ route('admin.attendance-logs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>NIS / Input</th>
              <th>Siswa</th>
              <th>Hasil</th>
              <th class="text-end">Skor Wajah</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($logs as $log)
              <tr>
                <td>{{ $log->created_at?->translatedFormat('d/m/Y H:i:s') }}</td>
                <td><code>{{ $log->scan_input }}</code></td>
                <td>{{ $log->student?->name ?? '—' }}</td>
                <td>
                  @if ($log->result === 'success')
                    <span class="badge bg-success">{{ $log->resultLabel() }}</span>
                  @elseif (in_array($log->result, ['duplicate', 'out_of_time']))
                    <span class="badge bg-warning text-dark">{{ $log->resultLabel() }}</span>
                  @else
                    <span class="badge bg-danger">{{ $log->resultLabel() }}</span>
                  @endif
                </td>
                <td class="text-end">{{ $log->face_score ?? '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted">Belum ada log scan.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{ $logs->links() }}
    </div>
  </div>
</section>
@endsection