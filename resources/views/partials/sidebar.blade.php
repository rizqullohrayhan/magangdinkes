<aside class="side" id="side" aria-label="Menu utama">
    <div class="brand"><div class="logo bg-warning text-dark">S</div><div><b>{{ config('app.name') }}</b><small>Dinkes Provinsi Jawa Timur</small></div></div>
    <nav class="nav flex-column">
        @foreach (config('menu.' . $role) as $item)
            @if (is_string($item[1]))
                <a href="{{ route($item[1]) }}" class="nav-link {{ request()->routeIs($item[1]) ? 'active' : '' }}">🏠<span class="txt">{{ $item[0] }}</span></a>
            @else
                @php $open = collect($item[1])->contains(fn ($c) => request()->routeIs($c[1])); @endphp
                <button class="grp btn btn-link text-start" type="button" aria-expanded="{{ $open ? 'true' : 'false' }}"><span class="l">▣<span class="txt">{{ $item[0] }}</span></span><span class="chev">⌄</span></button>
                <div class="sub collapse {{ $open ? 'show' : '' }}">
                    @foreach ($item[1] as $c)
                        <a href="{{ route($c[1]) }}" class="nav-link {{ request()->routeIs($c[1]) ? 'active' : '' }}">{{ __($c[0]) }}</a>
                    @endforeach
                </div>
            @endif
        @endforeach
    </nav>
    <button class="collapse-btn btn btn-outline-light btn-sm" id="col" type="button">‹ <span>Collapse Sidebar</span></button>
</aside>
