<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained('placements')->cascadeOnDelete();
            $table->date('date');
            $table->dateTime('check_in_at')->nullable();   // set from server time
            $table->dateTime('check_out_at')->nullable();  // set from server time
            $table->string('check_in_photo')->nullable();  // private disk
            $table->string('check_out_photo')->nullable();
            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->unsignedInteger('check_in_distance_m')->nullable();
            $table->unsignedInteger('check_out_distance_m')->nullable();
            $table->unsignedSmallInteger('radius_snapshot_m')->nullable();
            // present | late | outside_radius | permission | sick | absent
            $table->string('status', 20)->default('present');
            // auto | pending | approved | rejected
            $table->string('approval_status', 20)->default('auto');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_suspect_gps')->default(false); // reserved for Phase 2
            $table->timestamps();

            $table->unique(['placement_id', 'date']);
            $table->index(['date', 'status']);
            $table->index('approval_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
