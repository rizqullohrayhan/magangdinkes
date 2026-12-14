<?php

namespace Tests\Feature;

use App\Enums\FinalReportStatus;
use App\Enums\PlacementStatus;
use App\Models\Attendance;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\FinalReportProduct;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Supervisor;
use App\Models\Task;
use App\Models\TaskLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ProjectLinksAndFinalProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_project_tracking_url_is_safe_editable_and_visible_to_both_roles(): void
    {
        $placement = Placement::factory()->active()->create();
        $supervisor = $placement->supervisor->user;
        $participant = $placement->intern->user;
        $data = ['name' => 'Tracking R5', 'status' => 'ongoing'];
        $this->actingAs($supervisor);
        foreach (['javascript:alert(1)', 'data:text/html,test', '//example.test', 'ftp://example.test', 'https://example.test/'.str_repeat('a', 2048)] as $url) {
            $this->post(route('sv.projects.store'), $data + ['tracking_url' => $url])->assertSessionHasErrors('tracking_url');
        }
        $url = 'https://example.test/tracking?a=1&b=2';
        $this->post(route('sv.projects.store'), $data + ['tracking_url' => $url])->assertSessionHasNoErrors();
        $project = Project::query()->sole();
        Task::factory()->for($project)->create(['assigned_to' => $placement->id]);
        $this->get(route('sv.projects'))->assertOk()->assertSee('Buka tracking')->assertSee(e($url), false);
        $this->get(route('sv.board'))->assertOk()->assertSee('Buka tracking');
        $this->actingAs($participant)->get(route('in.tasks'))->assertOk()->assertSee('Buka tracking')
            ->assertSee('target="_blank" rel="noopener noreferrer"', false);

        $this->actingAs($supervisor)->put(route('sv.projects.update', $project), $data + ['tracking_url' => 'http://example.test/baru'])
            ->assertSessionHasNoErrors();
        $this->assertSame('http://example.test/baru', $project->refresh()->tracking_url);
        $this->put(route('sv.projects.update', $project), $data + ['tracking_url' => null])->assertSessionHasNoErrors();
        $this->assertNull($project->refresh()->tracking_url);
    }

    public function test_task_links_enforce_role_task_ownership_author_ownership_and_limit(): void
    {
        $placement = Placement::factory()->active()->create();
        $supervisor = $placement->supervisor->user;
        $participant = $placement->intern->user;
        $project = Project::factory()->create(['created_by' => $supervisor->id]);
        $task = Task::factory()->for($project)->create(['assigned_to' => $placement->id]);
        $otherTask = Task::factory()->for($project)->create(['assigned_to' => $placement->id]);

        $this->actingAs($participant)->post(route('in.tasks.links.store', $task), ['url' => 'data:text/html,test'])
            ->assertSessionHasErrors('url')->assertSessionHas('open_task', $task->id);
        $this->post(route('in.tasks.links.store', $task), ['url' => 'https://example.test/detail', 'label' => '<b>Catatan</b>'])
            ->assertSessionHasNoErrors();
        $link = $task->links()->sole();
        $this->get(route('in.tasks'))->assertOk()->assertSee('1 tautan')->assertSee('&lt;b&gt;Catatan&lt;/b&gt;', false)
            ->assertDontSee('<b>Catatan</b>', false);

        $this->actingAs(User::factory()->intern()->create())->post(route('in.tasks.links.store', $task), ['url' => 'http://example.test'])->assertForbidden();
        $this->actingAs(Supervisor::factory()->create()->user)->post(route('sv.tasks.links.store', $task), ['url' => 'http://example.test'])->assertForbidden();
        $this->actingAs($supervisor)->delete(route('sv.tasks.links.destroy', [$task, $link]))->assertForbidden();
        $this->post(route('sv.tasks.links.store', $task), ['url' => 'http://example.test', 'label' => 'Pembimbing'])->assertSessionHasNoErrors();
        TaskLink::factory()->count(8)->for($task)->create();
        $this->post(route('sv.tasks.links.store', $task), ['url' => 'https://example.test/batas'])->assertSessionHasErrors('url');
        $this->assertSame(10, $task->links()->count());
        $this->actingAs($participant)->delete(route('in.tasks.links.destroy', [$otherTask, $link]))->assertForbidden();
        $this->delete(route('in.tasks.links.destroy', [$task, $link]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('task_links', ['id' => $link->id]);
    }

    public function test_many_products_are_private_ordered_and_survive_a_new_report_version(): void
    {
        $placement = Placement::factory()->active()->create();
        $participant = $placement->intern->user;
        $report = FinalReport::factory()->create(['placement_id' => $placement->id, 'status' => FinalReportStatus::REVISION]);
        $url = 'https://example.test/produk';
        $this->actingAs($participant)->get(route('in.final-report'))->assertOk()->assertSee('Hasil Produk')->assertSee('Tambah baris');
        $this->post(route('in.final-report-products.store'), ['products' => [
            ['title' => 'Berkas hasil', 'type' => 'file', 'file' => $this->pdf()],
            ['title' => 'Tautan hasil', 'description' => '<script>teks</script>', 'type' => 'link', 'url' => $url],
        ]])->assertSessionHasNoErrors();
        [$file, $link] = $placement->finalReportProducts()->get()->all();
        $this->assertSame([1, 2], $placement->finalReportProducts()->pluck('sort_order')->all());
        Storage::disk('local')->assertExists($file->file_path);
        $this->assertSame('application/pdf', $file->mime);

        $this->post(route('in.final-report.store'), ['file' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $report->placement->finalReports()->count());
        $this->assertSame([$file->id, $link->id], $placement->finalReportProducts()->pluck('id')->all());
        $this->get(route('in.final-report-products.download', $file))->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=produk.pdf');

        $this->actingAs($placement->supervisor->user)->get(route('sv.final-reports'))->assertOk()
            ->assertSee($file->title)->assertSee('Buka tautan produk')
            ->assertDontSee('<script>teks</script>', false);
        $this->get(route('sv.final-report-products.download', $file))->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=produk.pdf');
        $this->get(route('sv.final-report-products.download', $link))->assertNotFound();
        $this->actingAs(Supervisor::factory()->create()->user)->get(route('sv.final-report-products.download', $file))->assertForbidden();
        $this->actingAs(Placement::factory()->active()->create()->intern->user);
        $this->get(route('in.final-report-products.download', $file))->assertForbidden();
        $this->delete(route('in.final-report-products.destroy', $file))->assertForbidden();
        $this->put(route('in.final-report-products.update', $file), ['title' => 'Ubah', 'type' => 'file'])->assertForbidden();

        $placement->update(['status' => PlacementStatus::COMPLETED]);
        $latest = $placement->finalReports()->orderByDesc('version')->firstOrFail();
        $this->actingAs($placement->supervisor->user)->get(route('sv.final-reports.file', $latest))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', "inline; filename=laporan-v{$latest->version}.pdf");
        $this->actingAs($participant)->get(route('in.final-report'))->assertOk()->assertSee($file->title)
            ->assertDontSee('Simpan hasil produk');
        $this->get(route('in.final-report.download', $latest))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', "inline; filename=laporan-akhir-v{$latest->version}.pdf");
    }

    public function test_file_metadata_can_change_without_upload_and_approval_freezes_all_writes(): void
    {
        $placement = Placement::factory()->active()->create();
        $this->actingAs($placement->intern->user)->post(route('in.final-report-products.store'), ['products' => [
            ['title' => 'Versi awal', 'type' => 'file', 'file' => $this->pdf()],
            ['title' => 'Hapus nanti', 'type' => 'link', 'url' => 'https://example.test/hapus'],
        ]])->assertSessionHasNoErrors();
        [$file, $link] = $placement->finalReportProducts()->get()->all();
        $original = $file->file_path;
        $target = route('in.final-report-products.update', $file);
        $this->put($target, ['title' => 'Judul baru', 'type' => 'file'])->assertSessionHasNoErrors();
        $this->assertSame($original, $file->refresh()->file_path);
        $this->put($target, ['title' => 'Ganti jenis', 'type' => 'link', 'url' => 'https://example.test/ganti'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($original);
        $this->delete(route('in.final-report-products.destroy', $link))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($link);

        $report = FinalReport::factory()->create(['placement_id' => $placement->id, 'status' => FinalReportStatus::SUBMITTED]);
        $this->actingAs($placement->supervisor->user)->post(route('sv.final-reports.decision', $report), ['decision' => 'approve'])
            ->assertSessionHasNoErrors();
        $this->actingAs($placement->intern->user)->get(route('in.final-report'))->assertOk()->assertDontSee('Simpan hasil produk');
        Storage::disk('local')->put($report->file_path, '%PDF-1.4');
        $this->get(route('in.final-report.download', $report))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', "inline; filename=laporan-akhir-v{$report->version}.pdf");
        $this->put($target, ['title' => 'Ubah terkunci', 'type' => 'link', 'url' => 'https://example.test'])->assertForbidden();
        $this->delete(route('in.final-report-products.destroy', $file))->assertForbidden();
        $this->post(route('in.final-report-products.store'), ['products' => [['title' => 'Baru', 'type' => 'link', 'url' => 'https://example.test']]])->assertForbidden();
    }

    public function test_batch_limits_and_invalid_payloads_do_not_create_partial_records(): void
    {
        $placement = Placement::factory()->active()->create();
        $this->actingAs($placement->intern->user);
        $path = route('in.final-report-products.store');
        $link = ['title' => 'Contoh', 'type' => 'link', 'url' => 'https://example.test'];
        $this->post($path, ['products' => [$link, [...$link, 'url' => 'javascript:alert(1)']]])
            ->assertSessionHasErrors('products.1.url');
        $this->post($path, ['products' => [
            $link, ['title' => 'Berkas palsu', 'type' => 'file', 'file' => UploadedFile::fake()->createWithContent('palsu.pdf', '<?php echo "x";')],
        ]])->assertSessionHasErrors('products.1.file');
        config(['final_reports.max_file_mb' => 1]);
        $this->post($path, ['products' => [
            ['title' => 'Terlalu besar', 'type' => 'file', 'file' => UploadedFile::fake()->create('besar.pdf', 1025, 'application/pdf')],
        ]])->assertSessionHasErrors('products.0.file');
        $this->assertDatabaseCount('final_report_products', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post($path, ['products' => array_fill(0, 21, $link)])->assertSessionHasErrors('products');
        $this->post($path, ['products' => array_fill(0, 20, $link)])->assertSessionHasNoErrors();
        $this->post($path, ['products' => [$link]])->assertSessionHasErrors('products');
        $this->assertDatabaseCount('final_report_products', 20);
    }

    public function test_real_zip_and_office_archives_are_accepted_and_renamed_zip_is_rejected(): void
    {
        $placement = Placement::factory()->active()->create();
        $this->actingAs($placement->intern->user);
        $url = route('in.final-report-products.store');
        $this->post($url, ['products' => [
            ['title' => 'ZIP biasa', 'type' => 'file', 'file' => $this->archive('produk.zip', false)],
            ['title' => 'Word', 'type' => 'file', 'file' => $this->archive('produk.docx', true)],
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('final_report_products', 2);
        $this->post($url, ['products' => [
            ['title' => 'Word palsu', 'type' => 'file', 'file' => $this->archive('produk.docx', false)],
        ]])->assertSessionHasErrors('products.0.file');
        $this->assertDatabaseCount('final_report_products', 2);
    }

    private function archive(string $name, bool $word): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'product-test-');
        try {
            $archive = new ZipArchive;
            $archive->open($path, ZipArchive::OVERWRITE);
            if ($word) {
                $archive->addFromString('[Content_Types].xml', '<Types><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
                $archive->addFromString('word/document.xml', '<document/>');
            } else {
                $archive->addFromString('produk.txt', 'Contoh produk.');
            }
            $archive->close();

            return UploadedFile::fake()->createWithContent($name, file_get_contents($path));
        } finally {
            unlink($path);
        }
    }

    public function test_certificate_product_requirement_is_opt_in(): void
    {
        $date = now()->subWeek()->startOfWeek()->toDateString();
        $placement = Placement::factory()->active()->create(['start_date' => $date, 'end_date' => $date]);
        Evaluation::factory()->locked()->create(['placement_id' => $placement->id]);
        FinalReport::factory()->approved()->create(['placement_id' => $placement->id]);
        Attendance::factory()->present()->create(['placement_id' => $placement->id, 'date' => $date]);
        $this->assertFalse(config('final_reports.require_final_products'));
        config(['final_reports.require_final_products' => true]);

        $url = route('hr.certificates.create', $placement);
        $this->actingAs(User::factory()->hrAdmin()->create())->post($url)->assertSessionHasErrors('certificate');
        FinalReportProduct::factory()->for($placement)->create();
        $this->post($url)->assertSessionHasNoErrors();
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('Produk.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
    }
}
