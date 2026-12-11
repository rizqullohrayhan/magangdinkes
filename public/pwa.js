if (window.isSecureContext && 'serviceWorker' in navigator) {
    const workerUrl = new URL('service-worker.js', document.currentScript.src);

    navigator.serviceWorker.register(workerUrl).catch((error) => {
        console.warn('Pendaftaran PWA gagal.', error);
    });
}
