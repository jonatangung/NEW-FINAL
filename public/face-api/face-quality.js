(function (global) {
  'use strict';

  function inspect(video, detections) {
    if (detections.length !== 1) {
      return {
        valid: false,
        message: detections.length === 0
          ? 'Wajah tidak terdeteksi.'
          : 'Pastikan hanya satu wajah terlihat di kamera.'
      };
    }

    var detection = detections[0];
    var box = detection.detection.box;
    var confidence = detection.detection.score;

    if (confidence <= 0.85) {
      return { valid: false, message: 'Deteksi wajah belum cukup jelas (confidence harus > 0,85).' };
    }

    if (box.width < 90 || box.height < 90) {
      return { valid: false, message: 'Dekatkan wajah ke kamera.' };
    }

    var canvas = document.createElement('canvas');
    canvas.width = 64;
    canvas.height = 64;
    var context = canvas.getContext('2d', { willReadFrequently: true });

    if (!context || video.readyState < 2) {
      return { valid: false, message: 'Kamera belum siap.' };
    }

    context.drawImage(video, box.x, box.y, box.width, box.height, 0, 0, 64, 64);
    var pixels = context.getImageData(0, 0, 64, 64).data;
    var grayscale = new Float32Array(64 * 64);
    var brightness = 0;

    for (var pixel = 0; pixel < grayscale.length; pixel++) {
      var offset = pixel * 4;
      var value = 0.299 * pixels[offset] + 0.587 * pixels[offset + 1] + 0.114 * pixels[offset + 2];
      grayscale[pixel] = value;
      brightness += value;
    }

    brightness /= grayscale.length;
    if (brightness < 40) {
      return { valid: false, message: 'Wajah terlalu gelap. Tambahkan pencahayaan.' };
    }

    if (brightness > 220) {
      return { valid: false, message: 'Wajah terlalu terang. Kurangi cahaya langsung ke kamera.' };
    }

    var laplacianMean = 0;
    var laplacianSquaredMean = 0;
    var count = 0;

    for (var y = 1; y < 63; y++) {
      for (var x = 1; x < 63; x++) {
        var index = y * 64 + x;
        var laplacian = 4 * grayscale[index]
          - grayscale[index - 1]
          - grayscale[index + 1]
          - grayscale[index - 64]
          - grayscale[index + 64];

        laplacianMean += laplacian;
        laplacianSquaredMean += laplacian * laplacian;
        count++;
      }
    }

    laplacianMean /= count;
    var sharpness = laplacianSquaredMean / count - laplacianMean * laplacianMean;

    if (sharpness < 18) {
      return { valid: false, message: 'Wajah tampak blur. Tahan posisi dan fokuskan kamera.' };
    }

    return {
      valid: true,
      message: 'Wajah jelas dan siap.',
      detection: detection,
      box: box,
      confidence: confidence
    };
  }

  function isStable(previous, current, width, height) {
    if (!previous || !current) {
      return true;
    }

    var previousCenterX = previous.x + previous.width / 2;
    var previousCenterY = previous.y + previous.height / 2;
    var currentCenterX = current.x + current.width / 2;
    var currentCenterY = current.y + current.height / 2;
    var centerDistance = Math.sqrt(
      Math.pow((currentCenterX - previousCenterX) / width, 2)
      + Math.pow((currentCenterY - previousCenterY) / height, 2)
    );
    var widthChange = Math.abs(current.width - previous.width) / previous.width;
    var heightChange = Math.abs(current.height - previous.height) / previous.height;

    return centerDistance <= 0.08 && widthChange <= 0.2 && heightChange <= 0.2;
  }

  global.AttendanceFaceQuality = {
    inspect: inspect,
    isStable: isStable
  };
})(window);
