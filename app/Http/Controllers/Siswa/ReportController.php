<?php

namespace App\Http\Controllers\Siswa;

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
        $student = $user->student;
        if (! $student) {
            abort(403, 'Akun Anda belum terhubung ke data siswa.');
        }

        $filters = $this->validatedFilters($request);
        $service = new ReportService;
        [$from, $to, $mode] = $this->periode($filters);
        $bulan = $filters['bulan'];
        $dari = $filters['dari'];
        $sampai = $filters['sampai'];

        $this->syncAlpha($service, $from, $to);

        $matrix = $service->monthlyMatrix($from, $to, null, $student->id);
        $rows = $matrix['rows'];
        $hariEfektif = $matrix['hari_efektif'];
        $persenTotal = $matrix['totals']['persen'];

        $harian = $service->dailySummary($from, $to, null, $student->id);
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
                $trenData[] = $h > 0 ? 100 : 0;
            }
            $tglJalan->addDay();
        }

        $detailRows = $service->dailyDetailRows($from, $to, null, $student->id, null, 25);

        return view('siswa.reports.index', compact(
            'bulan', 'dari', 'sampai', 'mode',
            'student', 'rows', 'hariEfektif', 'persenTotal',
            'trenLabels', 'trenData', 'from', 'to', 'matrix', 'detailRows'
        ));
    }

    public function export(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $service = new ReportService;
        [$from, $to] = $this->periode($filters);
        $student = auth()->user()->student;
        $matrix = $service->monthlyMatrix($from, $to, null, $student?->id);

        return $this->exportMatrixXlsx($matrix, $from, $to);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $service = new ReportService;
        [$from, $to] = $this->periode($filters);
        $student = auth()->user()->student;
        $matrix = $service->monthlyMatrix($from, $to, null, $student?->id);

        $pdf = Pdf::loadView('reports.pdf', [
            'judul' => 'Laporan Kehadiran Saya',
            'periode' => $from->translatedFormat('d F Y').' s/d '.$to->translatedFormat('d F Y'),
            'subtitle' => $student?->name ?? '',
            'matrix' => $matrix,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-absensi-saya-'.now()->format('Ymd').'.pdf');
    }

    /**
     * @return array{bulan: string, mode: string, dari: ?string, sampai: ?string}
     */
    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'mode' => ['nullable', 'in:bulan,rentang'],
            'dari' => ['nullable', 'date', 'required_with:sampai', 'before_or_equal:sampai'],
            'sampai' => ['nullable', 'date', 'required_with:dari', 'after_or_equal:dari'],
            'tab' => ['nullable', 'in:matriks,detail'],
        ]);

        $validated['bulan'] = $validated['bulan'] ?? date('Y-m');
        $validated['mode'] = $validated['mode'] ?? 'bulan';
        $validated['dari'] = $validated['dari'] ?? null;
        $validated['sampai'] = $validated['sampai'] ?? null;

        return $validated;
    }

    /**
     * @param  array{bulan: string, mode: string, dari: ?string, sampai: ?string}  $filters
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

    private function exportMatrixXlsx(array $matrix, Carbon $from, Carbon $to)
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Saya');
        $days = $matrix['days'];
        $dayCount = count($days);
        $fixedLeft = 4;
        $rightStart = $fixedLeft + $dayCount + 1;
        $scanCol = $rightStart + 4;
        $persenCol = $rightStart + 5;
        $totalCols = $fixedLeft + $dayCount + 6;
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);

        $sheet->setCellValue('A1', 'Laporan Kehadiran Saya');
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
        $dateStart = 5;
        $dateEndColIdx = 4 + $dayCount;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($dateStart).$rowHeader1, 'Tanggal');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($dateStart).$rowHeader1.':'.Coordinate::stringFromColumnIndex($dateEndColIdx).$rowHeader1);
        foreach ($days as $idx => $d) {
            $col = Coordinate::stringFromColumnIndex($dateStart + $idx);
            $sheet->setCellValue($col.$rowHeader2, $d['day']."\n".$d['day_name']);
            $sheet->getStyle($col.$rowHeader2)->getAlignment()->setWrapText(true);
        }
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart).$rowHeader1, 'Keterangan');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($rightStart).$rowHeader1.':'.Coordinate::stringFromColumnIndex($rightStart + 3).$rowHeader1);
        foreach (['S', 'I', 'A', 'T'] as $i => $h) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + $i).$rowHeader2, $h);
        }
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($scanCol).$rowHeader1, 'Scan Wajah');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($scanCol).$rowHeader1.':'.Coordinate::stringFromColumnIndex($scanCol).$rowHeader2);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($persenCol).$rowHeader1, 'Persentase (%)');
        $sheet->mergeCells(Coordinate::stringFromColumnIndex($persenCol).$rowHeader1.':'.Coordinate::stringFromColumnIndex($persenCol).$rowHeader2);
        $sheet->getStyle('A4:'.$lastCol.'5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F97316']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ]);

        $r = 6;
        foreach ($matrix['rows'] as $i => $row) {
            $sheet->setCellValue('A'.$r, $i + 1);
            $sheet->setCellValue('B'.$r, $row['nis']);
            $sheet->setCellValue('C'.$r, $row['name']);
            $sheet->setCellValue('D'.$r, $row['kelas']);
            foreach ($days as $idx => $d) {
                $col = Coordinate::stringFromColumnIndex($dateStart + $idx);
                $cell = $row['cells'][$d['date']] ?? ['label' => '-'];
                $sheet->setCellValue($col.$r, $cell['label']);
            }
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart).$r, $row['sakit']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 1).$r, $row['izin']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 2).$r, $row['alpha']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($rightStart + 3).$r, $row['terlambat']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($scanCol).$r, $row['scan_wajah']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($persenCol).$r, $row['persen'] === null ? '-' : $row['persen']);
            $r++;
        }
        $sheet->getStyle('A4:'.$lastCol.($r - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');
        $sheet->freezePane('E6');

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(fn () => $writer->save('php://output'), 'laporan-absensi-saya-'.now()->format('Ymd').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
