@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
<div class="pagetitle">
  <h1>Pengaturan Sistem</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Pengaturan</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card">
    <div class="card-body">
      <form method="POST" action="{{ route('admin.settings.update') }}" class="row g-3">
        @csrf
        @method('PUT')

        <div class="col-md-3">
          <label for="jam_masuk" class="form-label">Jam Masuk</label>
          <input type="time" name="jam_masuk" id="jam_masuk" class="form-control @error('jam_masuk') is-invalid @enderror" value="{{ old('jam_masuk', $settings['jam_masuk']) }}" required>
          @error('jam_masuk') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-3">
          <label for="batas_terlambat" class="form-label">Batas Terlambat</label>
          <input type="time" name="batas_terlambat" id="batas_terlambat" class="form-control @error('batas_terlambat') is-invalid @enderror" value="{{ old('batas_terlambat', $settings['batas_terlambat']) }}" required>
          @error('batas_terlambat') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-3">
          <label for="batas_scan" class="form-label">Batas Scan</label>
          <input type="time" name="batas_scan" id="batas_scan" class="form-control @error('batas_scan') is-invalid @enderror" value="{{ old('batas_scan', $settings['batas_scan']) }}" required>
          @error('batas_scan') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-3">
          <label for="alpha_cutoff_time" class="form-label">Jam Generate Alpha</label>
          <input type="time" name="alpha_cutoff_time" id="alpha_cutoff_time" class="form-control @error('alpha_cutoff_time') is-invalid @enderror" value="{{ old('alpha_cutoff_time', $settings['alpha_cutoff_time']) }}" required>
          @error('alpha_cutoff_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="hari_sekolah" class="form-label">Hari Sekolah (0=Minggu ... 6=Sabtu)</label>
          <input type="text" name="hari_sekolah" id="hari_sekolah" class="form-control @error('hari_sekolah') is-invalid @enderror" value="{{ old('hari_sekolah', $settings['hari_sekolah']) }}" placeholder="1-5" required>
          @error('hari_sekolah') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="face_threshold" class="form-label">Ambang Jarak Wajah (0 - 2)</label>
          <input type="number" step="0.01" min="0" max="2" name="face_threshold" id="face_threshold" class="form-control @error('face_threshold') is-invalid @enderror" value="{{ old('face_threshold', $settings['face_threshold']) }}" required>
          @error('face_threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label for="max_percobaan_wajah" class="form-label">Maks Percobaan Wajah</label>
          <input type="number" min="1" max="10" name="max_percobaan_wajah" id="max_percobaan_wajah" class="form-control @error('max_percobaan_wajah') is-invalid @enderror" value="{{ old('max_percobaan_wajah', $settings['max_percobaan_wajah']) }}" required>
          @error('max_percobaan_wajah') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <div class="form-text">
            Tanggal proses terakhir: <strong>{{ $settings['last_processed_date'] ?? '-' }}</strong> (diisi otomatis oleh job alpha).
          </div>
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
