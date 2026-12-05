(() => {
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

  const message = (text, error = true) => {
    feedback.textContent = text;
    feedback.classList.toggle('text-danger', error);
  };
  const sync = () => {
    if (form) form.querySelector('button').disabled = sending || !coords || (live && (!photo || !token));
    if (!live) return;
    start.disabled = !form || !ready || cameraBusy || Boolean(stream) || sending;
    take.disabled = !stream || !token || video.readyState < 2 || Boolean(photo) || capturing || sending || cameraBusy;
    retry.disabled = !stream || (token && !photo) || capturing || sending || cameraBusy;
  };
  const clearPhoto = () => {
    photo = null;
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    preview.hidden = true;
    preview.removeAttribute('src');
    video.hidden = false;
  };
  const release = () => {
    stream?.getTracks().forEach(track => track.stop());
    stream = null;
    token = null;
    if (video) video.srcObject = null;
    clearTimeout(expiry);
  };
  const headers = () => ({ Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value });
  const getToken = async () => {
    clearTimeout(expiry);
    token = null;
    clearPhoto();
    const response = await fetch(form.dataset.tokenUrl, { method: 'POST', headers: headers(), cache: 'no-store' });
    if (!response.ok) throw new Error('Token kamera tidak tersedia.');
    token = (await response.json()).token;
    expiry = setTimeout(() => {
      token = null;
      clearPhoto();
      message('Sesi kamera habis. Pilih Ulangi untuk mengambil foto baru.');
      sync();
    }, 5 * 60 * 1000);
  };

  document.addEventListener('dragover', event => event.preventDefault());
  document.addEventListener('drop', event => event.preventDefault());
  document.addEventListener('paste', event => {
    if ([...(event.clipboardData?.items ?? [])].some(item => item.kind === 'file' || item.type.startsWith('image/'))) {
      event.preventDefault();
    }
  });

  if (live) {
    if (!ready && form) message('Kamera tidak tersedia. Buka halaman lewat HTTPS dan izinkan kamera, atau gunakan Koreksi Presensi.');
    start.addEventListener('click', async () => {
      cameraBusy = true;
      sync();
      try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        stream.getVideoTracks().forEach(track => track.addEventListener('ended', () => {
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
    take.addEventListener('click', () => {
      if (!video.videoWidth) return;
      const capture = token;
      capturing = true;
      sync();
      const scale = Math.min(1, 1280 / video.videoWidth);
      canvas.width = Math.round(video.videoWidth * scale);
      canvas.height = Math.round(video.videoHeight * scale);
      canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
      canvas.toBlob(blob => {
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
    retry.addEventListener('click', async () => {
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
    window.addEventListener('pagehide', () => {
      clearPhoto();
      release();
      viewport.hidden = true;
      sync();
    });
  }

  refreshGeo.addEventListener('click', () => {
    if (!navigator.geolocation) {
      geo.textContent = 'GPS tidak tersedia. Izinkan lokasi dan buka halaman lewat HTTPS.';
      return;
    }
    refreshGeo.disabled = true;
    coords = null;
    geo.textContent = 'Mengambil lokasi GPS...';
    sync();
    navigator.geolocation.getCurrentPosition(position => {
      coords = position.coords;
      geo.textContent = `Lokasi GPS siap (akurasi sekitar ${Math.round(coords.accuracy)} m).`;
      refreshGeo.disabled = false;
      sync();
    }, () => {
      geo.textContent = 'Lokasi gagal diambil. Periksa izin lokasi, lalu coba kembali.';
      refreshGeo.disabled = false;
      sync();
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
  });

  form?.addEventListener('submit', async event => {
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
