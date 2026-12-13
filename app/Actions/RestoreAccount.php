<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Restores an account with fresh credentials and an explicit role and activation decision. */
class RestoreAccount
{
    /**
     * Lock the archive, revoke old access and queue a setup link after commit.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the account is unavailable.
     */
    public function handle(int $id, UserRole $role, bool $active): void
    {
        DB::transaction(function () use ($id, $role, $active): void {
            $account = User::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $account->forceFill([
                'role' => $role,
                'is_active' => $active,
                'password' => Str::random(64),
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);
            Password::deleteToken($account);
            DB::connection(config('session.connection'))
                ->table(config('session.table'))->where('user_id', $account->id)->delete();
            $account->restore();

            DB::afterCommit(fn () => $account->sendPasswordResetNotification(Password::createToken($account)));
        }, 2);
    }
}
