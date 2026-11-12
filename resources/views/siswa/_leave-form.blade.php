<form method="POST" action="{{ route('siswa.leave-requests.store') }}" enctype="multipart/form-data">
  @csrf

  <div class="row g-3">
    <div class="col-md-4">
      <label for="type" class="form-label">Jenis</label>
      <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
        <option value="izin" @selected(old('type') === 'izin')>Izin</option>
        <option value="sakit" @selected(old('type') === 'sakit')>Sakit</option>
      </select>
      @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
      <label for="date_from" class="form-label">Tanggal mulai</label>
      <input type="date" name="date_from" id="date_from" value="{{ old('date_from') }}"
        class="form-control @error('date_from') is-invalid @enderror" required>
      @error('date_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
      <label for="date_to" class="form-label">Tanggal selesai</label>
      <input type="date" name="date_to" id="date_to" value="{{ old('date_to') }}"
        class="form-control @error('date_to') is-invalid @enderror" required>
      @error('date_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
      <label for="reason" class="form-label">Alasan</label>
      <textarea name="reason" id="reason" rows="3" maxlength="500" required
        class="form-control @error('reason') is-invalid @enderror"
        placeholder="Tuliskan alasan izin atau sakit">{{ old('reason') }}</textarea>
      @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
      <label for="attachment" class="form-label">Lampiran (opsional)</label>
      <input type="file" name="attachment" id="attachment" accept="image/jpeg,image/png,application/pdf"
        class="form-control @error('attachment') is-invalid @enderror">
      @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <div class="form-text">JPG, PNG, atau PDF. Maks 2 MB.</div>
    </div>
  </div>

  <div class="text-end mt-3">
    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i> Kirim Pengajuan</button>
  </div>
</form>
