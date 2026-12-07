<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->nullable()->constrained('interns')->cascadeOnDelete();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone');
            $table->string('student_number')->nullable();
            $table->string('major');
            $table->enum('education_level', ['high_school', 'diploma', 'bachelor', 'master', 'doctorate']);
            $table->string('address')->nullable();
            $table->string('institution_name');
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('preferred_division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->date('requested_start_date');
            $table->date('requested_end_date');
            $table->string('cover_letter_path');
            $table->string('tracking_code')->unique();
            $table->enum('status', ['submitted', 'accepted', 'rejected'])->default('submitted');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
