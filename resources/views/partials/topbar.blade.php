<header class="top">
    <button class="burger btn btn-link" id="burger" type="button" aria-label="Buka menu">☰</button>
    <h1>@yield('title', 'Beranda')</h1>
    @if (app()->environment('local') && config('app.demo_roles'))
        <form class="chip demo" method="POST" action="{{ route('demo.impersonate') }}">
            @csrf
            <label for="demo-role">Mode demo</label>
            <select class="form-select form-select-sm" id="demo-role" name="role" onchange="this.form.submit()">
                @foreach (config('demo.roles') as $key => $r)
                    <option value="{{ $key }}" @selected($key === $role)>{{ $r[0] }}</option>
                @endforeach
            </select>
        </form>
    @endif
    <select class="form-select form-select-sm" aria-label="Periode"><option>Periode 2026</option><option>Periode 2025</option></select>
    <span class="chip">● Magang berjalan</span>
    <span class="avatar rounded-circle" title="{{ auth()->user()->name }}">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit">Keluar</button></form>
</header>
