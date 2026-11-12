@if ($pengajuan->isEmpty())
  <p class="text-muted text-center py-4 mb-0">Anda belum pernah mengajukan izin atau sakit.</p>
@else
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead>
        <tr><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        @foreach ($pengajuan as $item)
          <tr>
            <td class="text-capitalize">{{ $item->type }}</td>
            <td class="text-nowrap">
              {{ $item->date_from->translatedFormat('d/m/Y') }}
              @if ($item->date_to->toDateString() !== $item->date_from->toDateString()) — {{ $item->date_to->translatedFormat('d/m/Y') }} @endif
            </td>
            <td class="text-truncate" style="max-width: 200px">{{ $item->reason }}</td>
            <td><x-status-badge :status="$item->status" /></td>
            <td class="text-muted small">{{ $item->review_note ?? '-' }}</td>
            <td class="text-nowrap">
              @if ($item->attachment)
                <a href="{{ route('siswa.leave-requests.attachment', $item->id) }}" target="_blank">Lampiran</a>
              @endif
              @if ($item->status == 'pending')
                <form method="POST" action="{{ route('siswa.leave-requests.destroy', $item->id) }}" class="d-inline" onsubmit="return confirm('Batalkan pengajuan ini?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger">Batal</button>
                </form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
