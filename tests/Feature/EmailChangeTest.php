<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\EmailChangeRequest as Change;
use App\Models\Intern;
use App\Models\User;
use App\Notifications\ApplicationGroupSummaryNotification;
use App\Notifications\EmailChangeNotification as Notice;
use App\Notifications\QueuedResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Verify public ownership challenges, authenticated controls and privileged recovery. */
class EmailChangeTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $email = 'new@example.test';

    /** Isolate all deliveries and start with an authenticated participant. */
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->owner = User::factory()->intern()->create();
        $this->actingAs($this->owner);
    }

    /** @return string Latest signed action sent to an explicit address. */
    private function link(string $label): string
    {
        return Notification::sent(new AnonymousNotifiable, Notice::class, fn ($n) => $n->label === $label)->last()->url;
    }

    /** Simulate the browser submitting the fragment only in the POST body. */
    private function submitLink(string $url, array $fields = []): TestResponse
    {
        [$signed,$token] = explode('#', $url);

        return $this->post($signed, ['token' => $token] + $fields);
    }

    /** @return array Valid proof for the account factory. */
    private function data(): array
    {
        return ['new_email' => $this->email, 'current_password' => 'password'];
    }

    /** Require valid proof and hide archived ownership. */
    public function test_validation_and_rate_limits(): void
    {
        $url = route('email.store');
        $this->post($url, ['current_password' => 'wrong'] + $this->data())->assertSessionHasErrors('current_password');
        $archived = User::factory()->create();
        $archived->delete();
        foreach (['bad', $this->owner->email, User::factory()->create()->email, $archived->email] as $email) {
            $response = $this->post($url, ['new_email' => $email] + $this->data())->assertSessionHasErrors('new_email');
        }
        $response->assertSessionHasErrors(['new_email' => 'Email ini tidak dapat digunakan. Hubungi admin bila perlu.']);
        $this->assertSoftDeleted($archived);
        $this->actingAs(User::factory()->create())->post($url, $this->data())->assertTooManyRequests();
        $this->assertDatabaseCount('email_change_requests', 0);
    }

    /** Enforce one live reservation, resend rotation, profile and old mailbox cancellation. */
    public function test_reservations_and_cancel(): void
    {
        $url = route('email.store');
        $this->post($url, $this->data())->assertSessionHasNoErrors();
        $first = Change::sole();
        $old = $this->link('Konfirmasi');
        $this->actingAs(User::factory()->create())->post($url, $this->data())->assertSessionHasErrors('new_email');
        $this->actingAs($this->owner)->post($url, ['new_email' => 'second@example.test'] + $this->data())->assertSessionHasNoErrors();
        $this->assertNotNull($first->refresh()->cancelled_at);
        $this->submitLink($old)->assertSee('dibatalkan');
        $second = Change::pending()->sole();
        $before = $this->link('Konfirmasi');
        $this->post(route('email.pending', [$second, 'resend']))->assertSessionHasNoErrors();
        $this->submitLink($before)->assertSee('sudah digunakan');
        $this->submitLink($this->link('Ini bukan saya, batalkan'))->assertSee('dibatalkan');
        $this->post($url, $this->data())->assertSessionHasNoErrors();
        $this->post(route('email.pending', [Change::pending()->sole(), 'cancel']))->assertSessionHasNoErrors();
        $this->assertFalse(Change::pending()->exists());
        $this->assertSame($this->owner->email, $this->owner->fresh()->email);
    }

    /** Confirm once, revoke both reset tokens, preserve historical records and enforce cooldown. */
    public function test_confirmation_and_recovery(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $user = $this->owner;
        $old = $user->email;
        $intern = Intern::factory()->create(['user_id' => $user->id]);
        $app = Application::factory()->create(['email' => $old, 'intern_id' => $intern->id]);
        $remember = $user->remember_token;
        foreach ([$old, $this->email] as $i => $email) {
            DB::table('password_reset_tokens')->insert(['email' => $email, 'token' => 'stale']);
            DB::table('sessions')->insert(['id' => 's'.$i, 'user_id' => $user->id, 'payload' => 'test', 'last_activity' => time()]);
        }
        $this->post(route('email.store'), ['new_email' => ' NEW@example.test '] + $this->data())->assertSessionHasNoErrors();
        $this->assertSame($old, $user->fresh()->email);
        $url = $this->link('Konfirmasi');
        $this->get($url)->assertOk()->assertSee('Konfirmasi perubahan');
        $this->submitLink(str_replace('signature=', 'signature=x', $url))->assertForbidden();
        $this->submitLink($url)->assertSee('masuk kembali');
        $this->assertGuest();
        $this->submitLink($url)->assertSee('sudah digunakan');
        $user->refresh();
        $this->assertSame($this->email, $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->email_changed_at);
        $this->assertNotSame($remember, $user->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertSame($old, $app->fresh()->email);
        $this->assertSame($old, $app->members()->sole()->email);
        $this->assertSame($this->email, $user->routeNotificationFor('mail'));
        Notification::assertSentOnDemand(Notice::class, fn ($n, $c, $to) => $n->label === 'Pulihkan' && $to->routes['mail'] === $old);
        Notification::assertSentOnDemand(Notice::class, fn ($n, $c, $to) => $n->title === 'Email berhasil diubah' && $to->routes['mail'] === $this->email);
        $this->actingAs($user)->post(route('email.store'), ['new_email' => $old] + $this->data())->assertSessionHasErrors('new_email');
        $this->submitLink($this->link('Pulihkan'))->assertSee('dipulihkan');
        $this->assertSame($old, $user->refresh()->email);
        $this->assertFalse(Hash::check('password', $user->password));
        Notification::assertSentTo($admin, Notice::class);
        Notification::assertSentTo($user, QueuedResetPasswordNotification::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'email_reverted']);
    }

    /** Recheck competing registration, expiration and the recovery window. */
    public function test_race_and_expiration(): void
    {
        $this->post(route('email.store'), $this->data());
        $url = $this->link('Konfirmasi');
        User::factory()->create(['email' => $this->email]);
        $this->submitLink($url)->assertOk()->assertSee('tidak dapat digunakan');
        $this->travel(61)->minutes();
        $this->submitLink($url)->assertForbidden()->assertSee('kedaluwarsa');
        $this->post(route('email.store'), ['new_email' => 'other@example.test'] + $this->data());
        $this->submitLink($this->link('Konfirmasi'))->assertSee('masuk kembali');
        $this->travel(8)->days();
        $this->submitLink($this->link('Pulihkan'))->assertForbidden();
        $this->assertSame('other@example.test', $this->owner->fresh()->email);
    }

    /** Limit SDMK visibility and require all operator evidence. */
    public function test_assistance_permissions(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $url = route('hr.email.store', $this->owner);
        $this->post($url, $this->data())->assertForbidden();
        $this->get(route('hr.email.history'))->assertForbidden();
        $this->actingAs($admin)->post(route('hr.email.store', $admin))->assertForbidden();
        $this->post(route('hr.email.store', User::factory()->executive()->create()))->assertForbidden();
        $this->post($url, ['new_email' => $this->email])->assertSessionHasErrors(['current_password', 'verified', 'reason']);
        $this->get(route('hr.email.history', ['account' => $this->owner->id]))->assertOk()->assertSee('verifikasi identitas');
        $this->getJson(route('hr.email.lookup', ['q' => substr($admin->email, 0, 3)]))->assertOk()->assertDontSee($admin->email);
    }

    /** Keep failed identity attempts across requests, then require password setup on success. */
    public function test_assisted_intern_identity(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        Intern::factory()->create(['user_id' => $this->owner->id, 'student_number' => '00123']);
        $url = route('hr.email.store', $this->owner);
        $data = $this->data() + ['verified' => '1', 'reason' => 'Akses email hilang'];
        $this->actingAs($admin)->post($url, $data)->assertSessionHasNoErrors();
        $link = $this->link('Konfirmasi');
        $this->get($link)->assertSee('NIM/NIS');
        for ($i = 0; $i < 5; $i++) {
            $this->submitLink($link, ['student_number' => '123'])->assertSee($i === 4 ? 'dibatalkan' : 'salah');
        }
        $this->assertNotNull(Change::sole()->cancelled_at);
        $this->assertNotSame($this->email, $this->owner->fresh()->email);
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->submitLink($this->link('Konfirmasi'), ['student_number' => '00123'])->assertSee('menetapkan kata sandi');
        $this->assertSame($this->email, $this->owner->fresh()->email);
        Notification::assertSentTo($this->owner, QueuedResetPasswordNotification::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'email_requested', 'user_id' => $admin->id]);
        $this->get(route('hr.email.history'))->assertOk()->assertSee('Akses email hilang')->assertSee('Dikonfirmasi');
    }

    /** Hydrate queued account mail after an address change and keep public secrets out of audit. */
    public function test_queue_refreshes_the_recipient_and_encrypts_links(): void
    {
        $job = new SendQueuedNotifications($this->owner, new ApplicationGroupSummaryNotification('TEST', []), ['mail']);
        $serialized = serialize($job);
        $this->post(route('email.store'), $this->data())->assertSessionHasNoErrors();
        $notice = Notification::sent(new AnonymousNotifiable, Notice::class)->first();
        $queued = new SendQueuedNotifications(new AnonymousNotifiable, $notice, ['mail']);
        $this->assertTrue($queued->shouldBeEncrypted);
        $secret = parse_url($this->link('Konfirmasi'), PHP_URL_FRAGMENT);
        $this->assertSame(hash('sha256', $secret), Change::sole()->confirm_token_hash);
        $this->submitLink($this->link('Konfirmasi'))->assertOk();
        $this->assertSame($this->email, unserialize($serialized)->notifiables->sole()->routeNotificationFor('mail'));
        $this->assertStringNotContainsString($secret, DB::table('audit_logs')->get()->toJson());
    }

    /** Exercise all profile roles and the separate per-user limit across IPs. */
    public function test_roles_and_account_throttle(): void
    {
        foreach (['hr' => 'hrAdmin', 'in' => 'intern', 'sv' => 'supervisor', 'ex' => 'executive'] as $prefix => $state) {
            $actor = User::factory()->$state()->create();
            $this->actingAs($actor)->get(route($prefix.'.profile.show'))->assertOk()->assertSee('Ubah email');
            $this->post(route('email.store'), ['new_email' => $prefix.'@example.test'] + $this->data())->assertSessionHasNoErrors();
        }
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$i])->post(route('email.store'), $this->data());
            if ($i < 5) {
                $response->assertSessionHasNoErrors();
            }
        }
        $response->assertTooManyRequests();
    }

    /** SDMK assistance must verify the operator and force setup for supervisors. */
    public function test_supervisor_assistance_requires_the_admin_password(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $target = User::factory()->supervisor()->create();
        $url = route('hr.email.store', $target);
        $data = $this->data() + ['verified' => 1, 'reason' => 'Akses email hilang'];
        $this->actingAs($admin)->post($url, ['current_password' => 'wrong'] + $data)->assertSessionHasErrors('current_password');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->assertSame($target->email, $target->fresh()->email);
        $this->submitLink($this->link('Konfirmasi'))->assertSee('menetapkan kata sandi');
        $this->assertSame($this->email, $target->refresh()->email);
        $this->assertFalse(Hash::check('password', $target->password));
        $this->assertAuthenticatedAs($admin);
        Notification::assertSentTo($target, QueuedResetPasswordNotification::class);
    }

    /** Require interactive approval and preserve address uniqueness in emergency recovery. */
    public function test_console(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        foreach ([$this->owner->email, $this->email] as $i => $email) {
            $this->artisan('user:change-email', ['id' => $admin->id, 'email' => $email, '--reason' => 'Akses email hilang'])
                ->expectsConfirmation("Ganti email akun #{$admin->id} menjadi {$email}?",'yes')->assertExitCode(1 - $i);
        }
        $this->assertDatabaseHas('audit_logs',['action' => 'email_console']);
        $this->assertSame($this->email,$admin->fresh()->email);
    }
}
