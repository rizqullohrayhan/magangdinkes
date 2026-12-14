<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\EmailChangeRequest as Change;
use App\Models\User;
use App\Notifications\EmailChangeNotification as Notice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Serialize reservations and account recovery on the owner row. */
class EmailChangeService
{
    /**
     * Inject configurable lifetimes and the sanitized audit writer.
     *
     * @param  SettingService  $settings
     * @param  AuditLogger  $audit
     */
    public function __construct(private SettingService $settings, private AuditLogger $audit) {}

    /**
     * Hide active and archived account ownership alike.
     *
     * @return never
     * @throws ValidationException
     */
    private function unavailable(): never
    {
        throw ValidationException::withMessages(['new_email' => __('email_changes.unavailable')]);
    }

    /**
     * Prevent collisions even with archived identities.
     *
     * @param  string  $email
     * @param  ?int  $except
     * @return void
     * @throws ValidationException
     */
    private function check(string $email, ?int $except = null): void
    {
        if (User::withTrashed()->whereRaw('lower(email) = ?', [strtolower($email)])->exists()
            || Change::pending()->where('reserved_email', strtolower($email))->when($except, fn ($q) => $q->whereKeyNot($except))->exists()) {
            $this->unavailable();
        }
    }

    /**
     * Record the initiator separately from the actor exercising a signed link.
     *
     * @param  Change  $change
     * @param  string  $event
     * @param  ?int  $actor
     * @return void
     */
    private function record(Change $change, string $event, ?int $actor = null): void
    {
        $this->audit->log('email_'.$event, 'email_change_requests', $change->id, null,
            $change->only(['user_id', 'initiated_by', 'old_email', 'new_email', 'reason', 'attempts']), $actor ?? $change->user_id);
    }

    /**
     * Cancel pending reservations and record each invalidation.
     *
     * @param  Change  $change
     * @param  int  $actor
     * @return void
     */
    private function cancel(Change $change, int $actor): void
    {
        $change->update(['cancelled_at' => now(), 'reserved_email' => null]);
        $this->record($change, 'cancelled', $actor);
    }

    /**
     * Reject stale profile actions without affecting a replacement.
     *
     * @param  User  $user
     * @param  int  $id
     * @return void
     * @throws ValidationException
     */
    public function withdraw(User $user, int $id): void
    {
        DB::transaction(function () use ($user, $id) {
            User::lockForUpdate()->findOrFail($user->id);
            $change = Change::pending()->where('user_id', $user->id)->lockForUpdate()->find($id);
            if (! $change) {
                throw ValidationException::withMessages(['new_email' => __('email_changes.inactive')]);
            }
            $this->cancel($change, $user->id);
        });
    }

