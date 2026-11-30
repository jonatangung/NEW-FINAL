<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JabatanGuru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JabatanGuruController extends Controller
{
    public function index(): View
    {
        return view('admin.jabatan-guru.index', [
            'jabatan' => JabatanGuru::withCount('teachers')->orderBy('nama')->paginate(15),
            'levels' => $this->levels(),
        ]);
    }

    public function create(): View
    {
        return view('admin.jabatan-guru.form', [
            'jabatanGuru' => new JabatanGuru,
            'levels' => $this->levels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        JabatanGuru::create($this->validatedData($request));

        return redirect()->route('admin.jabatan-guru.index')->with('success', 'Jabatan guru berhasil ditambahkan.');
    }

    public function edit(JabatanGuru $jabatanGuru): View
    {
        return view('admin.jabatan-guru.form', [
            'jabatanGuru' => $jabatanGuru,
            'levels' => $this->levels(),
        ]);
    }

    public function update(Request $request, JabatanGuru $jabatanGuru): RedirectResponse
    {
        $jabatanGuru->update($this->validatedData($request, $jabatanGuru));

        return redirect()->route('admin.jabatan-guru.index')->with('success', 'Jabatan guru berhasil diperbarui.');
    }

    public function destroy(JabatanGuru $jabatanGuru): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($jabatanGuru): bool {
            $jabatan = JabatanGuru::query()->lockForUpdate()->findOrFail($jabatanGuru->id);

            if ($jabatan->teachers()->exists()) {
                return false;
            }

            $jabatan->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Jabatan yang masih dipakai guru tidak dapat dihapus. Nonaktifkan jabatan tersebut.');
        }

        return redirect()->route('admin.jabatan-guru.index')->with('success', 'Jabatan guru berhasil dihapus.');
    }

    public function toggle(JabatanGuru $jabatanGuru): RedirectResponse
    {
        $jabatanGuru->update(['aktif' => ! $jabatanGuru->aktif]);

        $pesan = $jabatanGuru->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.jabatan-guru.index')->with('success', "Jabatan guru berhasil {$pesan}.");
    }

    /**
     * @return array<string, string>
     */
    private function levels(): array
    {
        return [
            JabatanGuru::LEVEL_SEMUA_KELAS => 'Semua kelas (read-only)',
            JabatanGuru::LEVEL_KELAS_SENDIRI => 'Kelas sendiri (read-only)',
            JabatanGuru::LEVEL_ABSENSI => 'Absensi (read-only)',
        ];
    }

    /**
     * @return array{nama: string, kode: string, level_akses: string}
     */
    private function validatedData(Request $request, ?JabatanGuru $jabatanGuru = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kode' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('jabatan_guru', 'kode')->ignore($jabatanGuru?->id),
            ],
            'level_akses' => ['required', Rule::in(JabatanGuru::LEVEL_AKSES)],
        ]);
    }
}
