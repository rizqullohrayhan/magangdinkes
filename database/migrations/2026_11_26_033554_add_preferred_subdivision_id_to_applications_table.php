<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('preferred_subdivision_id')
                ->nullable()
                ->after('preferred_division_id')
                ->index()
                ->constrained('subdivisions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['preferred_subdivision_id']);
            $table->dropIndex(['preferred_subdivision_id']);
            $table->dropColumn('preferred_subdivision_id');
        });
    }
};
