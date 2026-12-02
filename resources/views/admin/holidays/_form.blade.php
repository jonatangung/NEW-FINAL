@php
  $prefix = $idPrefix ?? ($holiday->exists ? 'edit_'.$holiday->id.'_' : 'add_');
  $active = old('_form') === $prefix;
@endphp
<form method="POST" action="{{ $holiday->exists ? route('admin.holidays.update', $holiday) : route('admin.holidays.store') }}" class="row g-3">
  @csrf
  @if ($holiday->exists) @method('PUT') @endif
  <input type="hidden" name="_form" value="{{ $prefix }}">

  <div class="col-md-4">
    <label for="{{ $prefix }}date" class="form-label">Tanggal</label>
    <input type="date" name="date" id="{{ $prefix }}date" class="form-control {{ $active && $errors->has('date') ? 'is-invalid' : '' }}" value="{{ $active ? old('date') : ($holiday->exists ? $holiday->date->format('Y-m-d') : '') }}" required>
    @if ($active && $errors->has('date')) <div class="invalid-feedback">{{ $errors->first('date') }}</div> @endif
  </div>

  <div class="col-md-8">
    <label for="{{ $prefix }}description" class="form-label">Keterangan</label>
    <input type="text" name="description" id="{{ $prefix }}description" class="form-control {{ $active && $errors->has('description') ? 'is-invalid' : '' }}" value="{{ $active ? old('description') : $holiday->description }}" required>
    @if ($active && $errors->has('description')) <div class="invalid-feedback">{{ $errors->first('description') }}</div> @endif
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
