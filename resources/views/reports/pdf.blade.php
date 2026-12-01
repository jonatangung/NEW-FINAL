<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>{{ $judul }}</title>
  <style>
    @page { margin: 14px 16px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; }
    h1 { font-size: 14px; color: #111827; margin: 0 0 4px; }
    .meta { color: #6b7280; font-size: 8px; margin-bottom: 8px; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th, td { border: 1px solid #d1d5db; padding: 2px 1px; text-align: center; vertical-align: middle; word-wrap: break-word; }
    th { background: #f97316; color: #fff; font-size: 7px; }
    .th-sub { background: #fb923c; font-size: 6.5px; }
    .left { text-align: left; padding-left: 3px; }
    .off { background: #f3f4f6; color: #6b7280; }
    .ok { color: #16a34a; font-weight: 700; }
    .late { color: #b45309; font-weight: 700; font-size: 6.5px; }
    .s { color: #0284c7; font-weight: 700; }
    .i { color: #4f46e5; font-weight: 700; }
    .a { color: #dc2626; font-weight: 700; }
    .foot { background: #fff7ed; font-weight: 700; }
    .legend { margin-top: 6px; font-size: 7px; color: #374151; }
    .footer { margin-top: 6px; font-size: 7px; color: #6b7280; text-align: center; }
  </style>
</head>
<body>
  @php
    $days = $matrix['days'] ?? [];
    $rows = $matrix['rows'] ?? [];
    $totals = $matrix['totals'] ?? [];
    $dateTotals = $matrix['date_totals'] ?? [];
  @endphp
  <h1>{{ $judul }}</h1>
  <div class="meta">
    Periode: {{ $periode }} &nbsp;|&nbsp; Hari efektif: {{ $matrix['hari_efektif'] ?? 0 }}
    @if (($subtitle ?? '') !== '') &nbsp;|&nbsp; {{ $subtitle }} @endif
    &nbsp;|&nbsp; Total siswa: {{ count($rows) }}
    &nbsp;|&nbsp; Rata-rata hadir: {{ ($totals['persen'] ?? null) === null ? '-' : number_format($totals['persen'], 2).'%' }}
    &nbsp;|&nbsp; Dicetak: {{ now()->translatedFormat('d F Y H:i') }}
  </div>

  <table>
    <thead>
      <tr>
        <th rowspan="2" style="width:18px">No</th>
        <th rowspan="2" style="width:52px">NISN</th>
        <th rowspan="2" style="width:90px">Nama Siswa</th>
        <th rowspan="2" style="width:38px">Kelas</th>
        <th colspan="{{ count($days) }}">Tanggal</th>
        <th colspan="4">Keterangan</th>
        <th rowspan="2" style="width:28px">Scan</th>
        <th rowspan="2" style="width:32px">%</th>
      </tr>
      <tr>
        @foreach ($days as $d)
          <th class="th-sub {{ ($d['is_weekend'] || $d['is_holiday']) ? 'off' : '' }}" style="width:14px">{{ $d['day'] }}<br><span style="font-size:5px">{{ $d['day_name'] }}</span></th>
        @endforeach
        <th class="th-sub" style="width:14px">S</th>
        <th class="th-sub" style="width:14px">I</th>
        <th class="th-sub" style="width:14px">A</th>
        <th class="th-sub" style="width:14px">T</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($rows as $idx => $r)
        <tr>
          <td>{{ $idx + 1 }}</td>
          <td>{{ $r['nis'] }}</td>
          <td class="left">{{ $r['name'] }}</td>
          <td>{{ $r['kelas'] }}</td>
          @foreach ($days as $d)
            @php $cell = $r['cells'][$d['date']] ?? ['label' => '-', 'code' => '-']; @endphp
            <td class="{{ ($d['is_weekend'] || $d['is_holiday']) ? 'off' : '' }}">
              @if ($cell['code'] === 'H')<span class="ok">✓</span>
              @elseif ($cell['code'] === 'T')<span class="late">✓T</span>
              @elseif ($cell['code'] === 'M')<span style="color:#6b7280;font-weight:700;">A*</span>
              @elseif ($cell['code'] === 'S')<span class="s">S</span>
              @elseif ($cell['code'] === 'I')<span class="i">I</span>
              @elseif ($cell['code'] === 'A')<span class="a">A</span>
              @else -
              @endif
            </td>
          @endforeach
          <td>{{ $r['sakit'] }}</td>
          <td>{{ $r['izin'] }}</td>
          <td>{{ $r['alpha'] }}</td>
          <td>{{ $r['terlambat'] }}</td>
          <td>{{ $r['scan_wajah'] }}</td>
          <td>{{ $r['persen'] === null ? '-' : number_format($r['persen'], 1).'%' }}</td>
        </tr>
      @empty
        <tr><td colspan="{{ 10 + count($days) }}">Tidak ada data siswa.</td></tr>
      @endforelse
      @if (count($rows) > 0)
        <tr class="foot">
          <td colspan="4">Jumlah</td>
          @foreach ($days as $d)
            <td class="{{ ($d['is_weekend'] || $d['is_holiday']) ? 'off' : '' }}">{{ $dateTotals[$d['date']] ?? 0 }}</td>
          @endforeach
          <td>{{ $totals['sakit'] ?? 0 }}</td>
          <td>{{ $totals['izin'] ?? 0 }}</td>
          <td>{{ $totals['alpha'] ?? 0 }}</td>
          <td>{{ $totals['terlambat'] ?? 0 }}</td>
          <td>{{ $totals['scan_wajah'] ?? 0 }}</td>
          <td>{{ ($totals['persen'] ?? null) === null ? '-' : number_format($totals['persen'], 1).'%' }}</td>
        </tr>
      @endif
    </tbody>
  </table>

  <div class="legend"><strong>Legenda:</strong> ✓ Hadir (scan wajah) | ✓T Terlambat (scan wajah, dihitung hadir) | A* Hadir manual, scan wajah tidak valid (tidak dihitung hadir) | S Sakit | I Izin | A Alpha | - Libur/akhir pekan/belum efektif</div>
  <div class="footer">{{ config('app.name') }} - Laporan ini digenerate otomatis dari sistem absensi.</div>
</body>
</html>
