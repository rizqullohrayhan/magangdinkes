<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\AttendanceLocation;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class GroupQuotaConcurrencyTest extends TestCase
{
    public function test_concurrent_acceptance_for_one_remaining_slot_commits_exactly_once(): void
    {
        $database = getenv('SIMAGANG_RACE_DATABASE');
        if (! $database || ! preg_match('/^simagang_r1_test_[a-f0-9]+$/', $database)) {
            $this->markTestSkipped('SIMAGANG_RACE_DATABASE harus menunjuk skema MySQL uji yang sudah dimigrasi.');
        }

        config(['database.default' => 'mysql', 'database.connections.mysql.database' => $database, 'database.connections.mysql.url' => null]);
        DB::purge('mysql');
        $subdivision = Subdivision::factory()->create();
        $quota = SubdivisionQuota::factory()->create([
            'subdivision_id' => $subdivision->id, 'quota' => 1,
            'period_start' => now()->subDay()->toDateString(), 'period_end' => now()->addMonth()->toDateString(),
        ]);
        $row = [
            'subdivision_id' => $subdivision->id,
            'supervisor_id' => Supervisor::factory()->create(['subdivision_id' => $subdivision->id])->id,
            'attendance_location_id' => AttendanceLocation::factory()->create(['subdivision_id' => $subdivision->id])->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
        ];
        $applications = Application::factory()->count(2)->create(['preferred_subdivision_id' => $subdivision->id]);
        $workers = [];
        $code = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            $application = \App\Models\Application::findOrFail($argv[1]);
            $row = json_decode($argv[2], true, flags: JSON_THROW_ON_ERROR);
            $row['accepted'] = true;
            $member = $application->members()->sole();
            echo "ready\n";
            try {
                $app->make(\App\Services\ApplicationWorkflowService::class)
                    ->accept($application, ['members' => [$member->id => $row]]);
                echo "accepted\n";
            } catch (\Illuminate\Validation\ValidationException $error) {
                if (! str_contains($error->errors()["members.{$member->id}.subdivision_id"][0] ?? '', 'sisa 0')) {
                    throw $error;
                }
                echo "quota-full\n";
            }
            PHP;
        $connection = config('database.connections.mysql');

        DB::beginTransaction();
        try {
            SubdivisionQuota::query()->lockForUpdate()->findOrFail($quota->id);
            foreach ($applications as $application) {
                $worker = new Process([PHP_BINARY, '-r', $code, (string) $application->id, json_encode($row, JSON_THROW_ON_ERROR)], base_path(), [
                    'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $database, 'DB_URL' => '',
                    'DB_HOST' => $connection['host'], 'DB_PORT' => (string) $connection['port'],
                    'DB_USERNAME' => $connection['username'], 'DB_PASSWORD' => $connection['password'] ?? '',
                    'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'CACHE_STORE' => 'array',
                ], timeout: 15);
                $worker->start();
                $workers[] = $worker;
            }

            foreach ($workers as $worker) {
                $this->assertTrue($worker->waitUntil(fn ($type, $output) => str_contains($output, 'ready')), $worker->getErrorOutput());
            }
        } finally {
            DB::rollBack();
        }

        $results = [];
        foreach ($workers as $worker) {
            $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
            $results[] = trim(str_replace("ready\n", '', str_replace("\r\n", "\n", $worker->getOutput())));
        }

        $this->assertEqualsCanonicalizing(['accepted', 'quota-full'], $results);
        $this->assertSame(1, Placement::query()->whereIn('application_id', $applications->modelKeys())->active()->count());
        $this->assertSame(1, Application::query()->whereKey($applications->modelKeys())->status(ApplicationStatus::SUBMITTED)->count());
    }
}