    /**
     * Reserve an address and rotate both links on resend.
     *
     * @param  User  $actor
     * @param  User  $owner
     * @param  string  $email
     * @param  ?string  $reason
     * @param  ?int  $resend
     * @return void
     * @throws ValidationException
     */
    public function start(User $actor, User $owner, string $email, ?string $reason = null, ?int $resend = null): void
    {
        try {
            DB::transaction(function () use ($actor, $owner, $email, $reason, $resend) {
                $user = User::lockForUpdate()->findOrFail($owner->id);
                if (! $resend && ! hash_equals($actor->getAuthPassword(), $actor->fresh()?->getAuthPassword() ?? '')) {
                    throw ValidationException::withMessages(['current_password' => __('validation.current_password')]);
                }
                if ($user->email !== $owner->email || $user->email_changed_at?->copy()->addHours($this->settings->getInt('email_change_cooldown_hours', 24))->isFuture()) {
                    throw ValidationException::withMessages(['new_email' => __('email_changes.cooldown')]);
                }
                $pending = Change::pending()->where('user_id', $user->id)->lockForUpdate()->first();
                if ($resend && (! $pending || $pending->id !== $resend || $pending->new_email !== $email)) {
                    $this->unavailable();
                }
                $this->check($email, $pending?->id);
                Change::where('reserved_email', $email)->where('expires_at', '<=', now())->update(['reserved_email' => null]);
                $confirm = Str::random(64);
                $cancel = Str::random(64);
                $data = ['confirm_token_hash' => hash('sha256', $confirm), 'cancel_token_hash' => hash('sha256', $cancel),
                    'ip_address' => request()->ip(), 'user_agent' => Str::limit((string) request()->userAgent(), 255, ''),
                    'expires_at' => now()->addMinutes($this->settings->getInt('email_change_token_minutes', 60))];
                if ($resend) {
                    $change = $pending;
                    $change->update($data);
                } else {
                    if ($pending) {
                        $this->cancel($pending, $actor->id);
                    }
                    $change = Change::create($data + ['user_id' => $user->id, 'old_email' => $user->email, 'new_email' => $email,
                        'reserved_email' => $email, 'initiated_by' => $actor->id, 'reason' => $reason]);
                }
                $this->record($change, $resend ? 'resent' : 'requested', $actor->id);
                $this->send($change, $email, 'confirm', $confirm, 'Konfirmasi perubahan email', 'Konfirmasikan alamat baru Anda sebelum tautan kedaluwarsa.', 'Konfirmasi');
                [$local,$domain] = explode('@', $email, 2);
                $masked = (strlen($local) > 1 ? substr($local, 0, 1) : '').'***@'.$domain;
                $this->send($change, $user->email, 'cancel', $cancel, 'Permintaan perubahan email',
                    "Tujuan {$masked}, ".now('Asia/Jakarta')->format('d/m/Y H:i')." WIB. IP {$change->ip_address}. Perangkat {$change->user_agent}.", 'Ini bukan saya, batalkan');
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->unavailable();
        }
    }

    /**
     * Bind the purpose, digest preimage and deadline to a signed URL.
     *
     * @param  Change  $change
     * @param  string  $email
     * @param  string  $action
     * @param  string  $token
     * @param  string  $title
     * @param  string  $body
     * @param  string  $label
     * @return void
     */
    private function send(Change $change, string $email, string $action, string $token, string $title, string $body, string $label): void
    {
        $until = $action === 'revert' ? $change->confirmed_at->copy()->addDays($this->settings->getInt('email_change_revert_days', 7)) : $change->expires_at;
        $url = URL::temporarySignedRoute('email.link', $until, ['change' => $change->id, 'action' => $action, 'nonce' => Str::random(24)]).'#'.$token;
        Notification::route('mail', $email)->notify(new Notice($title, $body, $label, $url));
    }

    /**
     * Indonesian outcome. Failed identity checks must commit their counter.
     *
     * @param  Change  $request
     * @param  string  $action
     * @param  string  $token
     * @param  ?string  $number
     * @return string
     */
    public function redeem(Change $request, string $action, string $token, ?string $number): string
    {
        $invalid = 'Tautan kedaluwarsa, dibatalkan, atau sudah digunakan.';
        try {
            return DB::transaction(function () use ($request, $action, $token, $number, $invalid) {
                $user = User::lockForUpdate()->find($request->user_id);
                $change = Change::lockForUpdate()->findOrFail($request->id);
                $revert = $action === 'revert';
                $digest = $action === 'confirm' ? $change->confirm_token_hash : $change->cancel_token_hash;
                if (! $user || ! hash_equals($digest, hash('sha256', $token)) || $change->cancelled_at || $change->reverted_at) {
                    return $invalid;
                }
                if ($revert) {
                    if (! $change->confirmed_at || $change->confirmed_at->copy()->addDays($this->settings->getInt('email_change_revert_days', 7))->isPast()
                        || $user->email !== $change->new_email || Change::where('user_id', $user->id)->whereNotNull('confirmed_at')->where('id', '>', $change->id)->exists()) {
                        return $invalid;
                    }
                    $this->check($change->old_email);
                    $change->update(['reverted_at' => now()]);
                    $this->replace($user, $change->old_email, true);
                    $this->record($change, 'reverted');
                    Notification::send(User::ofRole(UserRole::HR_ADMIN)->where('is_active', true)->get(), new Notice('Dugaan pembajakan akun', "Email akun #{$user->id} dipulihkan. Periksa riwayat perubahan email."));

                    return 'Email dipulihkan. Periksa email lama untuk menetapkan kata sandi baru.';
                }
                if ($change->confirmed_at || $change->expires_at->isPast() || ! $change->reserved_email || $user->email !== $change->old_email) {
                    return $invalid;
                }
                if ($action === 'cancel') {
                    $this->cancel($change, $user->id);

                    return 'Permintaan perubahan email dibatalkan.';
                }
                $assisted = $change->initiated_by !== $user->id;
                if ($assisted && $user->role === UserRole::INTERN && (! $number || ! hash_equals((string) $user->intern?->student_number, $number))) {
                    $change->increment('attempts');
                    $this->record($change, 'identity_failed');
                    if ($change->attempts >= 5) {
                        $this->cancel($change, $user->id);

                        return 'Lima percobaan gagal. Permintaan dibatalkan.';
                    }

                    return 'NIM/NIS salah. Silakan coba lagi.';
                }
                if ($assisted && ! in_array($user->role, [UserRole::INTERN, UserRole::SUPERVISOR], true)) {
                    return $invalid;
                }
                $this->check($change->new_email, $change->id);
                $this->complete($change, $user, $assisted);

                return $assisted ? 'Email diubah. Periksa email baru untuk menetapkan kata sandi baru.' : 'Email diubah. Silakan masuk kembali.';
            }, 3);
        } catch (UniqueConstraintViolationException|ValidationException) {
            return __('email_changes.unavailable');
        }
    }

    /**
     * Complete an approved transition and issue a separate recovery secret.
     *
     * @param  Change  $change
     * @param  User  $user
     * @param  bool  $reset
     * @return void
     */
    private function complete(Change $change, User $user, bool $reset): void
    {
        $secret = Str::random(64);
        $change->update(['confirmed_at' => now(), 'reserved_email' => null, 'cancel_token_hash' => hash('sha256', $secret)]);
        $this->replace($user, $change->new_email, $reset);
        $this->record($change, 'confirmed');
        $this->send($change, $change->old_email, 'revert', $secret, 'Email akun diubah', 'Jika Anda tidak meminta perubahan ini, segera pulihkan akun.', 'Pulihkan');
        Notification::route('mail', $change->new_email)->notify(new Notice('Email berhasil diubah', 'Gunakan alamat ini untuk masuk kembali.'));
    }

    /**
     * Apply the interactive privileged-account override with audit.
     *
     * @param  User  $owner
     * @param  string  $email
     * @param  string  $reason
     * @return void
     * @throws ValidationException
     */
    public function console(User $owner, string $email, string $reason): void
    {
        try {
            DB::transaction(function () use ($owner, $email, $reason) {
                $user = User::lockForUpdate()->findOrFail($owner->id);
                if (! in_array($user->role, [UserRole::HR_ADMIN, UserRole::EXECUTIVE], true)) {
                    $this->unavailable();
                }
                $this->check($email);
                $change = Change::create(['user_id' => $user->id, 'initiated_by' => $user->id, 'reason' => 'CLI: '.$reason,
                    'old_email' => $user->email, 'new_email' => $email, 'expires_at' => now(),
                    'confirm_token_hash' => hash('sha256', Str::random(64)), 'cancel_token_hash' => hash('sha256', Str::random(64))]);
                $this->record($change, 'console');
                $this->complete($change, $user, true);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->unavailable();
        }
    }

    /**
     * Clear credentials and pending requests atomically. Reset delivery follows commit.
     *
     * @param  User  $user
     * @param  string  $email
     * @param  bool  $reset
     * @return void
     */
    private function replace(User $user, string $email, bool $reset): void
    {
        foreach (Change::pending()->where('user_id', $user->id)->get() as $other) {
            $this->cancel($other, $user->id);
        }
        DB::table(config('auth.passwords.users.table'))->whereIn('email', [$user->email, $email])->delete();
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')->where('tokenable_type',$user->getMorphClass())->where('tokenable_id',$user->id)->delete();
        }
        $user->forceFill(['email' => $email, 'email_changed_at' => now(), 'email_verified_at' => now(), 'remember_token' => Str::random(60)]
            + ($reset ? ['password' => Str::random(80), 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null] : []))->save();
        if ($reset) {
            DB::afterCommit(fn () => $user->sendPasswordResetNotification(Password::createToken($user)));
        }
    }
}
