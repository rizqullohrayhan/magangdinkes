<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->string('institution_name')->nullable();
            $table->string('student_number', 30); // NIM / NIS
            $table->string('major', 100)->nullable();
            $table->enum('education_level', ['high_school', 'diploma', 'bachelor', 'master', 'doctorate']);
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->timestamp('consented_at')->nullable(); // personal data consent (UU PDP)
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interns');
    }
};
