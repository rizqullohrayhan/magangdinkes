<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('renstra_items', function (Blueprint $table) {
            $table->dropColumn([
                'unit',
                'baseline_value',
                'target_2025',
                'budget_2025',
                'target_2026',
                'budget_2026',
                'final_value',
                'location',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('renstra_items', function (Blueprint $table) {
            $table->string('unit', 50)->nullable();
            $table->decimal('baseline_value', 12, 2)->nullable();
            $table->decimal('target_2025', 12, 2)->nullable();
            $table->decimal('budget_2025', 16, 2)->nullable();
            $table->decimal('target_2026', 12, 2)->nullable();
            $table->decimal('budget_2026', 16, 2)->nullable();
            $table->decimal('final_value', 12, 2)->nullable();
            $table->string('location')->nullable();
        });
    }
};
