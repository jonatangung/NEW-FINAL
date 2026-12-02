@extends('layouts.public')

@section('title', 'Verifikasi Kehadiran')

@push('styles')
<style>
  .qr-camera {
    position: relative;
    max-width: 480px;
    overflow: hidden;
    border-radius: 8px;
    background: #000;
  }

  .qr-camera video {
    display: block;
    width: 100%;
    height: auto;
  }
</style>
@endpush

@section('content')
<div class="pagetitle">
  <h1>Verifikasi Kehadiran</h1>
</div>

<section class="section">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Sesi {{ $sesi->kelas?->name ?? 'Semua kelas' }}</h5>

          {{-- Langkah 1: input NIS --}}
          <div id="panelNis">
            <p class="text-muted">Masukkan NIS Anda untuk memulai verifikasi kehadiran.</p>
            <form id="formNis" class="mb-3">
              <label for="inputNis" class="form-label">NIS</label>
              <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                <input type="text" class="form-control" id="inputNis" name="nis" autocomplete="off"
                  placeholder="Contoh: 2026001" required autofocus>
                <button class="btn btn-primary" type="submit" id="tombolNis">Lanjut</button>
              </div>
            </form>
            <div id="hasilNis" class="alert alert-danger d-none" role="alert"></div>
          </div>

          {{-- Langkah 2: kamera + verifikasi wajah --}}
          <div id="panelWajah" class="d-none">
            <div id="sapaan" class="alert alert-success py-2"></div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <p id="statusVerifikasi" class="alert alert-info mb-0 flex-grow-1" role="status">
                Izinkan penggunaan kamera. Arahkan wajah ke kamera dan tahan posisi.
              </p>
              <span id="counterPercobaan" class="badge bg-primary ms-2">Percobaan: 1/5</span>
            </div>

            <div id="panelKamera" class="qr-camera mb-3 d-none">
              <video id="kameraVerifikasi" autoplay muted playsinline></video>
            </div>
          </div>

          <div id="hasilVerifikasi" class="d-none text-center" role="status">
            <i class="bi bi-check-circle-fill text-success fs-1"></i>
            <h2 class="h4 mt-2" id="judulSukses">Selamat datang!</h2>
            <span id="judulStatus" class="badge bg-success fs-6 mb-2 d-inline-block"></span>
            <p id="namaSiswa" class="mb-0"></p>
            <p id="detailSiswa" class="text-muted"></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ $faceApiUrl }}"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const video = document.getElementById('kameraVerifikasi');
    const status = document.getElementById('statusVerifikasi');
    const cameraPanel = document.getElementById('panelKamera');
    const panelNis = document.getElementById('panelNis');
    const panelWajah = document.getElementById('panelWajah');
    const formNis = document.getElementById('formNis');
    const inputNis = document.getElementById('inputNis');
    const tombolNis = document.getElementById('tombolNis');
    const hasilNis = document.getElementById('hasilNis');
    const sapaan = document.getElementById('sapaan');
    const successPanel = document.getElementById('hasilVerifikasi');
    const nameElement = document.getElementById('namaSiswa');
    const detailElement = document.getElementById('detailSiswa');
    const counterPercobaan = document.getElementById('counterPercobaan');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const verificationUrl = @json($verificationUrl);
    const cekNisUrl = @json($cekNisUrl);
    const modelsUrl = @json($faceModelsUrl);
    let stream = null;
    let scanning = false;
    let stableFrames = 0;
    let nisAktif = null;
    let namaAktif = null;
    let siap = false;
    let percobaan = 1;
    const MAX_PERCOBAAN = 5;

    function setStatus(message, type) {
      status.textContent = message;
      status.className = 'alert alert-' + type;
    }

    function setHasilNis(pesan) {
      hasilNis.textContent = pesan;
      hasilNis.classList.remove('d-none');
    }

    // Langkah 1: kirim NIS ke server, baru setelah valid baru buka kamera
    formNis.addEventListener('submit', async function (event) {
      event.preventDefault();

      const nis = inputNis.value.trim();

      if (nis === '') {
        inputNis.focus();
        return;
      }

      tombolNis.disabled = true;
      hasilNis.classList.add('d-none');

      try {
        const response = await fetch(cekNisUrl, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ nis: nis })
        });
        const result = await response.json().catch(function () { return null; });

        if (!response.ok || !result || !result.sukses) {
          setHasilNis((result && (result.pesan || result.message)) || 'NIS tidak dikenali. Periksa kembali.');
          tombolNis.disabled = false;
          inputNis.select();
          return;
        }

        nisAktif = nis;
        namaAktif = result.nama;
        percobaan = 1;
        updateCounter();
        panelNis.classList.add('d-none');
        panelWajah.classList.remove('d-none');
        sapaan.textContent = 'Halo, ' + result.nama + '! (' + result.kelas + ')';
        startCamera();
      } catch (error) {
        setHasilNis('Gagal terhubung ke server. Periksa koneksi lalu coba lagi.');
        tombolNis.disabled = false;
      }
    });

    function stopCamera() {
      if (stream) {
        stream.getTracks().forEach(function (track) {
          track.stop();
        });
      }
    }

    function resetLiveness() {
      stableFrames = 0;
      scanning = false;
      setStatus('Arahkan wajah ke kamera dan tahan posisi.', 'info');
      updateCounter();
      window.setTimeout(scanFrame, 250);
    }

    function updateCounter() {
      counterPercobaan.textContent = 'Percobaan: ' + percobaan + '/' + MAX_PERCOBAAN;
    }

    async function verifyDescriptor(descriptor) {
      scanning = true;
      setStatus('Memeriksa kecocokan wajah…', 'info');

      try {
        const response = await fetch(verificationUrl, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({
            nis: nisAktif,
            descriptor: Array.from(descriptor),
            liveness_passed: true
          })
        });
        let result = null;

        try {
          result = await response.json();
        } catch (parseError) {
          setStatus('Respons server tidak valid (HTTP ' + response.status + '). Muat ulang halaman lalu coba lagi.', 'danger');
          stopCamera();

          return;
        }

        if (result.sukses) {
          nameElement.textContent = result.nama;
          detailElement.textContent = 'NIS ' + (result.nis || nisAktif) + ' · Kelas ' + (result.kelas || '-');
          document.getElementById('judulStatus').textContent = result.status === 'terlambat' ? 'TERLAMBAT' : 'HADIR';
          document.getElementById('judulStatus').className = 'badge fs-6 ' + (result.status === 'terlambat' ? 'bg-warning text-dark' : 'bg-success');
          panelWajah.classList.add('d-none');
          successPanel.classList.remove('d-none');
          setStatus(result.pesan, 'success');
          stopCamera();

          return;
        }

        if (response.status === 419) {
          setStatus('Sesi halaman kedaluwarsa. Muat ulang halaman ini lalu scan ulang NIS.', 'danger');
          stopCamera();

          return;
        }

        if (response.status === 429) {
          setStatus(result.pesan, 'danger');
          stopCamera();

          return;
        }

        if (response.status === 409) {
          setStatus(result.pesan, 'warning');
          stopCamera();

          return;
        }

        if (!response.ok) {
          setStatus(result.message || result.pesan || 'Sesi verifikasi tidak lagi tersedia.', 'danger');
          stopCamera();

          return;
        }

        if (typeof result.percobaan_tersisa === 'number' && result.percobaan_tersisa === 0) {
          setStatus(result.pesan + ' Tidak ada percobaan tersisa.', 'danger');
          stopCamera();

          return;
        }

        const attempts = typeof result.percobaan_tersisa === 'number'
          ? ' Sisa percobaan: ' + result.percobaan_tersisa + '.'
          : '';
        percobaan = MAX_PERCOBAAN - (typeof result.percobaan_tersisa === 'number' ? result.percobaan_tersisa : MAX_PERCOBAAN - 1);
        resetLiveness();
        setStatus(result.pesan + attempts, 'warning');
      } catch (error) {
        resetLiveness();
        setStatus('Gagal menghubungi server. Periksa koneksi lalu coba kembali.', 'danger');
      }
    }

    async function scanFrame() {
      if (scanning || !siap) {
        return;
      }

      try {
        const detection = await faceapi.detectSingleFace(
          video,
          new faceapi.SsdMobilenetv1Options({ minConfidence: 0.5 })
        ).withFaceLandmarks().withFaceDescriptor();

        if (!detection) {
          stableFrames = 0;
          setStatus('Wajah belum terdeteksi. Posisikan wajah di tengah kamera.', 'info');
          window.setTimeout(scanFrame, 300);

          return;
        }

        // Wajah harus terdeteksi stabil di beberapa frame berturut-turut (~1 detik)
        stableFrames += 1;

        if (stableFrames < 5) {
          setStatus('Tahan wajah tetap menghadap kamera… (' + stableFrames + '/5)', 'info');
          window.setTimeout(scanFrame, 200);

          return;
        }

        await verifyDescriptor(detection.descriptor);
      } catch (error) {
        setStatus('Model wajah gagal dijalankan. Muat ulang halaman atau gunakan HTTPS.', 'danger');
        stopCamera();
      }
    }

    async function startCamera() {
      const localHost = ['localhost', '127.0.0.1', '::1'].includes(window.location.hostname);

      if (!window.isSecureContext && !localHost) {
        setStatus('Kamera hanya dapat digunakan melalui HTTPS atau localhost.', 'danger');

        return;
      }

      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.faceapi) {
        setStatus('Kamera atau model wajah tidak tersedia pada perangkat ini.', 'danger');

        return;
      }

      try {
        setStatus('Memuat model wajah dan kamera…', 'info');
        await Promise.all([
          faceapi.nets.ssdMobilenetv1.loadFromUri(modelsUrl),
          faceapi.nets.faceLandmark68Net.loadFromUri(modelsUrl),
          faceapi.nets.faceRecognitionNet.loadFromUri(modelsUrl)
        ]);
        stream = await navigator.mediaDevices.getUserMedia({
          video: { width: 480, height: 360, facingMode: 'user' },
          audio: false
        });
        video.srcObject = stream;
        await video.play();
        cameraPanel.classList.remove('d-none');
        siap = true;
        resetLiveness();
      } catch (error) {
        setStatus('Kamera/model wajah gagal dimuat. Pastikan izin kamera aktif dan akses memakai HTTPS.', 'danger');
        stopCamera();
      }
    }

    window.addEventListener('beforeunload', stopCamera);
  });
</script>
@endpush
