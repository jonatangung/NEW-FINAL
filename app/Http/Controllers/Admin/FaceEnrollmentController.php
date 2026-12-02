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
                ->withMax('faceSamples', 'created_at')
                ->orderBy('name')
                ->get();
        }

        return view('admin.face-enrollment.index', compact('daftarKelas', 'kelas', 'siswa'));
    }

    // Halaman pendaftaran wajah untuk satu siswa
    public function edit(Student $student)
    {
        $jumlahSampel = $student->faceSamples()->count();
        $student->setAttribute('face_samples_max_created_at', $student->faceSamples()->max('created_at'));

        return view('admin.face-enrollment.enroll', compact('student', 'jumlahSampel'));
    }

    // Menyimpan descriptor wajah dari browser, data lama ditimpa saat daftar ulang
    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'sampel' => ['required', 'array', 'min:3', 'max:5'],
            'sampel.*' => ['required', 'array', 'size:128'],
            'sampel.*.*' => ['required', 'numeric', 'between:-2,2'],
        ]);

        foreach ($validated['sampel'] as $descriptor) {
            foreach ($descriptor as $coordinate) {
                if (! is_finite((float) $coordinate)) {
                    return response()->json([
                        'message' => 'Descriptor wajah berisi angka yang tidak valid.',
                    ], 422);
                }
            }
        }

        DB::transaction(function () use ($validated, $student) {
            $student->faceSamples()->delete();

            foreach (array_values($validated['sampel']) as $urut => $descriptor) {
                StudentFaceSample::create([
                    'student_id' => $student->id,
                    'urut' => $urut,
                    'descriptor' => $descriptor,
                ]);
            }
        });

        return response()->json([
            'sukses' => true,
            'pesan' => 'Data wajah '.$student->name.' tersimpan ('.count($validated['sampel']).' sampel).',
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
