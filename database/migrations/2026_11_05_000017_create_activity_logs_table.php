<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            // Daily activity log (logbook) written by interns, validated by supervisors.
            $table->id();
            $table->foreignId('placement_id')->constrained('placements')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->text('description');
            $table->string('status', 20)->default('submitted'); // draft | submitted | approved | rejected
            $table->text('supervisor_note')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('validated_at')->nullable();
            $table->timestamps();

            // Not unique per day: one day may hold several entries.
            $table->index(['placement_id', 'date']);
            $table->index(['placement_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
