<form method="POST" action="{{ $teacher->exists ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}" class="row g-3">
  @csrf
  @if ($teacher->exists) @method('PUT') @endif

  <div class="col-12">
    <label for="user_id" class="form-label">Akun Pengguna (role guru)</label>
    <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
      <option value="">-- Pilih akun --</option>
      @foreach ($candidateUsers as $id => $name)
        <option value="{{ $id }}" @selected(old('user_id', $teacher->user_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="nip" class="form-label">NIP</label>
    <input type="text" name="nip" id="nip" class="form-control @error('nip') is-invalid @enderror" value="{{ old('nip', $teacher->nip) }}" required>
    @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">Nama guru mengikuti nama pada akun pengguna terpilih.</div>
  </div>

  <div class="col-12">
    <?php
      $jabatanError = $errors->has('jabatan_id') || $errors->has('jabatan_ids.*');
      $jabatanTerpilih = old('jabatan_id', $teacher->jabatanGuru->where('aktif', true)->pluck('id')->first());
    ?>
    <label for="jabatan_ids" class="form-label">Jabatan Guru</label>
    <select name="jabatan_id" id="jabatan_ids" class="form-select <?php if ($jabatanError) { ?>is-invalid<?php } ?>">
      <option value="">-- Pilih jabatan --</option>
      @foreach ($jabatanAktif as $jabatan)
        <option value="{{ $jabatan->id }}" <?php if ($jabatanTerpilih == $jabatan->id) { ?>selected<?php } ?>>{{ $jabatan->nama }}</option>
      @endforeach
    </select>
    <div class="form-text">Pilih salah satu jabatan guru.</div>
    <?php if ($jabatanError) { ?>
      <div class="invalid-feedback d-block"><?php echo e($errors->first('jabatan_id') ?: $errors->first('jabatan_ids.*')); ?></div>
    <?php } ?>
    <?php if ($jabatanNonaktifTerpilih->isNotEmpty()) { ?>
      <div class="form-text text-warning">
        Jabatan nonaktif yang sudah ditetapkan tetap terhubung:
        {{ $jabatanNonaktifTerpilih->pluck('nama')->implode(', ') }}.
      </div>
    <?php } ?>
  </div>

  <div class="col-12 d-flex flex-wrap gap-2 pt-1">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
    @if ($inModal ?? false)
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    @else
      <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary">Batal</a>
    @endif
  </div>
</form>
