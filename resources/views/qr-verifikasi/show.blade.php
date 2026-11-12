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
          <p id="statusVerifikasi" class="alert alert-info" role="status">
            Izinkan penggunaan kamera. Ikuti instruksi untuk berkedip dan menoleh.
          </p>

          <div id="panelKamera" class="qr-camera mb-3">
            <video id="kameraVerifikasi" autoplay muted playsinline></video>
          </div>

          <div id="hasilVerifikasi" class="d-none text-center" role="status">
            <i class="bi bi-check-circle-fill text-success fs-1"></i>
            <h2 class="h4 mt-2">Kehadiran berhasil</h2>
            <p id="namaSiswa" class="mb-0"></p>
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
    const successPanel = document.getElementById('hasilVerifikasi');
    const nameElement = document.getElementById('namaSiswa');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const verificationUrl = @json($verificationUrl);
    const modelsUrl = @json($faceModelsUrl);
    let stream = null;
    let scanning = false;
    let blinkClosed = false;
    let blinkCompleted = false;
    let neutralYaw = null;

    function setStatus(message, type) {
      status.textContent = message;
      status.className = 'alert alert-' + type;
    }

    function stopCamera() {
      if (stream) {
        stream.getTracks().forEach(function (track) {
          track.stop();
        });
      }
    }

    function resetLiveness() {
      blinkClosed = false;
      blinkCompleted = false;
      neutralYaw = null;
      scanning = false;
      setStatus('Arahkan wajah ke kamera, berkedip, lalu menoleh sedikit.', 'info');
      window.setTimeout(scanFrame, 250);
    }

    function distanceBetween(first, second) {
      return Math.hypot(first.x - second.x, first.y - second.y);
    }

    function eyeAspectRatio(points) {
      return (distanceBetween(points[1], points[5]) + distanceBetween(points[2], points[4]))
        / (2 * distanceBetween(points[0], points[3]));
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
            descriptor: Array.from(descriptor),
            liveness_passed: true
          })
        });
        const result = await response.json();

        if (result.sukses) {
          nameElement.textContent = result.nama;
          cameraPanel.classList.add('d-none');
          successPanel.classList.remove('d-none');
          setStatus(result.pesan, 'success');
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
        resetLiveness();
        setStatus(result.pesan + attempts, 'warning');
      } catch (error) {
        resetLiveness();
        setStatus('Gagal menghubungi server. Periksa koneksi lalu coba kembali.', 'danger');
      }
    }

    async function scanFrame() {
      if (scanning) {
        return;
      }

      try {
        const detection = await faceapi.detectSingleFace(
          video,
          new faceapi.SsdMobilenetv1Options({ minConfidence: 0.5 })
        ).withFaceLandmarks().withFaceDescriptor();

        if (!detection) {
          setStatus('Wajah belum terdeteksi. Posisikan wajah di tengah kamera.', 'info');
          window.setTimeout(scanFrame, 300);

          return;
        }

        const points = detection.landmarks.positions;
        const leftEyeRatio = eyeAspectRatio(points.slice(36, 42));
        const rightEyeRatio = eyeAspectRatio(points.slice(42, 48));
        const eyeRatio = (leftEyeRatio + rightEyeRatio) / 2;
        const eyeCenter = (points[36].x + points[45].x) / 2;
        const eyeWidth = Math.max(1, points[45].x - points[36].x);
        const yaw = (points[30].x - eyeCenter) / eyeWidth;

        if (neutralYaw === null) {
          neutralYaw = yaw;
        }

        if (eyeRatio < 0.19) {
          blinkClosed = true;
        } else if (blinkClosed && eyeRatio > 0.23) {
          blinkCompleted = true;
        }

        if (!blinkCompleted) {
          setStatus('Berkedip satu kali untuk verifikasi.', 'info');
          window.setTimeout(scanFrame, 200);

          return;
        }

        if (Math.abs(yaw - neutralYaw) < 0.12) {
          setStatus('Berkedip terdeteksi. Sekarang menoleh sedikit ke kiri atau kanan.', 'info');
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
        setStatus('Kamera hanya dapat digunakan melalui HTTPS.', 'danger');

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
        resetLiveness();
      } catch (error) {
        setStatus('Kamera/model wajah gagal dimuat. Pastikan izin kamera aktif dan akses memakai HTTPS.', 'danger');
        stopCamera();
      }
    }

    window.addEventListener('beforeunload', stopCamera);
    startCamera();
  });
</script>
@endpush
