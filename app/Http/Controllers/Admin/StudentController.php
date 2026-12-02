<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudentRequest;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::query()
            ->with('kelas')
            ->when($request->filled('q'), fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')
                    ->orWhere('nis', 'like', '%'.$request->string('q').'%')
            ))
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->integer('class_id')))
            ->orderBy('nis')
            ->paginate(15)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'classes' => Kelas::orderBy('name')->pluck('name', 'id'),
            'candidateUsers' => $this->candidateUsers(),
            'candidateUsersFor' => fn (?int $currentUserId = null) => $this->candidateUsers($currentUserId),
        ]);
    }

    public function create(): View
    {
        return view('admin.students.form', [
            'student' => new Student,
            'classes' => Kelas::orderBy('name')->pluck('name', 'id'),
            'candidateUsers' => $this->candidateUsers(),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $this->authorize('create', Student::class);

        Student::create($request->validated());

        return redirect()->route('admin.students.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    public function edit(Student $student): View
    {
        return view('admin.students.form', [
            'student' => $student,
            'classes' => Kelas::orderBy('name')->pluck('name', 'id'),
            'candidateUsers' => $this->candidateUsers($student->user_id),
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $this->authorize('update', $student);

        $student->update($request->validated());

        return redirect()->route('admin.students.index')->with('success', 'Siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $this->authorize('delete', $student);

        $student->delete();

        return redirect()->route('admin.students.index')->with('success', 'Siswa berhasil dihapus.');
    }

    private function candidateUsers(?int $currentUserId = null)
    {
        return User::where('role', 'siswa')
            ->where(fn ($q) => $q->whereDoesntHave('student')->orWhere('id', $currentUserId))
            ->orderBy('name')
            ->pluck('name', 'id');
    }
}
