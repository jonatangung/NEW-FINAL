<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\Setting;
use App\Models\Student;
use Carbon\Carbon;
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

    /**
     * Periode yang masih berjalan hanya dihitung sampai last_processed_date
     * agar persentase tidak terlihat rendah sebelum job alpha berjalan.
     */
    public function effectiveEnd(Carbon $to): Carbon
    {
        if ($to->lt(now()->startOfDay())) {
            return $to->copy();
        }

        $last = Setting::get('last_processed_date');
        $limit = $last ? Carbon::parse($last) : now()->subDay();

        return $limit->lt($to) ? $limit->copy() : $to->copy();
    }

    public function hariEfektif(Carbon $from, Carbon $to): int
    {
        $end = $this->effectiveEnd($to);

        if ($end->lt($from)) {
            return 0;
        }

        $days = 0;
        $date = $from->copy();

        while ($date->lte($end)) {
            if ($this->isSchoolDay($date)) {
                $days++;
            }

            $date->addDay();
        }

        $holidayPenalty = Holiday::whereBetween('date', [$from->toDateString(), $end->toDateString()])
            ->get(['date'])
            ->filter(fn (Holiday $h) => $this->isSchoolDay($h->date))
            ->count();

        return max(0, $days - $holidayPenalty);
    }

    public function studentCount(?int $classId = null, ?int $studentId = null): int
    {
        return Student::active()
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($studentId, fn ($q) => $q->where('id', $studentId))
            ->count();
    }

    public function persenHadir(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null): ?float
    {
        $days = $this->hariEfektif($from, $to);
        $students = $this->studentCount($classId, $studentId);

        if ($days === 0 || $students === 0) {
            return null;
        }

        $hadir = $this->baseQuery($from, $classId, $studentId)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->count();

        return round($hadir / ($days * $students) * 100, 1);
    }

    /**
     * Ringkasan harian: satu baris per tanggal dengan SUM kondisional per status.
     */
    public function dailySummary(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null): Collection
    {
        return $this->baseQuery($from, $classId, $studentId, $to)
            ->groupBy('date')
            ->orderBy('date')
            ->selectRaw('date, '.$this->statusSums())
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->date)->toDateString());
    }

    /**
     * Rekap per kelas: agregat GROUP BY class_id, tanpa loop per siswa.
     */
    public function classRecap(Carbon $from, Carbon $to, ?array $classIds = null): Collection
    {
        $end = $this->effectiveEnd($to);
        $days = $this->hariEfektif($from, $to);

        $rows = Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->whereBetween('attendances.date', [$from->toDateString(), $end->toDateString()])
            ->when($classIds, fn ($q) => $q->whereIn('students.class_id', $classIds))
            ->groupBy('students.class_id')
            ->selectRaw('students.class_id as class_id, '.$this->statusSums())
            ->get()
            ->keyBy('class_id');

        return Kelas::withCount(['students as active_count' => fn ($q) => $q->where('status', 'aktif')])
            ->when($classIds, fn ($q) => $q->whereIn('id', $classIds))
            ->orderBy('name')
            ->get()
            ->map(function (Kelas $kelas) use ($rows, $days) {
                $row = $rows->get($kelas->id);

                return $this->decorateRecap($kelas->id, $kelas->name, $row, $days, $kelas->active_count);
            });
    }

    /**
     * Rekap per siswa: satu agregat GROUP BY student_id, lalu digabung dengan
     * daftar siswa aktif supaya siswa tanpa absensi tetap muncul (persen 0).
     */
    public function studentRecap(Carbon $from, Carbon $to, ?int $classId = null, ?int $studentId = null): Collection
    {
        $end = $this->effectiveEnd($to);
        $days = $this->hariEfektif($from, $to);

        $rows = Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->whereBetween('attendances.date', [$from->toDateString(), $end->toDateString()])
            ->when($classId, fn ($q) => $q->where('students.class_id', $classId))
            ->when($studentId, fn ($q) => $q->where('students.id', $studentId))
            ->groupBy('students.id')
            ->selectRaw('students.id as student_id, '.$this->statusSums())
            ->get()
            ->keyBy('student_id');

        return Student::active()
            ->with('kelas:id,name')
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($studentId, fn ($q) => $q->where('id', $studentId))
            ->orderBy('name')
            ->get(['id', 'name', 'class_id'])
            ->map(function (Student $student) use ($rows, $days) {
                $row = $rows->get($student->id);
                $hadir = (int) ($row->hadir ?? 0);
                $terlambat = (int) ($row->terlambat ?? 0);

                return [
                    'student_id' => $student->id,
                    'name' => $student->name,
                    'class_id' => $student->class_id,
                    'class_name' => $student->kelas?->name ?? '-',
                    'hadir' => $hadir,
                    'terlambat' => $terlambat,
                    'izin' => (int) ($row->izin ?? 0),
                    'sakit' => (int) ($row->sakit ?? 0),
                    'alpha' => (int) ($row->alpha ?? 0),
                    'persen' => $days > 0 ? round(($hadir + $terlambat) / $days * 100, 1) : null,
                ];
            });
    }

    /**
     * Peta tanggal => status untuk satu siswa (kalender).
     */
    public function attendanceMap(int $studentId, Carbon $from, Carbon $to): Collection
    {
        return Attendance::where('student_id', $studentId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->pluck('status', 'date')
            ->mapWithKeys(fn ($status, $date) => [Carbon::parse($date)->toDateString() => $status]);
    }

    /**
     * Peta student_id => absensi hari ini (status tabel guru).
     */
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
        $row = Attendance::whereDate('date', now())
            ->when($classId, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $classId)))
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId))
            ->selectRaw($this->statusSums())
            ->first();

        $scanned = (int) ($row->hadir ?? 0) + (int) ($row->terlambat ?? 0)
            + (int) ($row->izin ?? 0) + (int) ($row->sakit ?? 0) + (int) ($row->alpha ?? 0);

        return [
            'hadir' => (int) ($row->hadir ?? 0),
            'terlambat' => (int) ($row->terlambat ?? 0),
            'izin' => (int) ($row->izin ?? 0),
            'sakit' => (int) ($row->sakit ?? 0),
            'alpha' => (int) ($row->alpha ?? 0),
            'belum_scan' => max(0, $this->studentCount($classId, $studentId) - $scanned),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function monthPeriod(?string $month): array
    {
        $parsed = $month ? Carbon::createFromFormat('Y-m', $month)->startOfMonth() : now()->startOfMonth();

        return [$parsed->copy(), $parsed->copy()->endOfMonth()];
    }

    private function baseQuery(Carbon $from, ?int $classId, ?int $studentId, ?Carbon $to = null)
    {
        $end = $this->effectiveEnd($to ?? now());

        return Attendance::query()
            ->whereBetween('date', [$from->toDateString(), $end->toDateString()])
            ->when($classId, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $classId)))
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId));
    }

    private function statusSums(): string
    {
        return implode(', ', array_map(
            fn (string $status) => "SUM(CASE WHEN attendances.status = '{$status}' THEN 1 ELSE 0 END) as {$status}",
            ['hadir', 'terlambat', 'izin', 'sakit', 'alpha'],
        ));
    }

    private function decorateRecap(int $id, string $name, ?object $row, int $days, int $activeCount): object
    {
        $hadir = (int) ($row->hadir ?? 0);
        $terlambat = (int) ($row->terlambat ?? 0);

        return (object) [
            'class_id' => $id,
            'name' => $name,
            'active_count' => $activeCount,
            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'izin' => (int) ($row->izin ?? 0),
            'sakit' => (int) ($row->sakit ?? 0),
            'alpha' => (int) ($row->alpha ?? 0),
            'persen' => $days > 0 && $activeCount > 0
                ? round(($hadir + $terlambat) / ($days * $activeCount) * 100, 1)
                : null,
        ];
    }
}
