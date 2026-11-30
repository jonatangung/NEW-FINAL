<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Models\Kelas;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(): View
    {
        return view('admin.classes.index', [
            'classes' => Kelas::withCount('students')->with('homeroomTeacher')->orderBy('name')->get(),
            'teachers' => Teacher::query()
                ->join('users', 'users.id', '=', 'teachers.user_id')
                ->orderBy('users.name')
                ->pluck('users.name', 'teachers.id'),
        ]);
    }

    public function create(): View
    {
        return view('admin.classes.form', [
            'kelas' => new Kelas,
            'teachers' => Teacher::query()
                ->join('users', 'users.id', '=', 'teachers.user_id')
                ->orderBy('users.name')
                ->pluck('users.name', 'teachers.id'),
        ]);
    }

    public function store(KelasRequest $request): RedirectResponse
    {
        Kelas::create($request->validated());

        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function edit(Kelas $class): View
    {
        return view('admin.classes.form', [
            'kelas' => $class,
            'teachers' => Teacher::query()
                ->join('users', 'users.id', '=', 'teachers.user_id')
                ->orderBy('users.name')
                ->pluck('users.name', 'teachers.id'),
        ]);
    }

    public function update(KelasRequest $request, Kelas $class): RedirectResponse
    {
        $class->update($request->validated());

        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $class): RedirectResponse
    {
        if ($class->students()->exists()) {
            return back()->withErrors(['class' => 'Kelas masih memiliki siswa dan tidak dapat dihapus.']);
        }

        $class->delete();

        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil dihapus.');
    }
}
