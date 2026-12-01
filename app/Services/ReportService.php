<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\Setting;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array{0: int, 1: int}
     */
    public function hariSekolahRange(): array
    {
        [$start, $end] = array_map('intval', explode('-', Setting::get('hari_sekolah', '1-5')));

        return [$start, $end];
    }

    public function isSchoolDay(Carbon $date): bool
    {
        [$start, $end] = $this->hariSekolahRange();

        return $date->dayOfWeek >= $start && $date->dayOfWeek <= $end;
    }

    public function effectiveEnd(Carbon $to): Carbon
    {
        // Batas efektif untuk tampilan laporan: hari ini tetap efektif agar scan/izin langsung terlihat.
        // Alpha otomatis untuk hari ini hanya digenerate setelah batas scan/cutoff oleh syncAlpha/command.
        $today = now()->startOfDay();
        $limit = $to->copy()->startOfDay();
        if ($limit->gt($today)) {
            $limit = $today->copy();
        }

        return $limit;
    }

    public function alphaCutoffEnd(Carbon $to): Carbon
    {
        $today = now()->startOfDay();
        $limit = $this->effectiveEnd($to);
        if ($limit->isSameDay($today)) {
            $cutoff = substr((string) Setting::get('alpha_cutoff_time', '15:00'), 0, 5);
            $batasScan = substr((string) Setting::get('batas_scan', $cutoff), 0, 5);
            if (now()->format('H:i') < $batasScan) {
                return $today->copy()->subDay();
            }
        }

        return $limit;
    }

    /**
     * @return array<string, string> key=date Y-m-d, value=description
     */
    public function holidaySet(Carbon $from, Carbon $to): array
    {
        return Holiday::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get(['date', 'description'])
            ->mapWithKeys(fn (Holiday $h) => [$h->date->toDateString() => $h->description])
            ->all();
    }

    public function isWeekend(Carbon $date): bool
    {
        [$start, $end] = $this->hariSekolahRange();
        $dow = (int) $date->dayOfWeek;

        return $dow < $start || $dow > $end;
    }

    /**
     * @return array<int, string>
     */
    public function effectiveDates(Carbon $from, Carbon $to, ?Carbon $studentStart = null): array
    {
        $end = $this->effectiveEnd($to);
        $start = $from->copy()->startOfDay();
        if ($studentStart && $studentStart->gt($start)) {
            $start = $studentStart->copy()->startOfDay();
        }

        if ($end->lt($start)) {
            return [];
        }

        $holidays = $this->holidaySet($start, $end);
        $dates = [];
        $date = $start->copy();

        while ($date->lte($end)) {
            $key = $date->toDateString();
            if ($this->isSchoolDay($date) && ! isset($holidays[$key])) {
                $dates[] = $key;
            }
            $date->addDay();
        }

        return $dates;
    }

    public function hariEfektif(Carbon $from, Carbon $to, ?Carbon $studentStart = null): int
    {
        return count($this->effectiveDates($from, $to, $studentStart));
    }

    /**
     * Satu fungsi privat bersama penentu status sel & hitung hadir.
     * Aturan: centang (H/T) hanya untuk hadir/terlambat dengan scan wajah valid (nis_face/qr_face).
     * Terlambat tetap dihitung hadir. Manual/system hadir/terlambat => A* (tidak dihitung hadir, tidak masuk A).
     *
     * @param  array<string, mixed>|null  $day
     * @return array<string, mixed>
     */
    private function resolveAttendanceStatus(?object $att, bool $isEffective, ?array $day = null): array
    {
        $day = $day ?? [];
        $base = [
            'is_effective' => $isEffective,
            'is_weekend' => (bool) ($day['is_weekend'] ?? false),
            'is_holiday' => (bool) ($day['is_holiday'] ?? false),
        ];

        $zero = [
            'count_hadir' => 0,
            'count_terlambat' => 0,
            'count_sakit' => 0,
            'count_izin' => 0,
            'count_alpha' => 0,
            'count_manual_invalid' => 0,
        ];

        if (! $isEffective) {
            $reason = ($day['is_holiday'] ?? false)
                ? 'Hari libur: '.($day['holiday_name'] ?? '')
                : (($day['is_weekend'] ?? false) ? 'Akhir pekan' : (($day['is_future'] ?? false) ? 'Belum terjadi' : 'Bukan hari efektif'));

            return array_merge($base, $zero, ['code' => '-', 'label' => '-', 'title' => $reason]);
        }

        if (! $att) {
            return array_merge($base, $zero, ['code' => 'A', 'label' => 'A', 'title' => 'Alpha (tidak ada kehadiran)', 'count_alpha' => 1]);
        }

        $status = $att->status;
        $method = $att->method;
        $scanOk = in_array($method, ['nis_face', 'qr_face'], true);
        $jam = isset($att->check_in_at) && $att->check_in_at ? Carbon::parse($att->check_in_at)->format('H:i') : null;

        if (in_array($status, ['izin', 'sakit'], true)) {
            $label = $status === 'sakit' ? 'S' : 'I';
            $key = $status === 'sakit' ? 'count_sakit' : 'count_izin';

            return array_merge($base, $zero, ['code' => $label, 'label' => $label, 'title' => ucfirst($status), $key => 1]);
        }

        if (in_array($status, ['hadir', 'terlambat'], true) && $scanOk) {
            if ($status === 'terlambat') {
                return array_merge($base, $zero, [
                    'code' => 'T',
                    'label' => '✓T',
                    'title' => 'Terlambat - Scan wajah'.($jam ? ' pukul '.$jam.' WIB' : ''),
                    'count_terlambat' => 1,
                ]);
            }

            return array_merge($base, $zero, [
                'code' => 'H',
                'label' => '✓',
                'title' => 'Hadir - Scan wajah'.($jam ? ' pukul '.$jam.' WIB' : ''),
                'count_hadir' => 1,
            ]);
        }

        if (in_array($status, ['hadir', 'terlambat'], true) && ! $scanOk) {
            $labelStatus = $status === 'terlambat' ? 'Terlambat manual' : 'Hadir manual';

            return array_merge($base, $zero, [
                'code' => 'M',
                'label' => 'A*',
                'title' => $labelStatus.', scan wajah tidak valid',
                'count_manual_invalid' => 1,
            ]);
        }

        return array_merge($base, $zero, ['code' => 'A', 'label' => 'A', 'title' => 'Alpha', 'count_alpha' => 1]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildDays(Carbon $from, Carbon $to): array
    {
        $holidays = $this->holidaySet($from, $to);
        $endEff = $this->effectiveEnd($to);
        $today = now()->toDateString();
        $days = [];
        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();
        $dayNames = [0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab'];

        while ($cursor->lte($end)) {
            $date = $cursor->toDateString();
            $dow = (int) $cursor->dayOfWeek;
            $isWeekend = $this->isWeekend($cursor);
            $isHoliday = isset($holidays[$date]);
            $isSchoolDay = $this->isSchoolDay($cursor);
            $isFuture = $date > $today;
            $isProcessed = $cursor->lte($endEff);
            $days[] = [
                'date' => $date,
                'day' => (int) $cursor->day,
                'day_name' => $dayNames[$dow] ?? '',
                'is_weekend' => $isWeekend,
                'is_holiday' => $isHoliday,
                'holiday_name' => $holidays[$date] ?? null,
                'is_effective' => $isSchoolDay && ! $isHoliday && ! $isFuture && $isProcessed,
                'is_future' => $isFuture,
            ];
            $cursor->addDay();
        }

        return $days;
    }

    /**
     * @param  array<int, int>  $studentIds
     * @return array<int, array<string, object>>
     */
    private function attendanceMapForStudents(array $studentIds, Carbon $from, Carbon $to): array
    {
        if ($studentIds === []) {
            return [];
        }

        $map = [];
        Attendance::query()
            ->whereIn('student_id', $studentIds)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get(['student_id', 'date', 'status', 'method', 'check_in_at'])
            ->each(function (Attendance $a) use (&$map) {
                $date = $a->date->toDateString();
                $map[$a->student_id][$date] = (object) [
                    'status' => $a->status,
                    'method' => $a->method,
                    'check_in_at' => $a->check_in_at,
                ];
            });

        return $map;
    }

    /**
     * Matriks bulanan/rentang: sumber tunggal untuk tampilan, kartu, dan export.
     *
     * @return array<string, mixed>
     */
    public function monthlyMatrix(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null, ?string $cari = null): array
    {
        $end = $this->effectiveEnd($to);
        $days = $this->buildDays($from, $to);

        $students = Student::active()
            ->with('kelas:id,name')
            ->when($classId, fn ($q) => $q->where('students.class_id', $classId))
            ->when($studentId, fn ($q) => $q->where('students.id', $studentId))
            ->when($cari, fn ($q) => $q->where(fn ($qq) => $qq
                ->where('students.name', 'like', '%'.$cari.'%')
                ->orWhere('students.nis', 'like', '%'.$cari.'%')))
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->select('students.id', 'students.nis', 'students.name', 'students.class_id', 'students.tanggal_masuk')
            ->orderBy('classes.name')
            ->orderBy('students.name')
            ->get();

        $studentIds = $students->pluck('id')->all();
        $attendanceMap = $this->attendanceMapForStudents($studentIds, $from, $end);

        $dateTotals = [];
        foreach ($days as $d) {
            $dateTotals[$d['date']] = 0;
        }

        $sumS = 0;
        $sumI = 0;
        $sumA = 0;
        $sumT = 0;
        $sumScan = 0;
        $sumManualInvalid = 0;
        $sumPersen = 0.0;
        $persenCount = 0;
        $rows = [];

        foreach ($students as $student) {
            $perDate = $attendanceMap[$student->id] ?? [];
            $cells = [];
            $sakit = 0;
            $izin = 0;
            $alpha = 0;
            $terlambat = 0;
            $hadirTepat = 0;
            $scanWajah = 0;
            $manualInvalid = 0;
            $hariEfektifSiswa = 0;

            foreach ($days as $d) {
                $date = $d['date'];
                $isEffective = (bool) $d['is_effective'];
                // tanggal_masuk adalah datetime pendaftaran/login awal, bukan tanggal mulai bersekolah;
                // jadi TIDAK dipakai membatasi hari efektif.
                $att = $perDate[$date] ?? null;
                $cell = $this->resolveAttendanceStatus($att, $isEffective, $d);
                $cells[$date] = $cell;

                if ($isEffective) {
                    $hariEfektifSiswa++;
                }

                $sakit += $cell['count_sakit'];
                $izin += $cell['count_izin'];
                $alpha += $cell['count_alpha'];
                $terlambat += $cell['count_terlambat'];
                $hadirTepat += $cell['count_hadir'];
                $manualInvalid += $cell['count_manual_invalid'];

                if ($cell['count_hadir'] > 0 || $cell['count_terlambat'] > 0) {
                    $dateTotals[$date]++;
                }

                if ($att && in_array($att->method, ['nis_face', 'qr_face'], true)) {
                    $scanWajah++;
                }
            }

            $hadirTotal = $hadirTepat + $terlambat;
            $persen = $hariEfektifSiswa > 0 ? round($hadirTotal / $hariEfektifSiswa * 100, 2) : null;

            $rows[] = [
                'student_id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'kelas' => $student->kelas?->name ?? '-',
                'tanggal_masuk' => $student->tanggal_masuk?->format('d/m/Y H:i') ?? '-',
                'cells' => $cells,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpha' => $alpha,
                'terlambat' => $terlambat,
                'hadir_tepat' => $hadirTepat,
                'scan_wajah' => $scanWajah,
                'manual_invalid' => $manualInvalid,
                'persen' => $persen,
            ];

            $sumS += $sakit;
            $sumI += $izin;
            $sumA += $alpha;
            $sumT += $terlambat;
            $sumScan += $scanWajah;
            $sumManualInvalid += $manualInvalid;
            if ($persen !== null) {
                $sumPersen += $persen;
                $persenCount++;
            }
        }

        return [
            'days' => $days,
            'rows' => $rows,
            'date_totals' => $dateTotals,
            'hari_efektif' => count(array_filter($days, fn ($d) => $d['is_effective'])),
            'totals' => [
                'sakit' => $sumS,
                'izin' => $sumI,
                'alpha' => $sumA,
                'terlambat' => $sumT,
                'scan_wajah' => $sumScan,
                'manual_invalid' => $sumManualInvalid,
                'persen' => $persenCount > 0 ? round($sumPersen / $persenCount, 2) : null,
            ],
        ];
    }

    /**
     * Kompatibilitas untuk pemanggil lama; berbasis monthlyMatrix.
     *
     * @return array{rows: array<int, array<string, mixed>>, hari_efektif: int}
     */
    public function studentRowsDetail(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null, ?string $cari = null): array
    {
        $matrix = $this->monthlyMatrix($from, $to, $classId, $studentId, $cari);
        $rows = [];
        foreach ($matrix['rows'] as $r) {
            $rows[] = [
                'nis' => $r['nis'],
                'name' => $r['name'],
                'kelas' => $r['kelas'],
                'tanggal_masuk' => $r['tanggal_masuk'],
                'hadir' => $r['hadir_tepat'],
                'terlambat' => $r['terlambat'],
                'izin' => $r['izin'],
                'sakit' => $r['sakit'],
                'alpha' => $r['alpha'],
                'scan_wajah' => $r['scan_wajah'],
                'manual' => $r['manual_invalid'],
                'persen' => $r['persen'],
            ];
        }

        return ['rows' => $rows, 'hari_efektif' => $matrix['hari_efektif']];
    }

    /**
     * Rekap per kelas berbasis monthlyMatrix agar konsisten.
     */
    public function classRecap(Carbon $from, Carbon $to, ?array $classIds = null): Collection
    {
        $kelasQuery = Kelas::withCount(['students as active_count' => fn ($q) => $q->where('status', 'aktif')])
            ->when($classIds, fn ($q) => $q->whereIn('id', $classIds))
            ->orderBy('name');

        $classes = $kelasQuery->get();
        $result = collect();

        foreach ($classes as $kelas) {
            $matrix = $this->monthlyMatrix($from, $to, $kelas->id, null, null);
            $tot = $matrix['totals'];
            $result->push((object) [
                'class_id' => $kelas->id,
                'name' => $kelas->name,
                'active_count' => $kelas->active_count,
                'hadir' => array_sum(array_column($matrix['rows'], 'hadir_tepat')),
                'terlambat' => $tot['terlambat'],
                'izin' => $tot['izin'],
                'sakit' => $tot['sakit'],
                'alpha' => $tot['alpha'],
                'persen' => $tot['persen'],
            ]);
        }

        return $result;
    }

    /**
     * Rekap per siswa berbasis monthlyMatrix agar konsisten.
     */
    public function studentRecap(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null): Collection
    {
        $matrix = $this->monthlyMatrix($from, $to, $classId, $studentId, null);

        return collect($matrix['rows'])->map(fn ($r) => [
            'student_id' => $r['student_id'],
            'name' => $r['name'],
            'class_id' => null,
            'class_name' => $r['kelas'],
            'hadir' => $r['hadir_tepat'],
            'terlambat' => $r['terlambat'],
            'izin' => $r['izin'],
            'sakit' => $r['sakit'],
            'alpha' => $r['alpha'],
            'persen' => $r['persen'],
        ]);
    }

    public function persenHadir(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null): ?float
    {
        $matrix = $this->monthlyMatrix($from, $to, $classId, $studentId, null);

        return $matrix['totals']['persen'];
    }

    /**
     * Ringkasan harian untuk grafik; berbasis status attendance yang valid scan.
     */
    public function dailySummary(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null): Collection
    {
        $end = $this->effectiveEnd($to);

        $rows = Attendance::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->when($classId, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $classId)))
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId))
            ->get(['date', 'status', 'method']);

        $byDate = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row->date)->toDateString();
            if (! isset($byDate[$date])) {
                $byDate[$date] = (object) ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
            }
            $cell = $this->resolveAttendanceStatus((object) ['status' => $row->status, 'method' => $row->method, 'check_in_at' => null], true, []);
            $byDate[$date]->hadir += $cell['count_hadir'];
            $byDate[$date]->terlambat += $cell['count_terlambat'];
            $byDate[$date]->izin += $cell['count_izin'];
            $byDate[$date]->sakit += $cell['count_sakit'];
            $byDate[$date]->alpha += $cell['count_alpha'];
        }

        return collect($byDate);
    }

    public function dailyDetailRows(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null, ?string $cari = null, int $perPage = 25): LengthAwarePaginator
    {
        $end = $this->effectiveEnd($to);
        $dayNames = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

        $query = Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereDate('attendances.date', '>=', $from->toDateString())
            ->whereDate('attendances.date', '<=', $end->toDateString())
            ->when($classId, fn ($q) => $q->where('students.class_id', $classId))
            ->when($studentId, fn ($q) => $q->where('students.id', $studentId))
            ->when($cari, fn ($q) => $q->where(fn ($qq) => $qq
                ->where('students.name', 'like', '%'.$cari.'%')
                ->orWhere('students.nis', 'like', '%'.$cari.'%')))
            ->selectRaw('attendances.id, attendances.date, attendances.status, attendances.method, attendances.check_in_at, students.nis, students.name as student_name, classes.name as class_name')
            ->orderBy('attendances.date')
            ->orderBy('students.name');

        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->getCollection()->transform(function ($r) use ($dayNames) {
            $date = Carbon::parse($r->date);
            $scanOk = in_array($r->method, ['nis_face', 'qr_face'], true);
            $status = $r->status;

            $kehadiran = '-';
            $keterangan = '-';
            if (in_array($status, ['hadir', 'terlambat'], true) && $scanOk) {
                $kehadiran = ucfirst($status);
            } elseif (in_array($status, ['izin', 'sakit'], true)) {
                $keterangan = ucfirst($status);
            } elseif (in_array($status, ['hadir', 'terlambat'], true) && ! $scanOk) {
                $keterangan = 'Hadir manual, scan wajah tidak valid';
            } elseif ($status === 'alpha') {
                $keterangan = 'Alpha';
            }

            return [
                'nis' => $r->nis,
                'name' => $r->student_name,
                'kelas' => $r->class_name ?? '-',
                'tanggal' => $date->toDateString(),
                'hari' => $dayNames[(int) $date->dayOfWeek] ?? '-',
                'kehadiran' => $kehadiran,
                'keterangan' => $keterangan,
                'scan_wajah' => $scanOk ? 'Ya' : 'Tidak',
            ];
        });

        return $paginator;
    }

    public function attendanceMap(int $studentId, Carbon $from, Carbon $to): Collection
    {
        return Attendance::where('student_id', $studentId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->pluck('status', 'date')
            ->mapWithKeys(fn ($status, $date) => [Carbon::parse($date)->toDateString() => $status]);
    }

    public function todayStatusMap(?int $classId = null): Collection
    {
        return Attendance::whereDate('date', now())
            ->when($classId, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $classId)))
            ->get()
            ->keyBy('student_id');
    }

    /**
     * @return array{hadir: int, terlambat: int, izin: int, sakit: int, alpha: int, belum_scan: int}
     */
    public function todayCounts(?int $classId = null, ?int $studentId = null): array
    {
        $rows = Attendance::query()
            ->whereDate('date', now()->toDateString())
            ->when($classId, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $classId)))
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId))
            ->get(['status', 'method']);

        $counts = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'belum_scan' => 0];
        $scanned = 0;
        foreach ($rows as $r) {
            $cell = $this->resolveAttendanceStatus((object) ['status' => $r->status, 'method' => $r->method, 'check_in_at' => null], true, []);
            $counts['hadir'] += $cell['count_hadir'];
            $counts['terlambat'] += $cell['count_terlambat'];
            $counts['izin'] += $cell['count_izin'];
            $counts['sakit'] += $cell['count_sakit'];
            $counts['alpha'] += $cell['count_alpha'] + $cell['count_manual_invalid'];
            $scanned++;
        }
        $counts['belum_scan'] = max(0, $this->studentCount($classId, $studentId) - $scanned);

        return $counts;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function monthPeriod(?string $month): array
    {
        if ($month) {
            try {
                $parsed = Carbon::createFromFormat('Y-m', $month);
            } catch (\Throwable $e) {
                $parsed = false;
            }

            if ($parsed !== false) {
                $errors = $parsed::getLastErrors();
                $hasErrors = is_array($errors)
                    && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);
                if (! $hasErrors && $parsed->format('Y-m') === $month) {
                    $start = $parsed->startOfMonth();

                    return [$start->copy(), $start->copy()->endOfMonth()];
                }
            }
        }

        $fallback = now()->startOfMonth();

        return [$fallback->copy(), $fallback->copy()->endOfMonth()];
    }

    public function studentCount(?int $classId = null, ?int $studentId = null): int
    {
        return Student::active()
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($studentId, fn ($q) => $q->where('id', $studentId))
            ->count();
    }

    private function baseQuery(Carbon $from, ?int $classId, ?int $studentId, ?Carbon $to = null)
    {
        $end = $this->effectiveEnd($to ?? $from);

        return Attendance::query()
            ->whereBetween('date', [$from->toDateString(), $end->toDateString()])
            ->when($classId, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $classId)))
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId));
    }
}
