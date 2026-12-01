@php
  $days = $matrix['days'] ?? [];
  $rows = $matrix['rows'] ?? [];
  $totals = $matrix['totals'] ?? [];
  $dateTotals = $matrix['date_totals'] ?? [];
@endphp

<div class="matrix-wrap mb-3">
  <div class="table-responsive matrix-scroll">
    <table class="table table-bordered table-sm align-middle matrix-table mb-0">
      <thead>
        <tr class="text-center align-middle">
          <th rowspan="2" class="sticky-col sticky-no">No</th>
          <th rowspan="2" class="sticky-col sticky-nis">NISN</th>
          <th rowspan="2" class="sticky-col sticky-name">Nama Siswa</th>
          <th rowspan="2" class="sticky-col sticky-kelas">Kelas</th>
          <th colspan="{{ count($days) }}" class="text-center">Tanggal</th>
          <th colspan="4" class="text-center">Keterangan</th>
          <th rowspan="2" class="text-center">Scan Wajah</th>
          <th rowspan="2" class="text-center">Persentase (%)</th>
        </tr>
        <tr class="text-center align-middle">
          @foreach ($days as $d)
            <th class="date-col {{ ($d['is_weekend'] || $d['is_holiday']) ? 'bg-offday' : '' }}" title="{{ $d['date'] }}{{ $d['is_holiday'] ? ' - '.$d['holiday_name'] : '' }}">
              <div class="date-num">{{ $d['day'] }}</div>
              <div class="date-day">{{ $d['day_name'] }}</div>
            </th>
          @endforeach
          <th>S</th><th>I</th><th>A</th><th>T</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($rows as $i => $r)
          <tr>
            <td class="sticky-col sticky-no text-center">{{ $i + 1 }}</td>
            <td class="sticky-col sticky-nis text-nowrap">{{ $r['nis'] }}</td>
            <td class="sticky-col sticky-name text-nowrap">{{ $r['name'] }}</td>
            <td class="sticky-col sticky-kelas text-nowrap">{{ $r['kelas'] }}</td>
            @foreach ($days as $d)
              @php $cell = $r['cells'][$d['date']] ?? ['label' => '-', 'title' => '', 'code' => '-', 'is_weekend' => false, 'is_holiday' => false]; @endphp
              <td class="text-center cell-status {{ ($d['is_weekend'] || $d['is_holiday']) ? 'bg-offday' : '' }}" title="{{ $cell['title'] }}">
                @if ($cell['code'] === 'H')
                  <span class="text-success fw-bold">✓</span>
                @elseif ($cell['code'] === 'T')
                  <span class="badge bg-warning text-dark">✓T</span>
                @elseif ($cell['code'] === 'M')
                  <span class="badge bg-secondary" title="{{ $cell['title'] }}">A*</span>
                @elseif ($cell['code'] === 'S')
                  <span class="badge bg-info text-dark">S</span>
                @elseif ($cell['code'] === 'I')
                  <span class="badge bg-primary">I</span>
                @elseif ($cell['code'] === 'A')
                  <span class="badge bg-danger">A</span>
                @else
                  <span class="text-muted">-</span>
                @endif
              </td>
            @endforeach
            <td class="text-center">{{ $r['sakit'] }}</td>
            <td class="text-center">{{ $r['izin'] }}</td>
            <td class="text-center">{{ $r['alpha'] }}</td>
            <td class="text-center">{{ $r['terlambat'] }}</td>
            <td class="text-center">{{ $r['scan_wajah'] }}</td>
            <td class="text-center fw-semibold">
              @if ($r['persen'] === null)
                -
              @else
                @php $badge = $r['persen'] >= 90 ? 'success' : ($r['persen'] >= 75 ? 'warning' : 'danger'); @endphp
                <span class="badge bg-{{ $badge }}">{{ number_format($r['persen'], 2) }}%</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="{{ 10 + count($days) }}" class="text-center text-muted py-4">Tidak ada data.</td></tr>
        @endforelse
      </tbody>
      @if (count($rows) > 0)
      <tfoot>
        <tr class="fw-bold table-light">
          <td class="sticky-col sticky-no text-center" colspan="4">Jumlah</td>
          @foreach ($days as $d)
            <td class="text-center {{ ($d['is_weekend'] || $d['is_holiday']) ? 'bg-offday' : '' }}">{{ $dateTotals[$d['date']] ?? 0 }}</td>
          @endforeach
          <td class="text-center">{{ $totals['sakit'] ?? 0 }}</td>
          <td class="text-center">{{ $totals['izin'] ?? 0 }}</td>
          <td class="text-center">{{ $totals['alpha'] ?? 0 }}</td>
          <td class="text-center">{{ $totals['terlambat'] ?? 0 }}</td>
          <td class="text-center">{{ $totals['scan_wajah'] ?? 0 }}</td>
          <td class="text-center">{{ ($totals['persen'] ?? null) === null ? '-' : number_format($totals['persen'], 2).'%' }}</td>
        </tr>
      </tfoot>
      @endif
    </table>
  </div>
</div>
<div class="small text-muted">
  <strong>Legenda:</strong>
  <span class="ms-2 text-success fw-bold">✓</span> Hadir (scan wajah)
  <span class="ms-2 badge bg-warning text-dark">✓T</span> Terlambat (scan wajah, tetap dihitung hadir)
  <span class="ms-2 badge bg-secondary">A*</span> Hadir manual, scan wajah tidak valid (tidak dihitung hadir, bukan Alpha)
  <span class="ms-2 badge bg-info text-dark">S</span> Sakit
  <span class="ms-2 badge bg-primary">I</span> Izin
  <span class="ms-2 badge bg-danger">A</span> Alpha
  <span class="ms-2 text-muted">-</span> Libur/akhir pekan/belum efektif
</div>
@if (($totals['manual_invalid'] ?? 0) > 0)
  <div class="small text-muted mt-1">Catatan: {{ $totals['manual_invalid'] }} kejadian hadir/terlambat manual tanpa scan wajah valid ditandai <span class="badge bg-secondary">A*</span> dan tidak dihitung dalam persentase hadir.</div>
@endif