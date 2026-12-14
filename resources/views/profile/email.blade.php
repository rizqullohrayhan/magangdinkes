<section class="card card-body mb-3">
    <h2 class="h5">Ubah email</h2>
    @if($account)
        <p>{{ $account->name }} · {{ $account->email }}</p>
    @elseif($pending)
        <p>Menunggu konfirmasi {{ $pending->new_email }} sampai {{ $pending->expires_at->format('d/m/Y H:i') }} WIB.</p>
        <div class="d-flex gap-2 mb-3">
            @foreach(['cancel'=>'Batalkan','resend'=>'Kirim ulang'] as $action=>$label)
                <form method="post" action="{{ route('email.pending',[$pending,$action]) }}">@csrf
                    <button class="btn btn-outline-primary">{{ $label }}</button>
                </form>
            @endforeach
        </div>
    @endif
    <form method="post" action="{{ $account ? route('hr.email.store',$account) : route('email.store') }}">@csrf
        <label for="new_email">Email baru</label>
        <input class="form-control mb-2" type="email" name="new_email" id="new_email" value="{{ old('new_email') }}" required maxlength="255">
        @if($account)
            <label for="reason">Alasan bantuan SDMK</label>
            <textarea class="form-control mb-2" id="reason" name="reason" required minlength="10" maxlength="1000">{{ old('reason') }}</textarea>
            <label class="d-block mb-2"><input type="checkbox" name="verified" value="1" required> Saya telah memverifikasi identitas pemilik akun</label>
        @endif
        <label for="email-password">Kata sandi saat ini {{ $account ? '(SDMK)' : '' }}</label>
        <input class="form-control" type="password" id="email-password" name="current_password" autocomplete="current-password" required>
        @foreach(['new_email','current_password','reason','verified'] as $field)
            @error($field)<div class="text-danger">{{ $message }}</div>@enderror
        @endforeach
        <button class="btn btn-primary mt-3">Kirim tautan konfirmasi</button>
    </form>
</section>
