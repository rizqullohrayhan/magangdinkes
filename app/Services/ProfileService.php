<?php

namespace App\Services;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\Subdivision;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/** Updates self-service fields and records audits without including credentials or file references. */
class ProfileService
{
    /**
     * Inject the workflow audit writer.
     *
     * @param AuditLogger $audit
     */
    public function __construct(private AuditLogger $audit) {}

    /**
     * Resolve the canonical contact record for the role.
     *
     * @param User $user
     * @return Model|null
     */
    public function contact(User $user): ?Model
    {
        return match ($user->role) {
            UserRole::INTERN => $user->intern,
            UserRole::SUPERVISOR => $user->supervisor,
            default => $user,
        };
    }

    /**
     * Resolve the profile subdivision and its division without changing the assignment.
     * Prefer the intern's active placement, then the most recently started placement.
     *
     * @param User $user Authenticated profile owner.
     * @return Subdivision|null The assigned subdivision when available.
     */
    public function subdivision(User $user): ?Subdivision
    {
        if ($user->role !== UserRole::INTERN) {
            return $user->loadMissing('supervisor.subdivision.division')->supervisor?->subdivision;
        }

        return $user->intern?->placements()
            ->with('subdivision.division')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [PlacementStatus::ACTIVE->value])
            ->latest('start_date')
            ->latest('id')
            ->first()?->subdivision;
    }

    /**
     * Lock the account and contact record, update validated contact fields, and audit changed values.
     *
     * @param User $user Authenticated profile owner.
     * @param array<string, string|null> $values Role-specific validated contact fields.
     * @return void
     * @throws ValidationException If the required role profile is absent.
     */
    public function updateContact(User $user, array $values): void
    {
        DB::transaction(/**
         * Serialize contact updates and audit the committed field changes.
         *
         * @return void
         */ function () use ($user, $values): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($account->role === $user->role && $account->is_active, 403);
            $contact = match ($account->role) {
                UserRole::INTERN => $account->intern()->lockForUpdate()->first(),
                UserRole::SUPERVISOR => $account->supervisor()->lockForUpdate()->first(),
                default => $account,
            };

            if ($contact === null) {
                throw ValidationException::withMessages(['phone' => __('profile.contact_unavailable')]);
            }

            $contact->forceFill($values);
            $changes = $contact->getDirty();
            if ($changes === []) {
                return;
            }

            $previous = array_intersect_key($contact->getRawOriginal(), $changes);
            $contact->saveQuietly();
            $this->audit->log('profile_contact_updated', $contact->getTable(), $contact->id, $previous, $changes, $user->id);
        });
    }

    /**
     * Decode the uploaded image, store it privately, and compensate if the database write fails.
     *
     * @param User $user Authenticated profile owner.
     * @param UploadedFile $photo Validated JPEG, PNG or WebP upload.
     * @return void
     * @throws ValidationException If image decoding fails.
     * @throws RuntimeException If the file cannot be stored.
     */
    public function uploadPhoto(User $user, UploadedFile $photo): void
    {
        $contents = $photo->getContent();
        if (@imagecreatefromstring($contents) === false) {
            throw ValidationException::withMessages(['photo' => __('profile.invalid_photo')]);
        }

        $disk = Storage::disk('local');
        $path = $disk->putFile('profile-photos', $photo);
        if ($path === false) {
            throw new RuntimeException(__('profile.storage_failed'));
        }

        try {
            $oldPath = $this->replacePhoto($user, $path);
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        $this->deleteAfterCommit($oldPath);
    }

    /**
     * Clear the photo reference and delete the old file after commit.
     *
     * @param User $user
     * @return void
     */
    public function deletePhoto(User $user): void
    {
        $this->deleteAfterCommit($this->replacePhoto($user, null));
    }

    /**
     * Serialize photo swaps and audit the event without including disk paths.
     *
     * @param User $user Authenticated profile owner.
     * @param string|null $path New private path, or null to remove the photo.
     * @return string|null Previous private path.
     */
    private function replacePhoto(User $user, ?string $path): ?string
    {
        return DB::transaction(/**
         * Save the reference and audit an actual change.
         *
         * @return string|null
         */ function () use ($user, $path): ?string {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            $oldPath = $account->profile_photo_path;

            if ($oldPath !== $path) {
                $account->forceFill(['profile_photo_path' => $path])->saveQuietly();
                $this->audit->log($path === null ? 'profile_photo_removed' : 'profile_photo_updated', 'users', $user->id, userId: $user->id);
            }

            return $oldPath;
        });
    }

    /**
     * Remove an obsolete private file once the reference has committed.
     *
     * @param string|null $path
     * @return void
     */
    private function deleteAfterCommit(?string $path): void
    {
        if ($path === null) {
            return;
        }

        DB::afterCommit(/**
         * Remove the old file only after the enclosing transaction succeeds.
         *
         * @return void
         */ function () use ($path): void {
            if (! Storage::disk('local')->delete($path)) {
                report(new RuntimeException(__('profile.storage_cleanup_failed')));
            }
        });
    }

    /**
     * Recheck the current password under lock, rotate credentials, and revoke other database sessions.
     *
     * @param User $user Authenticated profile owner.
     * @param string $currentPassword Current plaintext password.
     * @param string $password Confirmed new plaintext password.
     * @param string $sessionId ID of the session to preserve.
     * @return void
     * @throws ValidationException If the current password changed after request validation.
     */
    public function changePassword(User $user, string $currentPassword, string $password, string $sessionId): void
    {
        DB::transaction(/**
         * Rotate the password and remember token and audit the event.
         *
         * @return void
         */ function () use ($user, $currentPassword, $password, $sessionId): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! Hash::check($currentPassword, $account->getAuthPassword())) {
                throw ValidationException::withMessages(['current_password' => __('validation.current_password')]);
            }

            $account->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->saveQuietly();
            $this->audit->log('profile_password_changed', 'users', $user->id, userId: $user->id);

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $sessionId)
                    ->delete();
            }
        });

        $user->refresh();
    }
}
