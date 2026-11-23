<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('division_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedSmallInteger('quota')->default(0);
            $table->timestamps();

            $table->unique(['division_id', 'period_start', 'period_end'], 'division_quotas_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('division_quotas');
    }
};
