<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SesiAbsensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SesiAbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $sesi = SesiAbsensi::with('kelas')
            ->where('petugas_id', $request->user()->id)
            ->where('status', 'aktif')
            ->where('expired_at', '>', now())
            ->latest('id')
            ->first();

        $qrCodeDataUri = null;

        if ($sesi) {
            $verificationUrl = url('/verifikasi/'.$sesi->token);
            $qrCode = QrCode::format('svg')
                ->size(280)
                ->margin(1)
                ->generate($verificationUrl);

            $qrCodeDataUri = 'data:image/svg+xml;base64,'.base64_encode((string) $qrCode);
        }

        return view('petugas.qr-verifikasi.index', [
            'daftarKelas' => Kelas::orderBy('name')->get(),
            'sesi' => $sesi,
            'qrCodeDataUri' => $qrCodeDataUri,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $sesiAktif = SesiAbsensi::query()
            ->where('petugas_id', $request->user()->id)
            ->where('status', 'aktif')
            ->where('expired_at', '>', now())
            ->exists();

        if ($sesiAktif) {
            return back()->with('error', 'Tutup sesi aktif sebelum membuat sesi baru.');
        }

        SesiAbsensi::create([
            'kelas_id' => $validated['kelas_id'] ?? null,
            'petugas_id' => $request->user()->id,
            'token' => bin2hex(random_bytes(32)),
            'tanggal' => today(),
            'expired_at' => now()->addMinutes(15),
            'status' => 'aktif',
        ]);

        return redirect()->route('petugas.qr-verifikasi.index')
            ->with('success', 'Sesi QR verifikasi berhasil dibuat.');
    }

    public function close(Request $request, int $sesiAbsensi): RedirectResponse
    {
        $sesi = SesiAbsensi::query()
            ->where('petugas_id', $request->user()->id)
            ->findOrFail($sesiAbsensi);

        if ($sesi->status === 'aktif') {
            $sesi->update(['status' => 'ditutup']);
        }

        return redirect()->route('petugas.qr-verifikasi.index')
            ->with('success', 'Sesi QR verifikasi berhasil ditutup.');
    }
}
