<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0e8a7d">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-180x180.png') }}" sizes="180x180">
    <title>@yield('title', config('app.name')) · Dinkes Jatim</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ rand() }}">
    <link rel="stylesheet" href="{{ url('select2-4.2.0/css/select2.min.css') }}?v={{ rand() }}">
    <meta name="select2-script" content="{{ url('select2-4.2.0/js/select2.min.js') }}?v={{ rand() }}">
    <link rel="shortcut icon" href="{{ asset('icons/favicon.png') }}" type="image/png">
    <link rel="icon" href="{{ asset('icons/favicon.png') }}" type="image/png">
    @vite('resources/js/app.js')
    @stack('head')
</head>
<body class="@yield('body-class')">
    @yield('body')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="{{ asset('js/app.js') }}?v={{ rand() }}"></script>
    <script src="{{ asset('js/date-input.js') }}" defer></script>
    <script src="{{ url('pwa.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
