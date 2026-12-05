<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('student_number')->nullable();
            $table->string('email');
            $table->string('phone');
            $table->string('major');
            $table->string('education_level', 30);
            $table->boolean('is_leader')->default(false);
            $table->string('status', 20)->default('submitted');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('intern_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['application_id', 'student_number']);
            $table->unique(['application_id', 'email']);
            $table->index(['email', 'status']);
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->string('cover_letter_number')->nullable();
            $table->date('cover_letter_date')->nullable();
            $table->string('cover_letter_signer_position')->nullable();
            $table->string('cover_letter_place')->nullable();
        });

        Schema::table('placements', function (Blueprint $table): void {
            $table->index('application_id');
            $table->foreignId('application_member_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });

        DB::table('applications')->select([
            'id', 'full_name', 'student_number', 'email', 'phone', 'major', 'education_level',
            'status', 'rejection_reason', 'intern_id', 'created_at', 'updated_at',
        ])->chunkById(200, function ($applications): void {
            $members = $applications->map(function ($application): array {
                $member = (array) $application;
                $member['application_id'] = $member['id'];
                $member['is_leader'] = true;
                unset($member['id']);

                return $member;
            });
            DB::table('application_members')->insert($members->all());
            foreach (DB::table('application_members')->whereIn('application_id', $applications->pluck('id'))->get(['id', 'application_id']) as $member) {
                DB::table('placements')->where('application_id', $member->application_id)
                    ->update(['application_member_id' => $member->id]);
            }
        });

        Schema::table('placements', fn (Blueprint $table) => $table->dropUnique(['application_id']));
        DB::table('settings')->insertOrIgnore([
            'name' => 'application_max_members',
            'value' => '15',
            'description' => 'Jumlah maksimal anggota per pengajuan magang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (DB::table('application_members')->select('application_id')->groupBy('application_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Group applications must be preserved before reverting this migration.');
        }

        // Restoring the old unique index also guards against unexpected duplicate placement rows.
        Schema::table('placements', fn (Blueprint $table) => $table->unique('application_id'));
        Schema::table('placements', fn (Blueprint $table) => $table->dropForeign(['application_member_id']));
        Schema::table('placements', function (Blueprint $table): void {
            $table->dropUnique(['application_member_id']);
            $table->dropIndex(['application_id']);
            $table->dropColumn('application_member_id');
        });
        Schema::dropIfExists('application_members');
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn([
            'cover_letter_number', 'cover_letter_date', 'cover_letter_signer_position', 'cover_letter_place',
        ]));
        DB::table('settings')->where('name', 'application_max_members')->delete();
    }
};
