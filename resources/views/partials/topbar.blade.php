<header class="top">
    <button class="burger btn btn-link" id="burger" type="button" aria-label="Buka menu">☰</button>
    <h1>@yield('title', 'Beranda')</h1>
    {{-- Pemilih peran: HANYA mode demo. Hapus/guard dengan @env('local') saat produksi. --}}
    <label class="chip demo">Mode demo
        <select class="form-select form-select-sm" aria-label="Pilih peran demo" onchange="location=this.value">
            @foreach (config('demo.roles') as $key => $r)
                <option value="{{ route($r[1]) }}" @selected($key === $role)>{{ $r[0] }}</option>
            @endforeach
        </select>
    </label>
    <select class="form-select form-select-sm" aria-label="Periode"><option>Periode 2026</option><option>Periode 2025</option></select>
    <span class="chip">● Magang berjalan</span>
    <a class="avatar rounded-circle" href="{{ route('landing') }}" title="{{ config('demo.roles.' . $role . '.2') }}">{{ mb_substr(config('demo.roles.' . $role . '.2'), 0, 1) }}</a>
</header>
