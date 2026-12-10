<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Subdivision;
use App\Models\User;
use App\Notifications\QueuedResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Verifies access, account creation and all-or-nothing Pembimbing imports. */
class SupervisorImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'name,email,employee_number,position,phone,subdivision_code';

    /**
     * Import an Excel file with text identifiers and avoid duplicate accounts or invitations on retry.
     *
     * @return void
     */
    public function test_sdmk_can_import_xlsx_and_download_the_template(): void
    {
        Notification::fake();
        $admin = User::factory()->hrAdmin()->create();
        $subdivision = Subdivision::factory()->create(['code' => 'SD-01', 'is_active' => true]);
        $this->actingAs($admin)->get(route('hr.master.supervisors.index'))->assertOk()->assertSee('Impor data Pembimbing');
        $template = $this->get(route('hr.master.supervisors.template'))->assertDownload('template-pembimbing.csv');
        $this->assertSame(self::HEADER."\r\n", $template->getContent());

        $book = new Spreadsheet;
        $sheet = $book->getSheet(0);
        $sheet->fromArray(explode(',', self::HEADER));
        $sheet->fromArray(['Pembimbing A', 'A@example.test', null, 'Analis', null, 'sd-01'], null, 'A2');
        $sheet->setCellValueExplicit('C2', '001234', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E2', '08123456', DataType::TYPE_STRING);
        $path = tempnam(sys_get_temp_dir(), 'supervisors-xlsx-');
        try {
            (new Xlsx($book))->save($path);
            $contents = file_get_contents($path);
        } finally {
            unlink($path);
            $book->disconnectWorksheets();
        }

        $route = route('hr.master.supervisors.import');
        $this->post($route, ['supervisor_file' => UploadedFile::fake()->createWithContent('pembimbing.xlsx', $contents)])
            ->assertRedirect(route('hr.master.supervisors.index'))
            ->assertSessionHas('supervisors_import_status', 'Impor Pembimbing selesai. 1 akun dibuat dan 0 duplikat dilewati.');
        $user = User::query()->where('email', 'a@example.test')->sole();
        $this->assertSame(UserRole::SUPERVISOR, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertDatabaseHas('supervisors', [
            'user_id' => $user->id, 'subdivision_id' => $subdivision->id,
            'employee_number' => '001234', 'position' => 'Analis', 'phone' => '08123456',
        ]);
        $this->assertDatabaseHas('audit_logs', ['table_name' => 'supervisors', 'record_id' => $user->supervisor->id, 'user_id' => $admin->id]);

        $this->post($route, ['supervisor_file' => UploadedFile::fake()->createWithContent('pembimbing.xlsx', $contents)])
            ->assertSessionHas('supervisors_import_status', 'Impor Pembimbing selesai. 0 akun dibuat dan 1 duplikat dilewati.');
        Notification::assertSentToTimes($user, QueuedResetPasswordNotification::class, 1);
    }

    /**
     * Reject an inactive subdivision and an email of another role without creating earlier valid rows.
     *
     * @return void
     */
    public function test_invalid_references_prevent_all_csv_rows_from_being_imported(): void
    {
        Notification::fake();
        $intern = User::factory()->intern()->create(['email' => 'intern@example.test']);
        Subdivision::factory()->create(['code' => 'INACTIVE', 'is_active' => false]);
        $route = route('hr.master.supervisors.import');
        $csv = self::HEADER."\nPembimbing A,a@example.test,,,,\n";
        $upload = UploadedFile::fake()->createWithContent('pembimbing.csv', $csv);
        $this->actingAs($intern)->post($route, ['supervisor_file' => $upload])->assertForbidden();
        $this->get(route('hr.master.supervisors.template'))->assertForbidden();

        $this->actingAs(User::factory()->hrAdmin()->create());
        foreach (['b@example.test,,,,INACTIVE', 'INTERN@example.test,,,,'] as $invalid) {
            $upload = UploadedFile::fake()->createWithContent('pembimbing.csv', $csv."Pembimbing B,{$invalid}\n");
            $this->from(route('hr.master.supervisors.index'))->followingRedirects()
                ->post($route, ['supervisor_file' => $upload])->assertOk()->assertSee('Baris 3');
        }
        $this->assertDatabaseCount('supervisors', 0);
        $this->assertDatabaseMissing('users', ['email' => 'a@example.test']);
        Notification::assertNothingSent();

        $this->post($route, ['supervisor_file' => UploadedFile::fake()->createWithContent('pembimbing.csv', $csv)])
            ->assertSessionHasNoErrors();
        $user = User::query()->where('email', 'a@example.test')->sole();
        $this->assertNull($user->supervisor->subdivision_id);
        Notification::assertSentToTimes($user, QueuedResetPasswordNotification::class, 1);
    }
}
