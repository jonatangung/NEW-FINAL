<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    // Laporan persentase kehadiran (siswa, hanya miliknya)
    public function index(Request $request)
    {
        $user = $request->user();
        $student = $user->student;
        if (! $student) {
            abort(403, 'Akun Anda belum terhubung ke data siswa.');
        }

        $service = new ReportService;

        [$from, $to, $mode] = $this->periode($request);
        $bulan = $request->input('bulan', date('Y-m'));
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');

        $hariEfektif = $service->hariEfektif($from, $to);
        $endEff = $service->effectiveEnd($to);

        // Rekap siswa ini — sumber data yang sama untuk tabel, Excel, dan PDF
        $rekap = $service->studentRowsDetail($from, $to, null, $student->id);
        $rows = $rekap['rows'];
        $row = $rows[0] ?? null;

        $persenTotal = $row['persen'] ?? null;

        $harian = $service->dailySummary($from, $to, null, $student->id);
        $trenLabels = [];
        $trenData = [];
        $tglJalan = $from->copy();
        $batasTren = $endEff;
        while ($tglJalan->lte($batasTren)) {
            if ($service->isSchoolDay($tglJalan)) {
                $key = $tglJalan->toDateString();
                $trenLabels[] = $tglJalan->format('d/m');
                $rowH = $harian->get($key);
                $h = $rowH ? ((int) $rowH->hadir + (int) $rowH->terlambat) : 0;
                $trenData[] = $h > 0 ? 100 : 0;
            }
            $tglJalan->addDay();
        }

        return view('siswa.reports.index', compact(
            'bulan', 'dari', 'sampai', 'mode',
            'student', 'rows', 'hariEfektif', 'persenTotal',
            'trenLabels', 'trenData', 'from', 'to'
        ));
    }

    // Ekspor Excel (.xlsx) — isi sama dengan tabel Rekap per Siswa
    public function export(Request $request)
    {
        $service = new ReportService;
        [$from, $to] = $this->periode($request);
        $student = $this->studentId();

        $rekap = $service->studentRowsDetail($from, $to, null, $student?->id);

        return $this->xlsxResponse($rekap, $from, $to);
    }

    // Ekspor PDF — isi sama dengan tabel Rekap per Siswa dan Excel
    public function exportPdf(Request $request)
    {
        $service = new ReportService;
        [$from, $to] = $this->periode($request);
        $student = $this->studentId();

        $rekap = $service->studentRowsDetail($from, $to, null, $student?->id);

        return $this->pdfResponse($rekap, $from, $to);
    }

    /**
     * Parse filter periode dari request (bulan atau rentang tanggal).
     *
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function periode(Request $request): array
    {
        $service = new ReportService;
        $bulan = $request->input('bulan', date('Y-m'));
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');
        $mode = $request->input('mode', 'bulan');

        if ($mode == 'rentang' && $dari && $sampai) {
            $from = Carbon::parse($dari)->startOfDay();
            $to = Carbon::parse($sampai)->startOfDay();
            if ($to->lt($from)) {
                $to = $from->copy();
            }
        } else {
            $mode = 'bulan';
            [$from, $to] = $service->monthPeriod($bulan);
        }

        return [$from, $to, $mode];
    }

    /**
     * @param  array{rows: array<int, array<string, mixed>>, hari_efektif: int}  $rekap
     */
    private function xlsxResponse(array $rekap, Carbon $from, Carbon $to)
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Saya');

        $sheet->setCellValue('A1', 'Laporan Kehadiran — Rekap per Siswa');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'Periode: '.$from->translatedFormat('d F Y').' s/d '.$to->translatedFormat('d F Y')
            .' | Hari efektif: '.$rekap['hari_efektif']);
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $headers = ['NIS', 'Nama', 'Kelas', 'Tgl Masuk', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpha', 'Scan Wajah', 'Manual', 'Persen (%)'];
        $sheet->fromArray($headers, null, 'A4');
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->getStyle('A4:'.$lastCol.'4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F97316']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'F3E3D3']]],
        ]);

        $rowNum = 5;
        foreach ($rekap['rows'] as $r) {
            $sheet->fromArray([
                $r['nis'], $r['name'], $r['kelas'], $r['tanggal_masuk'] ?? '-', $r['hadir'], $r['terlambat'],
                $r['izin'], $r['sakit'], $r['alpha'], $r['scan_wajah'], $r['manual'],
                $r['persen'] === null ? '-' : $r['persen'],
            ], null, 'A'.$rowNum);
            $rowNum++;
        }

        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle('A4:'.$lastCol.($rowNum - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $writer = new Xlsx($spreadsheet);
        $filename = 'laporan-absensi-'.now()->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array{rows: array<int, array<string, mixed>>, hari_efektif: int}  $rekap
     */
    private function pdfResponse(array $rekap, Carbon $from, Carbon $to)
    {
        $rows = $rekap['rows'];
        $jumlahSiswa = count($rows);
        $totalHadir = 0;
        $totalTerlambat = 0;
        foreach ($rows as $r) {
            $totalHadir += $r['hadir'];
            $totalTerlambat += $r['terlambat'];
        }
        $persenTotal = null;
        if ($rekap['hari_efektif'] > 0 && $jumlahSiswa > 0) {
            $persenTotal = round(($totalHadir + $totalTerlambat) / ($rekap['hari_efektif'] * $jumlahSiswa) * 100, 1);
        }

        $pdf = Pdf::loadView('reports.pdf', [
            'judul' => 'Laporan Kehadiran — Rekap per Siswa',
            'periode' => $from->translatedFormat('d F Y').' s/d '.$to->translatedFormat('d F Y'),
            'subtitle' => '',
            'hariEfektif' => $rekap['hari_efektif'],
            'persenTotal' => $persenTotal,
            'rows' => $rows,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-absensi-'.now()->format('Ymd').'.pdf');
    }

    private function studentId()
    {
        return auth()->user()->student;
    }
}
