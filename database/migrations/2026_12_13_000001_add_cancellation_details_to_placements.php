<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Store cancellation details while keeping historical placement rows readable. */
    public function up(): void
    {
        Schema::table('placements', function (Blueprint $table): void {
            $table->text('cancellation_reason')->nullable();
            $table->date('cancellation_effective_date')->nullable();
        });
    }

    /** Remove the cancellation details added by this migration. */
    public function down(): void
    {
        Schema::table('placements', fn (Blueprint $table) => $table->dropColumn(['cancellation_reason', 'cancellation_effective_date']));
    }
};
