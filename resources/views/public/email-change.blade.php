@extends('layouts.public')
@section('title','Perubahan email')
@section('content')
<div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4">
    <section class="card card-body">
        <h1 class="h4">Perubahan email</h1>
        @if($message)<p>{{ $message }}</p>@endif
        @if(!$message || str_starts_with($message,'NIM/NIS salah'))
            <form method="post">@csrf
                <input type="hidden" name="token" id="email-secret">
                <noscript>Aktifkan JavaScript untuk menggunakan tautan ini.</noscript>
                <script>
                    document.getElementById('email-secret').value = window.location.hash.slice(1);
                </script>
                @if($student)
                    <label for="number">NIM/NIS</label>
                    <input class="form-control mb-3" id="number" name="student_number" required autocomplete="off">
                @endif
                <button class="btn btn-primary">{{ ['confirm'=>'Konfirmasi perubahan email','cancel'=>'Batalkan perubahan email','revert'=>'Pulihkan email lama'][$action] }}</button>
            </form>
        @endif
        <a class="mt-3" href="{{ url('/login') }}">Masuk</a>
    </section>
</div>
@endsection
