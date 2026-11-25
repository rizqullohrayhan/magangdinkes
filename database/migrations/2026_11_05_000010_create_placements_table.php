<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('applications')->restrictOnDelete();
            $table->foreignId('intern_id')->constrained('interns')->restrictOnDelete();
            $table->foreignId('subdivision_id')->constrained('subdivisions')->restrictOnDelete();
            $table->foreignId('supervisor_id')->constrained('supervisors')->restrictOnDelete();
            $table->foreignId('attendance_location_id')->constrained('attendance_locations')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active'); // active | completed | cancelled
            $table->timestamps();
            $table->softDeletes();

            $table->index(['intern_id', 'status']);
            $table->index(['supervisor_id', 'status']);
            $table->index(['subdivision_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placements');
    }
};
