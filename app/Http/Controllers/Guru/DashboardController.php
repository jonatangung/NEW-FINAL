<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Student;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(): View
    {
        $kelas = auth()->user()->teacher?->homeroomClasses()->orderBy('name')->first();

        if (! $kelas) {
            return view('guru.dashboard', ['kelas' => null]);
        }

        [$from, $to] = $this->reports->monthPeriod(null);
        $today = $this->reports->todayCounts($kelas->id);
        $statusHariIni = $this->reports->todayStatusMap($kelas->id);
        $recap = $this->reports->studentRecap($from, $to, $kelas->id)->keyBy('student_id');

        $students = Student::active()
            ->where('class_id', $kelas->id)
            ->orderBy('name')
            ->get(['id', 'nis', 'name', 'class_id', 'face_enrolled_at']);

        $perhatian = $recap
            ->filter(fn (array $r) => $r['alpha'] >= 3 || ($r['persen'] !== null && $r['persen'] < 75))
            ->sortByDesc('alpha')
            ->values();

        return view('guru.dashboard', [
            'kelas' => $kelas,
            'from' => $from,
            'to' => $to,
            'today' => $today,
            'students' => $students,
            'statusHariIni' => $statusHariIni,
            'recap' => $recap,
            'perhatian' => $perhatian,
            'rekapKelas' => $this->reports->classRecap($from, $to, [$kelas->id])->first(),
            'izinPending' => LeaveRequest::visibleTo(auth()->user())->where('status', 'pending')->count(),
        ]);
    }
}
