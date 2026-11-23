@php $q = \App\Support\Captcha::make(); @endphp
<label class="form-label" for="captcha">Verifikasi keamanan</label>
<div class="cap">
    <span class="capq" aria-live="polite">{{ $q }}</span>
    <input class="form-control" id="captcha" name="captcha" inputmode="numeric" autocomplete="off" placeholder="Hasil" required>
    <button type="button" class="btn btn-outline-secondary" data-captcha-refresh="{{ route('captcha.refresh') }}" aria-label="Muat ulang captcha">↻</button>
</div>
@error('captcha')<div role="alert" style="color:var(--red);font-size:12px">{{ $message }}</div>@enderror
