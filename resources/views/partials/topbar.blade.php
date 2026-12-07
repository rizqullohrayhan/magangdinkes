<header class="top">
    <button class="burger btn btn-link" id="burger" type="button" aria-label="Buka menu">☰</button>
    <h1>@yield('title', 'Beranda')</h1>
    @if (app()->environment('local') && config('app.demo_roles'))
        <form class="chip demo" method="POST" action="{{ route('auth.demo-impersonate') }}">
            @csrf
            <label for="demo-role">Mode demo</label>
            <select class="form-select form-select-sm" id="demo-role" name="role" onchange="this.form.submit()">
                @foreach (\App\Enums\UserRole::cases() as $demoRole)
                    <option value="{{ $demoRole->value }}" @selected($demoRole->value === $role)>{{ $demoRole->label() }}</option>
                @endforeach
            </select>
        </form>
    @endif
    <span class="avatar rounded-circle" title="{{ auth()->user()->name }}">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route(str_replace('.dashboard', '.profile.show', auth()->user()->dashboardRoute())) }}">{{ __('profile.title') }}</a>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit">Keluar</button></form>
</header>
