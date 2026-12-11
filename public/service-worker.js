const offlinePage = `<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tidak ada koneksi</title>
</head>
<body>
    <main>
        <h1>Tidak ada koneksi</h1>
        <p>Periksa koneksi internet Anda, lalu muat ulang halaman ini.</p>
    </main>
</body>
</html>`;

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Leave submissions and subresources to the browser. Never store application responses.
    if (request.mode !== 'navigate' || request.method !== 'GET') {
        return;
    }

    event.respondWith(fetch(request).catch(() => new Response(offlinePage, {
        status: 503,
        headers: {
            'Content-Type': 'text/html; charset=utf-8',
            'Cache-Control': 'no-store',
        },
    })));
});
