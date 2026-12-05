<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->string('number', 100)->nullable()->change();
            $table->string('status', 20)->default('draft')->change();
            $table->string('draft_path')->nullable();
            $table->date('issue_date')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('certificate_draft_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });

        DB::table('certificates')->whereIn('status', ['requested', 'approved'])->update(['status' => 'draft']);
        DB::table('certificates')->where('status', 'draft')->whereNull('verification_code')
            ->chunkById(200, function ($drafts): void {
                foreach ($drafts as $draft) {
                    DB::table('certificates')->where('id', $draft->id)->update(['verification_code' => (string) Str::ulid()]);
                }
            });
        DB::table('certificates')->whereIn('status', ['issued', 'revoked'])->whereNotNull('issued_at')
            ->chunkById(200, function ($certificates): void {
                foreach ($certificates as $certificate) {
                    DB::table('certificates')->where('id', $certificate->id)->update(['issue_date' => substr($certificate->issued_at, 0, 10)]);
                }
            });
    }

    public function down(): void
    {
        if (DB::table('certificates')->whereRaw('LENGTH(number) > 60')->exists()) {
            throw new RuntimeException('Certificate numbers must fit the original schema before rolling back.');
        }

        DB::table('certificates')->where('status', 'draft')->whereNotNull('approved_at')->update(['status' => 'approved']);
        DB::table('certificates')->where('status', 'draft')->update(['status' => 'requested']);
        Schema::dropIfExists('certificate_draft_requests');
        Schema::table('certificates', fn (Blueprint $table) => $table->dropConstrainedForeignId('issued_by'));
        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropColumn(['draft_path', 'issue_date']);
            $table->string('number', 60)->nullable()->change();
            $table->string('status', 20)->default('requested')->change();
        });
    }
};
