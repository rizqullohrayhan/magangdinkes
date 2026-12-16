<?php

namespace Tests\Feature;

use App\Enums\PlacementStatus;
use App\Models\ActivityLog;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\Supervisor;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** Verify shared download permissions and the resulting Word table. */
class LogbookDownloadTest extends TestCase
{
    use RefreshDatabase;

    /** Check ownership, empty results, unlock and cancellation on direct requests. @return void */
    public function test_access_tracks_the_current_lock_and_placement(): void
    {
        $placement = Placement::factory()->active()->create();
        $evaluation = Evaluation::factory()->create(['placement_id' => $placement->id, 'locked_at' => null]);
        $users = ['sv' => $placement->supervisor->user, 'in' => $placement->intern->user, 'hr' => User::factory()->hrAdmin()->create()];
        foreach ($users as $prefix => $user) {
            $urls[$prefix] = route($prefix.'.logbook.download', $evaluation);
            $this->actingAs($user)->get($urls[$prefix])->assertForbidden();
        }
        $evaluation->update(['locked_at' => now()]);
        ActivityLog::factory()->submitted()->create(['placement_id' => $placement->id]);
        $this->actingAs($users['in'])->get($urls['in'])->assertRedirect()
            ->assertSessionHasErrors(['logbook' => 'Belum ada log yang divalidasi']);
        ActivityLog::factory()->approved()->create(['placement_id' => $placement->id]);
        $this->actingAs(Intern::factory()->create()->user)->get($urls['in'])->assertForbidden();
        $this->actingAs(Supervisor::factory()->create()->user)->get($urls['sv'])->assertForbidden();
        foreach ($users as $prefix => $user) {
            $response = $this->actingAs($user)->get($urls[$prefix])->assertOk()->assertDownload();
            $path = $response->getFile()->getPathname();
            $response->streamedContent();
            $this->assertFileDoesNotExist($path);
        }
        $this->actingAs($users['hr'])->post(route('hr.evaluations.unlock', $evaluation), ['reason' => 'Koreksi nilai'])->assertRedirect();
        $this->actingAs($users['in'])->get($urls['in'])->assertForbidden();
        $this->get(route('in.placements.history'))->assertSee('Tersedia setelah nilai dikunci')->assertDontSee($urls['in']);
        $evaluation->refresh()->update(['locked_at' => now()]);
        $placement->update(['status' => PlacementStatus::CANCELLED]);
        foreach ($users as $prefix => $user) {
            $this->actingAs($user)->get($urls[$prefix])->assertForbidden();
        }
    }

    /** Inspect the actual package for chronological rows, escaped text and intact signatures. @return void */
    public function test_word_table_contains_only_approved_activities_for_this_placement(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14)->setTime(12, 0));
        $placement = Placement::factory()->active()->create(['start_date' => '2026-10-01', 'end_date' => '2026-12-31']);
        $placement->intern->update(['student_number' => '202602']);
        $placement->intern->user->update(['name' => 'Ayu Lestari']);
        $placement->supervisor->user->update(['name' => 'Dewi & Sari']);
        $evaluation = Evaluation::factory()->locked()->create(['placement_id' => $placement->id]);
        $url = route('in.logbook.download', $evaluation);
        $this->actingAs($placement->intern->user)->get(route('in.placements.history'))->assertSee($url);
        $this->actingAs($placement->supervisor->user)->get(route('sv.evaluations'))->assertSee(route('sv.logbook.download', $evaluation));
        foreach (['draft', 'submitted', 'rejected'] as $state) {
            ActivityLog::factory()->$state()->create(['placement_id' => $placement->id, 'description' => 'Excluded']);
        }
        ActivityLog::factory()->approved()->create(['description' => 'Excluded']);
        for ($i = 0; $i < 45; $i++) {
            ActivityLog::factory()->approved()->create([
                'placement_id' => $placement->id, 'date' => now()->subDays($i),
                'validated_by' => $placement->supervisor->user_id,
                'description' => $i ? "Kegiatan $i" : "Data & <uji> \"A\"\nLanjutan",
            ]);
        }
        $response = $this->actingAs($placement->intern->user)->get($url)->assertOk()
            ->assertDownload('logbook-harian-202602-ayu-lestari.docx')
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        $response->streamedContent();
        $doc = new DOMDocument();
        $this->assertTrue($doc->loadXML($xml));
        $this->assertStringNotContainsString('$'.'{', $xml);
        $this->assertStringNotContainsString('Excluded', $xml);
        $this->assertStringContainsString('Data &amp; &lt;uji&gt; &quot;A&quot;', $xml);
        $this->assertSame(2, substr_count($doc->textContent, 'Dewi & Sari'));
        $this->assertStringContainsString('Surabaya, 14 Desember 2026', $doc->textContent);
        $xpath = new DOMXPath($doc);
        $this->assertSame(1, $xpath->query('(//w:tbl)[2]/w:tr[1]/w:trPr/w:tblHeader')->length);
        $rows = $xpath->query('(//w:tbl)[2]/w:tr[position()>1]');
        $this->assertCount(45, $rows);
        foreach ($rows as $index => $row) {
            $cells = $xpath->query('w:tc', $row);
            $this->assertSame((string) ($index + 1), trim($cells[0]->textContent));
            $this->assertSame('', trim($cells[3]->textContent));
            if ($index < 44) {
                $this->assertSame('Kegiatan '.(44 - $index), trim($cells[2]->textContent));
            } else {
                $this->assertSame('Senin, 14 Desember 2026', trim($cells[1]->textContent));
                $this->assertSame(1, $xpath->query('.//w:br', $cells[2])->length);
            }
        }
    }
}
