<?php

namespace Database\Factories;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory()->completed(),
            'number' => null,
            'verification_code' => (string) Str::ulid(),
            'printed_name' => fake()->name(),
            'status' => CertificateStatus::Draft,
            'requested_by' => User::factory()->hrAdmin(),
            'requested_at' => now(),
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
            'issued_at' => null,
            'revoked_at' => null,
            'revocation_reason' => null,
            'file_path' => null,
            'draft_path' => null,
            'issue_date' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => CertificateStatus::Draft]);
    }

    public function requested(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CertificateStatus::REQUESTED,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'number' => '440/'.fake()->unique()->numerify('####').'/102.5/'.now()->year,
            'verification_code' => Str::ulid()->toBase32(),
            'status' => CertificateStatus::APPROVED,
            'approved_by' => User::factory()->executive(),
            'approved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CertificateStatus::REJECTED,
            'approved_by' => User::factory()->executive(),
            'approved_at' => now(),
            'rejection_reason' => 'Nilai evaluasi belum dikunci.',
        ]);
    }

    public function issued(): static
    {
        return $this->state(fn (array $attributes) => [
            'number' => '440/'.fake()->unique()->numerify('####').'/102.5/'.now()->year,
            'verification_code' => Str::ulid()->toBase32(),
            'status' => CertificateStatus::ISSUED,
            'issued_at' => now(),
            'issue_date' => today(),
            'issued_by' => User::factory()->hrAdmin(),
            'file_path' => 'certificates/sertifikat-contoh.pdf',
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'number' => '440/'.fake()->unique()->numerify('####').'/102.5/'.now()->year,
            'verification_code' => Str::ulid()->toBase32(),
            'status' => CertificateStatus::REVOKED,
            'approved_by' => User::factory()->executive(),
            'approved_at' => now()->subDays(5),
            'issued_at' => now()->subDays(4),
            'revoked_at' => now(),
            'revocation_reason' => 'Kesalahan data penulisan nama pada sertifikat.',
        ]);
    }
}
