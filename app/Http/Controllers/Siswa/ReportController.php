<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $hariEfektif = $service->hariEfektif($from, $to);
        $endEff = $service->effectiveEnd($to);
        $fromStr = $from->toDateString();
        $endStr = $endEff->toDateString();

        // Agregat untuk siswa ini saja
        $a = Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->where('students.id', $student->id)
            ->whereBetween('attendances.date', [$fromStr, $endStr])
            ->groupBy('students.id', 'students.nis', 'students.name', 'classes.name')
            ->select(
                'students.id as student_id',
                'students.nis',
                'students.name',
                'classes.name as kelas_nama',
                DB::raw("SUM(CASE WHEN attendances.status = 'hadir' THEN 1 ELSE 0 END) as hadir"),
                DB::raw("SUM(CASE WHEN attendances.status = 'terlambat' THEN 1 ELSE 0 END) as terlambat"),
                DB::raw("SUM(CASE WHEN attendances.status = 'izin' THEN 1 ELSE 0 END) as izin"),
                DB::raw("SUM(CASE WHEN attendances.status = 'sakit' THEN 1 ELSE 0 END) as sakit"),
                DB::raw("SUM(CASE WHEN attendances.status = 'alpha' THEN 1 ELSE 0 END) as alpha"),
                DB::raw("SUM(CASE WHEN attendances.method = 'barcode_face' OR attendances.method = 'qr_face' THEN 1 ELSE 0 END) as scan_wajah"),
                DB::raw("SUM(CASE WHEN attendances.method = 'manual' THEN 1 ELSE 0 END) as manual_count")
            )
            ->first();

        $hadir = $a ? (int) $a->hadir : 0;
        $terlambat = $a ? (int) $a->terlambat : 0;
        $izin = $a ? (int) $a->izin : 0;
        $sakit = $a ? (int) $a->sakit : 0;
        $alpha = $a ? (int) $a->alpha : 0;
        $scanWajah = $a ? (int) $a->scan_wajah : 0;
        $manual = $a ? (int) $a->manual_count : 0;
        $persen = null;
        if ($hariEfektif > 0) {
            $persen = round(($hadir + $terlambat) / $hariEfektif * 100, 1);
        }

        $rows = [[
            'nis' => $student->nis,
            'name' => $student->name,
            'kelas' => $student->kelas ? $student->kelas->name : '-',
            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpha' => $alpha,
            'scan_wajah' => $scanWajah,
            'manual' => $manual,
            'persen' => $persen,
        ]];
        $persenTotal = $persen;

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

    public function export(Request $request)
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

        $hariEfektif = $service->hariEfektif($from, $to);
        $endEff = $service->effectiveEnd($to);
        $fromStr = $from->toDateString();
        $endStr = $endEff->toDateString();

        $a = Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->where('students.id', $this->studentId())
            ->whereBetween('attendances.date', [$fromStr, $endStr])
            ->groupBy('students.id', 'students.nis', 'students.name', 'classes.name')
            ->select(
                'students.id as student_id',
                'students.nis',
                'students.name',
                'classes.name as kelas_nama',
                DB::raw("SUM(CASE WHEN attendances.status = 'hadir' THEN 1 ELSE 0 END) as hadir"),
                DB::raw("SUM(CASE WHEN attendances.status = 'terlambat' THEN 1 ELSE 0 END) as terlambat"),
                DB::raw("SUM(CASE WHEN attendances.status = 'izin' THEN 1 ELSE 0 END) as izin"),
                DB::raw("SUM(CASE WHEN attendances.status = 'sakit' THEN 1 ELSE 0 END) as sakit"),
                DB::raw("SUM(CASE WHEN attendances.status = 'alpha' THEN 1 ELSE 0 END) as alpha"),
                DB::raw("SUM(CASE WHEN attendances.method = 'barcode_face' OR attendances.method = 'qr_face' THEN 1 ELSE 0 END) as scan_wajah"),
                DB::raw("SUM(CASE WHEN attendances.method = 'manual' THEN 1 ELSE 0 END) as manual_count")
            )
            ->first();

        $hadir = $a ? (int) $a->hadir : 0;
        $terlambat = $a ? (int) $a->terlambat : 0;
        $izin = $a ? (int) $a->izin : 0;
        $sakit = $a ? (int) $a->sakit : 0;
        $alpha = $a ? (int) $a->alpha : 0;
        $scanWajah = $a ? (int) $a->scan_wajah : 0;
        $manual = $a ? (int) $a->manual_count : 0;
        $persen = null;
        if ($hariEfektif > 0) {
            $persen = round(($hadir + $terlambat) / $hariEfektif * 100, 1);
        }

        $csv = "\xEF\xBB\xBF";
        $csv .= "NIS;Nama;Kelas;Hadir;Terlambat;Izin;Sakit;Alpha;Scan Wajah;Manual;Persen\n";
        $csv .= implode(';', [
            (string) $this->studentId()->nis,
            $this->studentId()->name,
            $this->studentId()->kelas ? $this->studentId()->kelas->name : '-',
            $hadir,
            $terlambat,
            $izin,
            $sakit,
            $alpha,
            $scanWajah,
            $manual,
            $persen === null ? '' : $persen,
        ])."\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-absensi-'.now()->format('Ymd').'.csv"',
        ]);
    }

    private function studentId()
    {
        $student = auth()->user()->student;

        return $student;
    }
}
