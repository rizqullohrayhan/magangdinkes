<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Certificate;
use App\Models\User;

/** Gates SDMK certificate issuance and role-specific certificate visibility. */
class CertificatePolicy
{
    /**
     * Allow hr_admin, executive and intern to list certificates.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::HR_ADMIN, UserRole::EXECUTIVE, UserRole::INTERN], true);
    }

    /**
     * Allow hr_admin and executive to read any certificate, and interns to read certificates for their own placements.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Certificate $certificate Existing certificate targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, Certificate $certificate): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::INTERN => $user->intern !== null && $certificate->placement?->intern_id === $user->intern->id,
            default => false,
        };
    }

    /**
     * Reserve certificate creation for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Reserve revocation authority for hr_admin. The certificate status is checked elsewhere.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Certificate $certificate Target certificate supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function revoke(User $user, Certificate $certificate): bool
    {
        return $this->create($user);
    }

    /**
     * Authorize the SDMK download ability by role. The certificate status is checked elsewhere.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Certificate $certificate Target certificate supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function downloadForHr(User $user, Certificate $certificate): bool
    {
        return $this->create($user);
    }

    /**
     * Reserve issuance authority for hr_admin. The certificate status is checked elsewhere.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Certificate $certificate Target certificate supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function issue(User $user, Certificate $certificate): bool
    {
        return $this->create($user);
    }
}
