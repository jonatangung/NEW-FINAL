<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentFaceSample;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FaceEnrollmentController extends Controller
{
    // Menampilkan siswa satu kelas beserta status data wajahnya
    public function index(Request $request)
    {
        $request->validate([
            'class_id' => 'nullable|integer|exists:classes,id',
        ]);

        $daftarKelas = Kelas::orderBy('name')->get();
        $kelas = null;
        $siswa = collect();

        if ($request->class_id) {
            $kelas = Kelas::find($request->class_id);
            $siswa = Student::where('class_id', $kelas->id)
                ->withCount('faceSamples')
                ->orderBy('name')
                ->get();
        }

        return view('admin.face-enrollment.index', compact('daftarKelas', 'kelas', 'siswa'));
    }

    // Halaman pendaftaran wajah untuk satu siswa
    public function edit(Student $student)
    {
        $jumlahSampel = $student->faceSamples()->count();

        return view('admin.face-enrollment.enroll', compact('student', 'jumlahSampel'));
    }

    // Menyimpan descriptor wajah dari browser, data lama ditimpa saat daftar ulang
    public function update(Request $request, Student $student)
    {
        $request->validate([
            'sampel' => 'required|array|min:3|max:5',
            'sampel.*' => 'array|size:128',
            'sampel.*.*' => 'numeric',
        ]);

        DB::transaction(function () use ($request, $student) {
            $student->faceSamples()->delete();

            foreach (array_values($request->sampel) as $urut => $descriptor) {
                StudentFaceSample::create([
                    'student_id' => $student->id,
                    'urut' => $urut,
                    'descriptor' => $descriptor,
                ]);
            }
        });

        return response()->json([
            'sukses' => true,
            'pesan' => 'Data wajah '.$student->name.' tersimpan ('.count($request->sampel).' sampel).',
            'kembali' => route('admin.face-enrollment.index', ['class_id' => $student->class_id]),
        ]);
    }

    // Menghapus seluruh sampel wajah siswa
    public function destroy(Student $student)
    {
        $student->faceSamples()->delete();

        return redirect()->route('admin.face-enrollment.index', ['class_id' => $student->class_id])
            ->with('success', 'Data wajah '.$student->name.' telah dihapus.');
    }
}
