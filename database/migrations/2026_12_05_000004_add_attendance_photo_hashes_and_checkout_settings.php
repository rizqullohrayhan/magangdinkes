<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->char('check_in_photo_sha256', 64)->nullable()->index();
            $table->char('check_out_photo_sha256', 64)->nullable()->index();
            $table->char('check_in_photo_dhash', 16)->nullable()->index();
            $table->char('check_out_photo_dhash', 16)->nullable()->index();
        });

        foreach ($this->defaults() as $name => [$value, $description]) {
            DB::table('settings')->insertOrIgnore(compact('name', 'value', 'description') + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            foreach (['check_in_photo_sha256', 'check_out_photo_sha256', 'check_in_photo_dhash', 'check_out_photo_dhash'] as $column) {
                $table->dropIndex([$column]);
                $table->dropColumn($column);
            }
        });
        DB::table('settings')->whereIn('name', array_keys($this->defaults()))->delete();
    }

    private function defaults(): array
    {
        return [
            'attendance_photo_mode' => ['live_camera', 'Mode foto presensi'],
            'min_check_out_time' => ['16:00', 'Jam paling awal presensi pulang'],
            'min_check_out_time_friday' => [null, 'Jam paling awal presensi pulang Jumat'],
        ];
    }
};
