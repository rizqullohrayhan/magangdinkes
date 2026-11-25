<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('grade_component_id')->constrained('grade_components')->restrictOnDelete();
            $table->decimal('score', 5, 2);
            $table->decimal('weight_snapshot', 5, 2); // weight at the time of evaluation
            $table->timestamps();

            $table->unique(['evaluation_id', 'grade_component_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_details');
    }
};
