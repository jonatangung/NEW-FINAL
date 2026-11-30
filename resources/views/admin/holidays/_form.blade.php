<form method="POST" action="{{ $holiday->exists ? route('admin.holidays.update', $holiday) : route('admin.holidays.store') }}" class="row g-3">
  @csrf
  @if ($holiday->exists) @method('PUT') @endif

  <div class="col-md-4">
    <label for="date" class="form-label">Tanggal</label>
    <input type="date" name="date" id="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date', $holiday->exists ? $holiday->date->format('Y-m-d') : '') }}" required>
    @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-8">
    <label for="description" class="form-label">Keterangan</label>
    <input type="text" name="description" id="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $holiday->description) }}" required>
    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12 d-flex flex-wrap gap-2 pt-1">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
    @if ($inModal ?? false)
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    @else
      <a href="{{ route('admin.holidays.index') }}" class="btn btn-outline-secondary">Batal</a>
    @endif
  </div>
</form>
