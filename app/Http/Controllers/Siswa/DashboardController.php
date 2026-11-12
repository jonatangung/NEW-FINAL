<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Services\ReportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(): View
    {
        $student = auth()->user()->student;

        if (! $student) {
            return view('siswa.dashboard', ['student' => null]);
        }

        [$from, $to] = $this->reports->monthPeriod(null);
        $rekap = $this->reports->studentRecap($from, $to, null, $student->id)->first();
        $kalender = $this->reports->attendanceMap($student->id, $from, $to);

        return view('siswa.dashboard', [
            'student' => $student,
            'from' => $from,
            'to' => $to,
            'absenHariIni' => Attendance::where('student_id', $student->id)->whereDate('date', now())->first(),
            'today' => $this->reports->todayCounts(null, $student->id),
            'rekap' => $rekap,
            'hariEfektif' => $this->reports->hariEfektif($from, $to),
            'kalender' => $this->calendarGrid($from, $to, $kalender),
            'riwayat' => Attendance::where('student_id', $student->id)
                ->orderByDesc('date')
                ->limit(10)
                ->get(),
            'pengajuan' => LeaveRequest::visibleTo(auth()->user())
                ->orderByDesc('date_from')
                ->limit(20)
                ->get(),
        ]);
    }

    /**
     * Kisi kalender Senin–Minggu untuk satu bulan.
     *
     * @param  Collection<string, string>  $map
     * @return list<list<array{date: string, day: int, inMonth: bool, isToday: bool, status: string|null}>>
     */
    private function calendarGrid(Carbon $from, Carbon $to, Collection $map): array
    {
        $start = $from->copy()->subDays(($from->dayOfWeek + 6) % 7);
        $end = $to->copy()->addDays(6 - (($to->dayOfWeek + 6) % 7));
        $cells = [];

        while ($start->lte($end)) {
            $cells[] = [
                'date' => $start->toDateString(),
                'day' => $start->day,
                'inMonth' => $start->month === $from->month,
                'isToday' => $start->isToday(),
                'status' => $map[$start->toDateString()] ?? null,
            ];

            $start->addDay();
        }

        return array_chunk($cells, 7);
    }
}
