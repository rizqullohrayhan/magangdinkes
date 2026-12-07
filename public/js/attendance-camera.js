(/** Initialize attendance camera and GPS controls within [data-attendance-capture]. */ () => {
  const panel = document.querySelector('[data-attendance-capture]');
  if (!panel) return;
  const form = panel.querySelector('[data-attendance-submit][data-allowed="1"]');
  const feedback = panel.querySelector('[data-attendance-feedback]');
  const geo = panel.querySelector('[data-geo-state]');
  const refreshGeo = panel.querySelector('[data-geo-refresh]');
  const live = panel.dataset.photoMode === 'live_camera';
  const start = panel.querySelector('[data-camera-start]');
  const take = panel.querySelector('[data-camera-take]');
  const retry = panel.querySelector('[data-camera-retry]');
  const video = panel.querySelector('[data-camera-video]');
  const canvas = panel.querySelector('[data-camera-canvas]');
  const viewport = panel.querySelector('[data-camera-viewport]');
  const preview = panel.querySelector('[data-camera-preview]');
  const ready = Boolean(window.location.protocol === 'https:' && window.isSecureContext && navigator.mediaDevices?.getUserMedia);
  let stream, token, photo, coords, previewUrl, expiry;
  let cameraBusy = false, sending = false, capturing = false;

  /**
   * Set the attendance feedback text and its error color.
   *
   * @param {string} text Feedback message to display.
   * @param {boolean} error Whether to display error styling.
   */
  const message = (text, error = true) => {
    feedback.textContent = text;
    feedback.classList.toggle('text-danger', error);
  };
  /** Enable controls according to GPS, camera token, photo and submission state. */
  const sync = () => {
    if (form) form.querySelector('button').disabled = sending || !coords || (live && (!photo || !token));
    if (!live) return;
    start.disabled = !form || !ready || cameraBusy || Boolean(stream) || sending;
    take.disabled = !stream || !token || video.readyState < 2 || Boolean(photo) || capturing || sending || cameraBusy;
    retry.disabled = !stream || (token && !photo) || capturing || sending || cameraBusy;
  };
  /** Clear the captured photo, revoke its preview URL and show the live video again. */
  const clearPhoto = () => {
    photo = null;
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    preview.hidden = true;
    preview.removeAttribute('src');
    video.hidden = false;
  };
  /** Stop the camera, discard its token and cancel the expiry timer. */
  const release = () => {
    stream?.getTracks().forEach(/** Stop the supplied MediaStreamTrack. */ track => track.stop());
    stream = null;
    token = null;
    if (video) video.srcObject = null;
    clearTimeout(expiry);
  };
  /**
   * Build JSON and CSRF headers from the attendance form token.
   *
   * @returns {Object} JSON and CSRF request headers.
   */
  const headers = () => ({ Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value });
  /**
   * Request a single-use token from the form endpoint, reset the preview and schedule local expiry.
   *
   * @returns {Promise<void>} Resolves after the control state has been updated.
   */
  const getToken = async () => {
    clearTimeout(expiry);
    token = null;
    clearPhoto();
    const response = await fetch(form.dataset.tokenUrl, { method: 'POST', headers: headers(), cache: 'no-store' });
    if (!response.ok) throw new Error('Token kamera tidak tersedia.');
    token = (await response.json()).token;
    expiry = setTimeout(/** Clear the expired capture and prompt the user to retake the photo. */ () => {
      token = null;
      clearPhoto();
      message('Sesi kamera habis. Pilih Ulangi untuk mengambil foto baru.');
      sync();
    }, 5 * 60 * 1000);
  };

  document.addEventListener('dragover', /** Suppress the document dragover default while the attendance capture panel is mounted. */ event => event.preventDefault());
  document.addEventListener('drop', /** Suppress the document drop default while the attendance capture panel is mounted. */ event => event.preventDefault());
  document.addEventListener('paste', /** On paste, block files and image clipboard entries on the capture page. */ event => {
    if ([...(event.clipboardData?.items ?? [])].some(/** Identify clipboard files and image MIME types. */ item => item.kind === 'file' || item.type.startsWith('image/'))) {
      event.preventDefault();
    }
  });

  if (live) {
    if (!ready && form) message('Kamera tidak tersedia. Buka halaman lewat HTTPS dan izinkan kamera, atau gunakan Koreksi Presensi.');
    start.addEventListener('click', /** On camera start click, open the front video stream and request a token after playback starts. */ async () => {
      cameraBusy = true;
      sync();
      try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        stream.getVideoTracks().forEach(/** Register an ended listener on each video track. */ track => track.addEventListener('ended', /** On video track end, release the capture and show the disconnect message. */ () => {
          clearPhoto();
          release();
          viewport.hidden = true;
          message('Kamera terputus. Aktifkan kembali kamera atau gunakan Koreksi Presensi.');
          sync();
        }));
        video.srcObject = stream;
        viewport.hidden = false;
        await video.play();
        await getToken();
        message('Kamera siap. Pilih Ambil Foto.', false);
      } catch {
        release();
        viewport.hidden = true;
        message('Kamera gagal diaktifkan. Izinkan kamera dan buka lewat HTTPS, atau gunakan Koreksi Presensi.');
      } finally {
        cameraBusy = false;
        sync();
      }
    });
    video.addEventListener('loadeddata', sync);
    take.addEventListener('click', /** On take click, copy the live video frame to canvas at up to 1,280 pixels wide and request a JPEG. */ () => {
      if (!video.videoWidth) return;
      const capture = token;
      capturing = true;
      sync();
      const scale = Math.min(1, 1280 / video.videoWidth);
      canvas.width = Math.round(video.videoWidth * scale);
      canvas.height = Math.round(video.videoHeight * scale);
      canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
      canvas.toBlob(/** Accept a JPEG up to 2 MiB only for the token used at capture time, then update the preview. */ blob => {
        capturing = false;
        if (blob && blob.size <= 2 * 1024 * 1024 && capture === token) {
          photo = blob;
          previewUrl = URL.createObjectURL(blob);
          preview.src = previewUrl;
          preview.hidden = false;
          video.hidden = true;
          message('Foto siap dikirim bersama lokasi GPS.', false);
        } else if (capture === token) {
          message('Foto tidak dapat digunakan atau berukuran lebih dari 2 MB. Ambil foto kembali.');
        }
        sync();
      }, 'image/jpeg', 0.8);
    });
    retry.addEventListener('click', /** On retry click, request a fresh token and discard the old preview. */ async () => {
      cameraBusy = true;
      sync();
      try {
        await getToken();
        message('Kamera siap. Pilih Ambil Foto.', false);
      } catch {
        message('Token kamera tidak tersedia. Pilih Ulangi untuk mencoba kembali.');
      } finally {
        cameraBusy = false;
        sync();
      }
    });
    window.addEventListener('pagehide', /** On pagehide, clear the preview and release the live stream. */ () => {
      clearPhoto();
      release();
      viewport.hidden = true;
      sync();
    });
  }

  refreshGeo.addEventListener('click', /** On GPS refresh click, request high-accuracy position with a 15-second timeout and no cached result. */ () => {
    if (!navigator.geolocation) {
      geo.textContent = 'GPS tidak tersedia. Izinkan lokasi dan buka halaman lewat HTTPS.';
      return;
    }
    refreshGeo.disabled = true;
    coords = null;
    geo.textContent = 'Mengambil lokasi GPS...';
    sync();
    navigator.geolocation.getCurrentPosition(/** Save the coordinates and update the GPS accuracy message after a successful position lookup. */ position => {
      coords = position.coords;
      geo.textContent = `Lokasi GPS siap (akurasi sekitar ${Math.round(coords.accuracy)} m).`;
      refreshGeo.disabled = false;
      sync();
    }, /** Show the location-permission or GPS failure feedback and re-enable refresh. */ () => {
      geo.textContent = 'Lokasi gagal diambil. Periksa izin lokasi, lalu coba kembali.';
      refreshGeo.disabled = false;
      sync();
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
  });

  form?.addEventListener('submit', /** On submit, post GPS and any required token and JPEG, reload on success, and clear live evidence on failure. */ async event => {
    event.preventDefault();
    if (!coords || sending || (live && (!photo || !token))) return;
    sending = true;
    sync();
    const body = new FormData(form);
    body.set('latitude', coords.latitude);
    body.set('longitude', coords.longitude);
    if (live) {
      body.set('capture_token', token);
      body.set('photo', photo, 'presensi.jpg');
    }
    try {
      const response = await fetch(form.action, { method: 'POST', body, headers: headers() });
      const result = await response.json();
      if (response.ok) {
        window.location.reload();
        return;
      }
      message(Object.values(result.errors ?? {}).flat()[0] ?? result.message ?? 'Presensi gagal dikirim.');
    } catch {
      message('Presensi gagal dikirim. Periksa koneksi, lalu muat ulang halaman untuk mengecek status.');
    }
    if (live) {
      token = null;
      clearTimeout(expiry);
      clearPhoto();
    }
    sending = false;
    sync();
  });
  sync();
})();
