<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Convert dated quotas into a single capacity per subdivision. */
return new class extends Migration
{
    /** Keep today's quota, falling back to the most recently starting period. */
    public function up(): void
    {
        $today = now()->toDateString();
        $quotas = DB::table('subdivision_quotas')
            ->orderByRaw('CASE WHEN period_start <= ? AND period_end >= ? THEN 0 ELSE 1 END', [$today, $today])
            ->orderByDesc('period_start')->orderByDesc('period_end')->orderByDesc('id')
            ->get(['id', 'subdivision_id'])->groupBy('subdivision_id');

        foreach ($quotas as $rows) {
            DB::table('subdivision_quotas')->where('subdivision_id', $rows->first()->subdivision_id)
                ->where('id', '!=', $rows->first()->id)->delete();
        }

        Schema::table('subdivision_quotas', function (Blueprint $table): void {
            $table->unique('subdivision_id');
        });
        Schema::table('subdivision_quotas', function (Blueprint $table): void {
            $table->dropUnique('subdivision_quotas_period_unique');
            $table->dropColumn(['period_start', 'period_end']);
        });
    }

    /** Restore the old schema with a broad date window for each retained quota. */
    public function down(): void
    {
        Schema::table('subdivision_quotas', function (Blueprint $table): void {
            $table->date('period_start')->default('2000-01-01');
            $table->date('period_end')->default('9999-12-31');
            $table->unique(['subdivision_id', 'period_start', 'period_end'], 'subdivision_quotas_period_unique');
        });
        Schema::table('subdivision_quotas', function (Blueprint $table): void {
            $table->dropUnique(['subdivision_id']);
        });
    }
};