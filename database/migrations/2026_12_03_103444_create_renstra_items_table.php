<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renstra_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->nullable()->index();
            $table->text('program_name');
            $table->text('indicator');
            $table->string('unit', 50);
            $table->decimal('baseline_value', 12, 2)->nullable();
            $table->decimal('target_2025', 12, 2)->nullable();
            $table->decimal('budget_2025', 16, 2)->nullable();
            $table->decimal('target_2026', 12, 2)->nullable();
            $table->decimal('budget_2026', 16, 2)->nullable();
            $table->decimal('final_value', 12, 2)->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renstra_items');
    }
};
