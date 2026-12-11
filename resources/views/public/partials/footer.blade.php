<footer class="foot">
    <div class="container">
        <div class="foot-main">
            <div class="foot-brand">
                <span class="foot-brand-mark" aria-hidden="true">S</span>
                <div>
                    <a class="foot-brand-title" href="{{ route('landing') }}">{{ config('app.name') }}</a>
                    <p>Sistem Manajemen Magang / PKL Dinas Kesehatan Provinsi Jawa Timur.</p>
                </div>
            </div>
            <nav class="foot-links" aria-label="Navigasi footer">
                <h4>Navigasi</h4>
                <a href="{{ route('apply') }}">Ajukan Magang</a>
                <a href="{{ route('status') }}">Cek Status</a>
                <a href="{{ route('verify') }}">Verifikasi Sertifikat</a>
            </nav>
            <div class="foot-links">
                <h4>Akun</h4>
                <a href="{{ route('login') }}">Masuk</a>
            </div>
        </div>
        <div class="foot-bottom">
            <span>Dinas Kesehatan Provinsi Jawa Timur. Jatim © {{ date('Y') }}. All Rights Reserved</span>
        </div>
    </div>
</footer>
