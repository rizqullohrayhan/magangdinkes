<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\User;

/** Gates SDMK application decisions and application visibility for executives and application_members. */
class ApplicationPolicy
{
    /**
     * Allow hr_admin, executive and intern to list applications.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::HR_ADMIN,
            UserRole::EXECUTIVE,
            UserRole::INTERN,
        ], true);
    }

    /**
     * Allow hr_admin and executive to read any application. An intern must have a profile linked to an application_member.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Application $application Existing application targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, Application $application): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::INTERN => $user->intern !== null && $application->members()->where('intern_id', $user->intern->id)->exists(),
            default => false,
        };
    }

    /**
     * Reserve group application access for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Application $application Target application supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function viewGroup(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Reserve application verification for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Application $application Target application supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function verify(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Reserve application updates for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Application $application Target application supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function update(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Reserve application deletion for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Application $application Target application supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function delete(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }
}
