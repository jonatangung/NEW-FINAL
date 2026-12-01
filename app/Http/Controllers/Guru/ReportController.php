<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $kelas = $user->teacher ? $user->teacher->homeroomClasses()->first() : null;
        if (! $kelas) {
            abort(403, 'Anda belum menjadi wali kelas.');
        }

        $filters = $this->validatedFilters($request);
        $service = new ReportService;
        [$from, $to, $mode] = $this->periode($filters);
        $bulan = $filters['bulan'];
        $dari = $filters['dari'];
        $sampai = $filters['sampai'];
        $cari = $filters['cari'];
        $classId = $kelas->id;

        $this->syncAlpha($service, $from, $to);

        $matrix = $service->monthlyMatrix($from, $to, $classId, null, $cari);
        $rows = $matrix['rows'];
        $hariEfektif = $matrix['hari_efektif'];
        $persenTotal = $matrix['totals']['persen'];
        $jumlahSiswa = count($rows);

        $rekapKelas = $service->classRecap($from, $to, [$classId]);
        $harian = $service->dailySummary($from, $to, $classId);
        $trenLabels = [];
        $trenData = [];
        $endEff = $service->effectiveEnd($to);
        $tglJalan = $from->copy();
        while ($tglJalan->lte($endEff)) {
            if ($service->isSchoolDay($tglJalan)) {
                $key = $tglJalan->toDateString();
                $trenLabels[] = $tglJalan->format('d/m');
                $rowH = $harian->get($key);
                $h = $rowH ? ((int) $rowH->hadir + (int) $rowH->terlambat) : 0;
                $trenData[] = $jumlahSiswa > 0 ? round($h / $jumlahSiswa * 100, 1) : null;
            }
            $tglJalan->addDay();
        }

        $detailRows = $service->dailyDetailRows($from, $to, $classId, null, $cari, 25);

        return view('guru.reports.index', compact(
            'bulan', 'dari', 'sampai', 'mode', 'cari',
            'kelas', 'rows', 'hariEfektif', 'persenTotal',
            'rekapKelas', 'trenLabels', 'trenData', 'from', 'to', 'matrix', 'detailRows'
        ));
    }

    public function export(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $service = new ReportService;
        [$from, $to] = $this->periode($filters);
        $kelas = auth()->user()->teacher?->homeroomClasses()->first();
        $matrix = $service->monthlyMatrix($from, $to, $kelas?->id, null, $filters['cari']);

        return $this->exportMatrixXlsx($matrix, $from, $to, 'Laporan Kehadiran Siswa - '.$kelas?->name);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $service = new ReportService;
        [$from, $to] = $this->periode($filters);
        $kelas = auth()->user()->teacher?->homeroomClasses()->first();
        $matrix = $service->monthlyMatrix($from, $to, $kelas?->id, null, $filters['cari']);

        $pdf = Pdf::loadView('reports.pdf', [
            'judul' => 'Laporan Kehadiran Siswa - Buku Absen Bulanan',
            'periode' => $from->translatedFormat('d F Y').' s/d '.$to->translatedFormat('d F Y'),
            'subtitle' => 'Kelas '.($kelas?->name ?? '-'),
            'matrix' => $matrix,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-absensi-matriks-'.now()->format('Ymd').'.pdf');
    }

    /**
     * @return array{bulan: string, mode: string, dari: ?string, sampai: ?string, cari: ?string}
     */
    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'mode' => ['nullable', 'in:bulan,rentang'],
            'dari' => ['nullable', 'date', 'required_with:sampai', 'before_or_equal:sampai'],
            'sampai' => ['nullable', 'date', 'required_with:dari', 'after_or_equal:dari'],
            'cari' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', 'in:matriks,detail'],
        ]);

        $validated['bulan'] = $validated['bulan'] ?? date('Y-m');
        $validated['mode'] = $validated['mode'] ?? 'bulan';
        $validated['dari'] = $validated['dari'] ?? null;
        $validated['sampai'] = $validated['sampai'] ?? null;
        $validated['cari'] = isset($validated['cari']) ? trim((string) $validated['cari']) : null;
        if ($validated['cari'] === '') {
            $validated['cari'] = null;
        }

        return $validated;
    }

    /**
     * @param  array{bulan: string, mode: string, dari: ?string, sampai: ?string, cari: ?string}  $filters
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function periode(array $filters): array
    {
        $service = new ReportService;
        $mode = $filters['mode'];

        if ($mode === 'rentang' && $filters['dari'] && $filters['sampai']) {
            $from = Carbon::parse($filters['dari'])->startOfDay();
            $to = Carbon::parse($filters['sampai'])->startOfDay();
        } else {
            $mode = 'bulan';
            [$from, $to] = $service->monthPeriod($filters['bulan']);
        }

        return [$from, $to, $mode];
    }

    private function syncAlpha(ReportService $service, Carbon $from, Carbon $to): void
    {
        $end = $service->alphaCutoffEnd($to);
        $start = $from->copy()->startOfDay();
        $last = Setting::get('last_processed_date');
        if ($last) {
            $next = Carbon::parse($last)->addDay()->startOfDay();
            if ($next->gt($start)) {
                $start = $next;
            }
        }
        if ($start->gt($end)) {
            return;
        }
        try {
            Artisan::call('attendance:generate-alpha', ['--from' => $start->toDateString(), '--to' => $end->toDateString()]);
        } catch (\Throwable $e) {
        }
    }

    private function exportMatrixXlsx(array $matrix, Carbon $from, Carbon $to, string $title)
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Matriks Absensi');
        $days = $matrix['days'];
        $dayCount = count($days);
        $fixedLeft = 4;
        $fixedRight = 6;
        $totalCols = $fixedLeft + $dayCount + $fixedRight;
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:'.$lastCol.'1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->setCellValue('A2', 'Periode: '.$from->translatedFormat('d F Y').' s/d '.$to->translatedFormat('d F Y').' | Hari efektif: '.$matrix['hari_efektif']);
        $sheet->mergeCells('A2:'.$lastCol.'2');

        $rowHeader1 = 4;
        $rowHeader2 = 5;
        foreach (['No', 'NISN', 'Nama Siswa', 'Kelas'] as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($col.$rowHeader1, $h);
            $sheet->mergeCells($col.$rowHeader1.':'.$col.$rowHeader2);
        }
        $dateStart = $fixedLeft + 1;
        $dateEndColIdx = $fixedLeft + $dayCount;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($dateStart).$rowHeader1, 'Tanggal');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($dateStart).$rowHeader1.':'.Coordinate::stringFromColumnIndex($dateEndColIdx).$rowHeader1);
        foreach ($days as $idx => $d) {
            $col = Coordinate::stringFromColumnIndex($dateStart + $idx);
            $sheet->setCellValue($col.$rowHeader2, $d['day']."\n".$d['day_name']);
            $sheet->getStyle($col.$rowHeader2)->getAlignment()->setWrapText(true);
            if ($d['is_weekend'] || $d['is_holiday']) {
                $sheet->getStyle($col.$rowHeader2)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3F4F6');
            }
        }
        $rightStart = $dateEndColIdx + 1;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart).$rowHeader1, 'Keterangan');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($rightStart).$rowHeader1.':'.Coordinate::stringFromColumnIndex($rightStart + 3).$rowHeader1);
        foreach (['S', 'I', 'A', 'T'] as $i => $h) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + $i).$rowHeader2, $h);
        }
        $scanCol = $rightStart + 4;
        $persenCol = $rightStart + 5;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($scanCol).$rowHeader1, 'Scan Wajah');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($scanCol).$rowHeader1.':'.Coordinate::stringFromColumnIndex($scanCol).$rowHeader2);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($persenCol).$rowHeader1, 'Persentase (%)');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($persenCol).$rowHeader1.':'.Coordinate::stringFromColumnIndex($persenCol).$rowHeader2);

        $sheet->getStyle('A'.$rowHeader1.':'.$lastCol.$rowHeader2)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F97316']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ]);

        $r = $rowHeader2 + 1;
        foreach ($matrix['rows'] as $i => $row) {
            $sheet->setCellValue('A'.$r, $i + 1);
            $sheet->setCellValue('B'.$r, $row['nis']);
            $sheet->setCellValue('C'.$r, $row['name']);
            $sheet->setCellValue('D'.$r, $row['kelas']);
            foreach ($days as $idx => $d) {
                $col = Coordinate::stringFromColumnIndex($dateStart + $idx);
                $cell = $row['cells'][$d['date']] ?? ['label' => '-'];
                $sheet->setCellValue($col.$r, $cell['label']);
                $sheet->getStyle($col.$r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                if ($d['is_weekend'] || $d['is_holiday']) {
                    $sheet->getStyle($col.$r)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F9FAFB');
                }
            }
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart).$r, $row['sakit']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 1).$r, $row['izin']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 2).$r, $row['alpha']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 3).$r, $row['terlambat']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($scanCol).$r, $row['scan_wajah']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($persenCol).$r, $row['persen'] === null ? '-' : $row['persen']);
            $r++;
        }

        $sheet->setCellValue('A'.$r, 'Jumlah');
        $sheet->mergeCells('A'.$r.':D'.$r);
        foreach ($days as $idx => $d) {
            $col = Coordinate::stringFromColumnIndex($dateStart + $idx);
            $sheet->setCellValue($col.$r, $matrix['date_totals'][$d['date']] ?? 0);
        }
        $tot = $matrix['totals'];
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart).$r, $tot['sakit']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 1).$r, $tot['izin']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 2).$r, $tot['alpha']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 3).$r, $tot['terlambat']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($scanCol).$r, $tot['scan_wajah']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($persenCol).$r, $tot['persen'] === null ? '-' : $tot['persen']);
        $sheet->getStyle('A'.$r.':'.$lastCol.$r)->getFont()->setBold(true)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF7ED');
        $sheet->getStyle('A4:'.$lastCol.$r)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');
        $sheet->freezePane('E'.($rowHeader2 + 1));
        for ($i = 1; $i <= $totalCols; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth($i <= 4 ? [5, 14, 24, 12][$i - 1] : ($i <= $dateEndColIdx ? 4.5 : 8));
        }
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($persenCol))->setWidth(12);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(fn () => $writer->save('php://output'), 'laporan-absensi-matriks-'.now()->format('Ymd').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
