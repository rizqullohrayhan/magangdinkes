<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Attribute cancellations and retain withdrawn draft metadata for audit. */
return new class extends Migration
{
    /** Add nullable audit fields without inventing actors for earlier cancellations. */
    public function up(): void
    {
        Schema::table('placements', function (Blueprint $table) {
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
        });
        Schema::table('certificates', fn (Blueprint $table) => $table->softDeletes());
    }

    /** Reverse the added fields only. */
    public function down(): void
    {
        Schema::table('certificates', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('placements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn('cancelled_at');
        });
    }
};
