<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\RenstraItem;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Verifies master data management, CSV import and project access for Renstra. */
class RenstraWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Check template access, Excel-style CSV input, auditing and duplicate handling on retry.
     *
     * @return void
     */
    public function test_hr_can_download_template_and_import_renstra_without_overwriting_duplicates(): void
    {
        $this->actingAs($admin = User::factory()->hrAdmin()->create());
        $template = $this->get(route('hr.master.renstra.template'))->assertDownload('template-renstra.csv');
        $this->assertSame("code,program_name,indicator,is_active\r\n", $template->getContent());
        $this->get(route('hr.master.renstra.index'))->assertOk()->assertSee('Impor data Renstra');

        $csv = "\xEF\xBB\xBFcode;program_name;indicator;is_active\r\n"
            ."001;\"Program; Promosi\";Indikator A;0\r\n"
            ."001;\"Program; Promosi\";Indikator A;1\r\n"
            .";Program B;Indikator B;\r\n";
        $route = route('hr.master.renstra.import');
        $this->post($route, ['renstra_file' => UploadedFile::fake()->createWithContent('renstra.csv', $csv)])
            ->assertRedirect(route('hr.master.renstra.index'))
            ->assertSessionHas('renstra_import_status', 'Impor Renstra selesai. 2 data ditambahkan dan 1 duplikat dilewati.');

        $item = RenstraItem::query()->where('code', '001')->sole();
        $this->assertSame('Program; Promosi', $item->program_name);
        $this->assertFalse($item->is_active);
        $this->assertDatabaseHas('renstra_items', ['code' => null, 'program_name' => 'Program B', 'is_active' => true]);
        $this->assertDatabaseHas('audit_logs', ['table_name' => 'renstra_items', 'record_id' => $item->id, 'user_id' => $admin->id]);

        $this->post($route, ['renstra_file' => UploadedFile::fake()->createWithContent('renstra.csv', $csv)])
            ->assertSessionHas('renstra_import_status', 'Impor Renstra selesai. 0 data ditambahkan dan 3 duplikat dilewati.');
        $this->assertDatabaseCount('renstra_items', 2);
    }

    /**
     * Reject unauthorized uploads, unsupported extensions, and an invalid row after a valid row.
     *
     * @return void
     */
    public function test_renstra_import_rejects_invalid_uploads_and_does_not_save_partial_data(): void
    {
        $route = route('hr.master.renstra.import');
        $csv = "code,program_name,indicator,is_active\n1,Program A,Indikator A,1\n2,Program B,,1\n";
        $upload = UploadedFile::fake()->createWithContent('renstra.csv', $csv);

        $this->actingAs(User::factory()->intern()->create())->post($route, ['renstra_file' => $upload])->assertForbidden();
        $this->get(route('hr.master.renstra.template'))->assertForbidden();

        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->post($route, ['renstra_file' => UploadedFile::fake()->createWithContent('renstra.txt', $csv)])
            ->assertSessionHasErrors('renstra_file');
        $this->from(route('hr.master.renstra.index'))->followingRedirects()
            ->post($route, ['renstra_file' => $upload])->assertOk()->assertSee('Baris 3');
        $this->assertDatabaseCount('renstra_items', 0);
    }

    /**
     * Verify XLSX uses the first worksheet, preserves text codes and skips duplicate imports.
     *
     * @return void
     */
    public function test_hr_can_import_the_first_xlsx_worksheet(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $book = new Spreadsheet;
        $sheet = $book->getSheet(0);
        $sheet->fromArray(['code', 'program_name', 'indicator', 'is_active']);
        $sheet->setCellValueExplicit('A3', '001', DataType::TYPE_STRING);
        $sheet->fromArray(['Program Renstra', 'Indikator Excel', false], null, 'B3', true);
        $book->createSheet()->setCellValue('A1', 'Lembar lain');
        $book->setActiveSheetIndex(1);

        $route = route('hr.master.renstra.import');
        $this->post($route, ['renstra_file' => $this->xlsxUpload($book)])
            ->assertSessionHas('renstra_import_status', 'Impor Renstra selesai. 1 data ditambahkan dan 0 duplikat dilewati.');
        $this->post($route, ['renstra_file' => $this->xlsxUpload($book)])
            ->assertSessionHas('renstra_import_status', 'Impor Renstra selesai. 0 data ditambahkan dan 1 duplikat dilewati.');
        $this->assertDatabaseCount('renstra_items', 1);
        $this->assertDatabaseHas('renstra_items', ['code' => '001', 'indicator' => 'Indikator Excel', 'is_active' => false]);
    }

    /**
     * Reject formulas in uploaded workbooks before any rows are saved.
     *
     * @return void
     */
    public function test_renstra_import_rejects_xlsx_formulas_without_saving_rows(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $book = new Spreadsheet;
        $book->getSheet(0)->fromArray([
            ['code', 'program_name', 'indicator', 'is_active'],
            ['01', 'Program Renstra', 'Indikator Excel', 1],
            ['02', 'Program kedua', '=1+1', 1],
        ]);

        $this->from(route('hr.master.renstra.index'))->followingRedirects()
            ->post(route('hr.master.renstra.import'), ['renstra_file' => $this->xlsxUpload($book)])
            ->assertOk()->assertSee('Sel C3');
        $this->assertDatabaseCount('renstra_items', 0);
    }

    /**
     * Serialize a real XLSX fixture to a temporary upload without evaluating any formulas.
     *
     * @param Spreadsheet $book In-memory workbook fixture.
     * @return UploadedFile
     */
    private function xlsxUpload(Spreadsheet $book): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'renstra-xlsx-');
        try {
            (new Xlsx($book))->setPreCalculateFormulas(false)->save($path);

            return UploadedFile::fake()->createWithContent('renstra.xlsx', file_get_contents($path));
        } finally {
            unlink($path);
        }
    }

    public function test_hr_can_create_and_update_renstra_entries_with_audit_history(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $payload = $this->renstraPayload();

        $this->actingAs($admin)
            ->get(route('hr.master.renstra.index'))
            ->assertOk()
            ->assertSee('Kode program/kegiatan/subkegiatan')
            ->assertSee('Program/kegiatan/subkegiatan')
            ->assertSee('Indikator program/kegiatan/subkegiatan')
            ->assertDontSee('Target 2025')
            ->assertDontSee('Kondisi awal');

        $this->post(route('hr.master.renstra.store'), $payload)->assertRedirect();
        $item = RenstraItem::query()->where('code', $payload['code'])->firstOrFail();

        $this->assertDatabaseHas('renstra_items', [
            'id' => $item->id,
            'code' => $payload['code'],
            'program_name' => $payload['program_name'],
            'indicator' => $payload['indicator'],
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'renstra_items',
            'record_id' => $item->id,
            'action' => 'created',
        ]);

        $this->put(route('hr.master.renstra.update', $item->id), [
            ...$payload,
            'program_name' => 'Program yang diperbarui',
        ])->assertRedirect();

        $this->assertDatabaseHas('renstra_items', [
            'id' => $item->id,
            'program_name' => 'Program yang diperbarui',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'renstra_items',
            'record_id' => $item->id,
            'action' => 'updated',
        ]);

        $this->delete(route('hr.master.renstra.destroy', $item->id))->assertRedirect();

        $this->assertDatabaseHas('renstra_items', [
            'id' => $item->id,
            'is_active' => false,
        ]);
    }

    public function test_invalid_renstra_values_are_rejected_without_creating_a_record(): void
    {
        $admin = User::factory()->hrAdmin()->create();

        $this->from(route('hr.master.renstra.index'))
            ->actingAs($admin)
            ->post(route('hr.master.renstra.store'), [
                ...$this->renstraPayload(),
                'indicator' => '',
            ])
            ->assertSessionHasErrors('indicator');

        $this->assertDatabaseCount('renstra_items', 0);
    }

    public function test_only_hr_admin_can_open_the_renstra_master_page(): void
    {
        foreach ([
            User::factory()->supervisor()->create(),
            User::factory()->intern()->create(),
            User::factory()->executive()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('hr.master.renstra.index'))
                ->assertForbidden();
        }
    }

    public function test_supervisor_can_select_and_update_a_project_renstra_item(): void
    {
        $supervisor = Supervisor::factory()->create();
        $item = RenstraItem::factory()->create([
            'code' => '10203',
            'program_name' => 'Peningkatan Kapasitas Sumber Daya Manusia',
            'indicator' => 'Persentase tenaga kesehatan yang lulus uji kompetensi',
        ]);
        $replacementItem = RenstraItem::factory()->create([
            'program_name' => 'Peningkatan Mutu Pelayanan',
        ]);
        $inactiveItem = RenstraItem::factory()->create([
            'program_name' => 'Renstra nonaktif',
            'is_active' => false,
        ]);

        $this->actingAs($supervisor->user)
            ->get(route('sv.projects'))
            ->assertOk()
            ->assertSee('name="renstra_item_id"', false)
            ->assertSee('10203 · Peningkatan Kapasitas Sumber Daya Manusia')
            ->assertDontSee('Renstra nonaktif');

        $this->post(route('sv.projects.store'), [
            'name' => 'Project Terhubung Renstra',
            'status' => 'ongoing',
            'renstra_item_id' => $item->id,
        ])->assertRedirect();
        $project = Project::query()->where('name', 'Project Terhubung Renstra')->firstOrFail();

        $this->assertSame($item->id, $project->renstra_item_id);
        $this->get(route('sv.projects'))
            ->assertOk()
            ->assertSee('Renstra: 10203 · Peningkatan Kapasitas Sumber Daya Manusia · Persentase tenaga kesehatan yang lulus uji kompetensi');

        $this->actingAs(User::factory()->hrAdmin()->create())
            ->delete(route('hr.master.renstra.destroy', $item->id))
            ->assertRedirect();
        $this->actingAs($supervisor->user)
            ->get(route('sv.projects'))
            ->assertOk()
            ->assertSee('Nonaktif · 10203 · Peningkatan Kapasitas Sumber Daya Manusia · Persentase tenaga kesehatan yang lulus uji kompetensi');

        $this->put(route('sv.projects.update', $project), [
            'name' => $project->name,
            'status' => 'ongoing',
            'renstra_item_id' => $inactiveItem->id,
        ])->assertSessionHasErrors('renstra_item_id');

        $this->put(route('sv.projects.update', $project), [
            'name' => $project->name,
            'status' => 'ongoing',
            'renstra_item_id' => $item->id,
        ])->assertRedirect();

        $this->assertSame($item->id, $project->fresh()->renstra_item_id);

        $this->put(route('sv.projects.update', $project), [
            'name' => $project->name,
            'status' => 'ongoing',
            'renstra_item_id' => $replacementItem->id,
        ])->assertRedirect();

        $this->assertSame($replacementItem->id, $project->fresh()->renstra_item_id);
    }

    /**
     * @return array<string, int|string>
     */
    private function renstraPayload(): array
    {
        return [
            'code' => '10203',
            'program_name' => 'Program Peningkatan Kapasitas',
            'indicator' => 'Persentase tenaga kesehatan yang lulus uji kompetensi',
            'is_active' => 1,
        ];
    }
}
