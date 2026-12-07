{{--
    Renders the configured CaptchaService widget and field-level errors. Math mode stores the
    challenge answer in the session and exposes the refresh route; Turnstile uses the configured
    site key. No props or slots.
--}}@php $captchaService = app(\App\Services\CaptchaService::class); $field = $captchaService->fieldName(); @endphp
@if ($captchaService->isTurnstile())
    <label class="form-label">Verifikasi keamanan</label>
    <div class="cf-turnstile" data-sitekey="{{ config('captcha.turnstile.site_key') }}"></div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@else
    @php $q = $captchaService->generateChallenge(); @endphp
    <label class="form-label" for="{{ $field }}">Verifikasi keamanan</label>
    <div class="cap">
        <span class="capq" aria-live="polite">{{ $q }}</span>
        <input class="form-control" id="{{ $field }}" name="{{ $field }}" inputmode="numeric" autocomplete="off" placeholder="Hasil" required>
        <button type="button" class="btn btn-outline-secondary" data-captcha-refresh="{{ route('captcha.refresh') }}" aria-label="Muat ulang captcha">↻</button>
    </div>
@endif
@error($field)<div role="alert" style="color:var(--red);font-size:12px">{{ $message }}</div>@enderror
