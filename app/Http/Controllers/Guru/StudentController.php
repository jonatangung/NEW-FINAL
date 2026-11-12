<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    // Daftar siswa pada kelas binaan guru, read-only
    public function index(Request $request): View
    {
        $user = $request->user();
        $guru = $user->teacher;

        if (! $guru) {
            abort(403, 'Anda belum terhubung sebagai guru.');
        }

        $kelasList = $guru->homeroomClasses()->orderBy('name')->get();

        if ($kelasList->isEmpty()) {
            abort(403, 'Anda belum menjadi wali kelas.');
        }

        $students = Student::visibleTo($user)
            ->with('kelas')
            ->when($request->filled('q'), fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')
                    ->orWhere('nis', 'like', '%'.$request->string('q').'%')
            ))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('class_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $statusHariIni = $this->reports->todayStatusMap();

        return view('guru.students.index', [
            'students' => $students,
            'kelasList' => $kelasList,
            'statusHariIni' => $statusHariIni,
            'q' => $request->string('q')->toString(),
            'statusFilter' => $request->string('status')->toString(),
        ]);
    }
}
