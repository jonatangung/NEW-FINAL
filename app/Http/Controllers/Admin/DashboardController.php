<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Kelas;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(): View
    {
        return auth()->user()->hasRole('kepsek') ? $this->kepsek() : $this->admin();
    }

    private function admin(): View
    {
        [$from, $to] = $this->reports->monthPeriod(null);
        $today = $this->reports->todayCounts();

        return view('admin.dashboard', [
            'jumlahSiswa' => Student::active()->count(),
            'jumlahGuru' => Teacher::count(),
            'jumlahKelas' => Kelas::count(),
            'today' => $today,
            'belumWajah' => Student::active()->whereDoesntHave('faceSamples')->count(),
            'logGagal' => AttendanceLog::where('result', '!=', 'success')
                ->with('student')
                ->latest('id')
                ->limit(10)
                ->get(),
            'lastProcessed' => Setting::get('last_processed_date'),
            'persenBulanIni' => $this->reports->persenHadir($from, $to),
            'trend' => $this->monthlyTrend(),
        ]);
    }

    private function kepsek(): View
    {
        [$from, $to] = $this->reports->monthPeriod($this->requestedMonth());
        $recap = $this->reports->classRecap($from, $to);
        $today = $this->reports->todayCounts();
        $jumlahSiswa = $this->reports->studentCount();

        $persenHariIni = $this->reports->isSchoolDay(now()) && $jumlahSiswa > 0
            ? round(($today['hadir'] + $today['terlambat']) / $jumlahSiswa * 100, 1)
            : null;

        return view('admin.dashboard-kepsek', [
            'month' => $from->format('Y-m'),
            'from' => $from,
            'to' => $to,
            'bulanTersedia' => $this->availableMonths(),
            'persenHariIni' => $persenHariIni,
            'persenBulan' => $this->reports->persenHadir($from, $to),
            'hariEfektif' => $this->reports->hariEfektif($from, $to),
            'today' => $today,
            'recap' => $recap,
            'chartKelas' => $recap->map(fn ($r) => ['name' => $r->name, 'persen' => $r->persen ?? 0])->values(),
            'trenHarian' => $this->dailyTrend($from, $to),
            'kelasTerendah' => $recap->filter(fn ($r) => $r->persen !== null)->sortBy('persen')->take(5)->values(),
            'alphaTerbanyak' => $this->reports->studentRecap($from, $to)
                ->filter(fn ($r) => $r['alpha'] > 0)
                ->sortByDesc('alpha')
                ->take(10)
                ->values(),
        ]);
    }

    /**
     * @return array{labels: list<string>, series: list<array{name: string, data: list<int>}>}
     */
    private function dailyTrend(Carbon $from, Carbon $to): array
    {
        $harian = $this->reports->dailySummary($from, $to);

        return [
            'labels' => $harian->keys()
                ->map(fn ($date) => Carbon::parse($date)->translatedFormat('d/m'))
                ->values()
                ->all(),
            'series' => collect(['hadir', 'terlambat', 'izin', 'sakit', 'alpha'])
                ->map(fn (string $status) => [
                    'name' => ucfirst($status),
                    'data' => $harian->pluck($status)->map(fn ($value) => (int) $value)->values()->all(),
                ])
                ->all(),
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<float|null>}
     */
    private function monthlyTrend(): array
    {
        $labels = [];
        $values = [];

        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonthsNoOverflow($i)->startOfMonth();
            $labels[] = ucfirst($start->translatedFormat('F Y'));
            $values[] = $this->reports->persenHadir($start, $start->copy()->endOfMonth());
        }

        return ['labels' => $labels, 'values' => $values];
    }

    private function requestedMonth(): ?string
    {
        $month = request()->query('month');

        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : null;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function availableMonths(): array
    {
        return collect(range(0, 11))
            ->map(fn (int $i) => now()->subMonthsNoOverflow($i)->startOfMonth())
            ->map(fn (Carbon $m) => ['value' => $m->format('Y-m'), 'label' => ucfirst($m->translatedFormat('F Y'))])
            ->all();
    }
}
