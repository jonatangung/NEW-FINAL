<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>{{ $judul }}</title>
  <style>
    /* Gaya PDF sederhana & bersih — oranye sebagai aksen */
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #3B2A1E; }
    h1 { font-size: 16px; color: #3B2A1E; margin: 0 0 4px; }
    .meta { color: #8A7466; font-size: 9px; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th {
      background: #F97316; color: #fff; font-size: 9px;
      padding: 6px 5px; text-align: center; border: 1px solid #F3E3D3;
    }
    td { padding: 5px; text-align: center; border: 1px solid #F3E3D3; font-size: 9px; }
    td.kiri { text-align: left; }
    tr:nth-child(even) td { background: #FFF7ED; }
    .footer { margin-top: 10px; font-size: 8px; color: #8A7466; text-align: center; }
  </style>
</head>
<body>
  <h1>{{ $judul }}</h1>
  <div class="meta">
    Periode: {{ $periode }} &nbsp;|&nbsp; Hari efektif: {{ $hariEfektif }}
    @if ($subtitle ?? '') &nbsp;|&nbsp; {{ $subtitle }} @endif
    &nbsp;|&nbsp; Total siswa: {{ count($rows) }}
    @if ($persenTotal !== null) &nbsp;|&nbsp; Persen hadir keseluruhan: {{ $persenTotal }}% @endif
    &nbsp;|&nbsp; Dicetak: {{ now()->translatedFormat('d F Y H:i') }}
  </div>

  <table>
    <thead>
      <tr>
        <th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Tgl Masuk</th>
        <th>Hadir</th><th>Terlambat</th><th>Izin</th><th>Sakit</th>
        <th>Alpha</th><th>Scan Wajah</th><th>Manual</th><th>Persen</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($rows as $i => $r)
        <tr>
          <td>{{ $i + 1 }}</td>
          <td>{{ $r['nis'] }}</td>
          <td class="kiri">{{ $r['name'] }}</td>
          <td>{{ $r['kelas'] }}</td>
          <td>{{ $r['tanggal_masuk'] ?? '-' }}</td>
          <td>{{ $r['hadir'] }}</td>
          <td>{{ $r['terlambat'] }}</td>
          <td>{{ $r['izin'] }}</td>
          <td>{{ $r['sakit'] }}</td>
          <td>{{ $r['alpha'] }}</td>
          <td>{{ $r['scan_wajah'] }}</td>
          <td>{{ $r['manual'] }}</td>
          <td>{{ $r['persen'] === null ? '-' : $r['persen'].'%' }}</td>
        </tr>
      @empty
        <tr><td colspan="13">Tidak ada data siswa.</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="footer">{{ config('app.name') }} — Laporan ini digenerate otomatis dari sistem absensi.</div>
</body>
</html>
