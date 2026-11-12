<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // Laporan persentase kehadiran (guru, kelas terkunci)
    public function index(Request $request)
    {
        $user = $request->user();
        $kelas = $user->teacher ? $user->teacher->homeroomClasses()->first() : null;
        if (! $kelas) {
            abort(403, 'Anda belum menjadi wali kelas.');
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

        $classId = $kelas->id;
        $cari = $request->input('cari');

        $hariEfektif = $service->hariEfektif($from, $to);
        $endEff = $service->effectiveEnd($to);
        $fromStr = $from->toDateString();
        $endStr = $endEff->toDateString();

        // Satu query agregat GROUP BY student_id dengan SUM kondisional
        $agg = Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereBetween('attendances.date', [$fromStr, $endStr])
            ->where('students.class_id', $classId)
            ->when($cari, function ($q) use ($cari) {
                $q->where(function ($qq) use ($cari) {
                    $qq->where('students.name', 'like', '%'.$cari.'%')
                        ->orWhere('students.nis', 'like', '%'.$cari.'%');
                });
            })
            ->groupBy('students.id', 'students.nis', 'students.name', 'students.class_id', 'classes.name')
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
            ->get()->keyBy('student_id');

        $siswaList = Student::with('kelas')->where('status', 'aktif')
            ->where('class_id', $classId)
            ->when($cari, function ($q) use ($cari) {
                $q->where(function ($qq) use ($cari) {
                    $qq->where('name', 'like', '%'.$cari.'%')
                        ->orWhere('nis', 'like', '%'.$cari.'%');
                });
            })
            ->orderBy('name')->get();

        $rows = [];
        foreach ($siswaList as $s) {
            $a = $agg->get($s->id);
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
            $rows[] = [
                'nis' => $s->nis,
                'name' => $s->name,
                'kelas' => $s->kelas ? $s->kelas->name : '-',
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpha' => $alpha,
                'scan_wajah' => $scanWajah,
                'manual' => $manual,
                'persen' => $persen,
            ];
        }

        $totalHadir = 0;
        $totalTerlambat = 0;
        foreach ($rows as $r) {
            $totalHadir += $r['hadir'];
            $totalTerlambat += $r['terlambat'];
        }
        $jumlahSiswa = count($rows);
        $persenTotal = null;
        if ($hariEfektif > 0 && $jumlahSiswa > 0) {
            $persenTotal = round(($totalHadir + $totalTerlambat) / ($hariEfektif * $jumlahSiswa) * 100, 1);
        }

        $rekapKelas = $service->classRecap($from, $to, [$classId]);

        $harian = $service->dailySummary($from, $to, $classId);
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
                $persenHari = null;
                if ($jumlahSiswa > 0) {
                    $persenHari = round($h / $jumlahSiswa * 100, 1);
                }
                $trenData[] = $persenHari;
            }
            $tglJalan->addDay();
        }

        return view('guru.reports.index', compact(
            'bulan', 'dari', 'sampai', 'mode', 'cari',
            'kelas', 'rows', 'hariEfektif', 'persenTotal',
            'rekapKelas', 'trenLabels', 'trenData', 'from', 'to'
        ));
    }

    public function export(Request $request)
    {
        $service = new ReportService;

        $guru = auth()->user()->teacher;
        $kelas = $guru ? $guru->homeroomClasses()->first() : null;
        $classId = $kelas ? $kelas->id : null;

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

        $agg = Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereBetween('attendances.date', [$fromStr, $endStr])
            ->where('students.class_id', $classId)
            ->groupBy('students.id', 'students.nis', 'students.name', 'students.class_id', 'classes.name')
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
            ->get()
            ->keyBy('student_id');

        $siswaList = Student::with('kelas')->where('status', 'aktif')
            ->where('class_id', $classId)
            ->when($cari, function ($q) use ($cari) {
                $q->where(function ($qq) use ($cari) {
                    $qq->where('name', 'like', '%'.$cari.'%');
                    $qq->orWhere('nis', 'like', '%'.$cari.'%');
                });
            })
            ->orderBy('name')
            ->get();

        $csv = "\xEF\xBB\xBF";
        $csv .= "NIS;Nama;Kelas;Hadir;Terlambat;Izin;Sakit;Alpha;Scan Wajah;Manual;Persen\n";

        foreach ($siswaList as $s) {
            $a = $agg->get($s->id);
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

            $csv .= implode(';', [
                (string) $s->nis,
                $s->name,
                $s->kelas ? $s->kelas->name : '-',
                $hadir,
                $terlambat,
                $izin,
                $sakit,
                $alpha,
                $scanWajah,
                $manual,
                $persen === null ? '' : $persen,
            ])."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-absensi-'.now()->format('Ymd').'.csv"',
        ]);
    }
}
