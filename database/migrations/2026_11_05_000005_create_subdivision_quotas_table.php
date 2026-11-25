<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subdivision_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subdivision_id')->constrained('subdivisions')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedSmallInteger('quota')->default(0);
            $table->timestamps();

            $table->unique(['subdivision_id', 'period_start', 'period_end'], 'subdivision_quotas_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subdivision_quotas');
    }
};
