<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TeacherRequest;
use App\Models\JabatanGuru;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(): View
    {
        return view('admin.teachers.index', [
            'teachers' => Teacher::query()
                ->join('users', 'users.id', '=', 'teachers.user_id')
                ->orderBy('users.name')
                ->select('teachers.*')
                ->with('user', 'homeroomClasses', 'jabatanGuru')
                ->get(),
            'candidateUsers' => $this->candidateUsers(),
            'candidateUsersFor' => fn (?int $currentUserId = null) => $this->candidateUsers($currentUserId),
            'jabatanAktif' => JabatanGuru::query()->where('aktif', true)->orderBy('nama')->get(),
            'jabatanNonaktifTerpilih' => collect(),
        ]);
    }

    public function create(): View
    {
        return view('admin.teachers.form', [
            'teacher' => new Teacher,
            'candidateUsers' => $this->candidateUsers(),
            'jabatanAktif' => JabatanGuru::query()->where('aktif', true)->orderBy('nama')->get(),
            'jabatanNonaktifTerpilih' => collect(),
        ]);
    }

    public function store(TeacherRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $jabatanIds = $data['jabatan_ids'] ?? [];
        unset($data['jabatan_ids']);

        $teacher = Teacher::create($data);
        $teacher->jabatanGuru()->sync($jabatanIds);

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function edit(Teacher $teacher): View
    {
        return view('admin.teachers.form', [
            'teacher' => $teacher->load('jabatanGuru'),
            'candidateUsers' => $this->candidateUsers($teacher->user_id),
            'jabatanAktif' => JabatanGuru::query()->where('aktif', true)->orderBy('nama')->get(),
            'jabatanNonaktifTerpilih' => $teacher->jabatanGuru->where('aktif', false),
        ]);
    }

    public function update(TeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $data = $request->validated();
        $jabatanIds = $data['jabatan_ids'] ?? null;
        unset($data['jabatan_ids']);

        $teacher->update($data);

        if ($jabatanIds !== null) {
            $jabatanNonaktifTerpilih = $teacher->jabatanGuru()
                ->where('aktif', false)
                ->pluck('jabatan_guru.id')
                ->all();

            $teacher->jabatanGuru()->sync(array_unique([...$jabatanIds, ...$jabatanNonaktifTerpilih]));
        }

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru berhasil dihapus.');
    }

    private function candidateUsers(?int $currentUserId = null)
    {
        return User::where('role', 'guru')
            ->where(fn ($q) => $q->whereDoesntHave('teacher')->orWhere('id', $currentUserId))
            ->orderBy('name')
            ->pluck('name', 'id');
    }
}
