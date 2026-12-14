<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Store optional scoring guidance without changing existing scores. */
return new class extends Migration
{
    /** Add nullable guidance for each printed band. @return void */
    public function up(): void
    {
        Schema::table('grade_components', function (Blueprint $table): void {
            $table->text('desc_kurang')->nullable();
            $table->text('desc_cukup')->nullable();
            $table->text('desc_baik')->nullable();
        });
    }

    /** Remove only the three guidance fields. @return void */
    public function down(): void
    {
        Schema::table('grade_components', function (Blueprint $table): void {
            $table->dropColumn(['desc_kurang', 'desc_cukup', 'desc_baik']);
        });
    }
};
