<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Models\GoogleInvitationSource;
use App\Overleaf\Reader;
use App\Services\ScheduledInvitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Mockery;
use MongoDB\BSON\ObjectId;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

final class ScheduledInvitationsTest extends TestCase
{
    use RefreshDatabase;

    private const ACTOR = '507f1f77bcf86cd799439011';

    private const URL = 'https://docs.google.com/spreadsheets/d/abcdefghij12345/edit';

    private bool $admin = true;

    private array $existing = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4', 'overleaf.user_admin.enabled' => true,
            'overleaf.user_admin.host' => 'overleaf.example.test', 'overleaf.user_admin.user' => 'manager', 'overleaf.user_admin.key' => __FILE__, 'overleaf.user_admin.known_hosts' => __FILE__]);
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::any(), Mockery::any())->andReturnUsing(fn () => ['_id' => new ObjectId(self::ACTOR), 'email' => 'admin@example.test', 'isAdmin' => $this->admin]);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::any(), Mockery::any())->andReturn(null);
        $reader->shouldReceive('find')->with('users', Mockery::any(), Mockery::any())->andReturnUsing(fn () => $this->existing);
        $this->app->instance(Reader::class, $reader);
        $this->actingAs(new OverleafAdmin(self::ACTOR, 'admin@example.test', 'Admin'));
        Http::preventStrayRequests();
        Process::fake(function ($process) {
            preg_match("/Buffer.from\('([^']+)'/", $process->input, $match);
            $data = json_decode(base64_decode($match[1]), true);

            return Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => 'invite', 'targetId' => $data['targetId']]));
        });
    }

    private function sheet(array $emails): void
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([['Dirección de correo electrónico'], ...array_map(fn ($email) => [$email], $emails)]);
        $path = tempnam(sys_get_temp_dir(), 'schedule-test-');
        try {
            (new Xlsx($book))->save($path);
            $body = file_get_contents($path);
            Http::fake(['https://docs.google.com/*' => fn () => Http::response($body)]);
        } finally {
            $book->disconnectWorksheets();
            unlink($path);
        }
    }

    private function enable(bool $invite = true): GoogleInvitationSource
    {
        return app(ScheduledInvitations::class)->remember(self::ACTOR, self::URL, ['enabled' => true, 'auto_invite' => $invite, 'interval_minutes' => 1440, 'next_check_at' => now('UTC')]);
    }

    public function test_last_link_survives_new_requests_is_encrypted_and_is_private_to_admin(): void
    {
        $this->sheet(['new@example.test']);
        $this->post('/usuarios/importar', ['google_url' => self::URL])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/usuarios/importar')->assertOk()->assertSee('value="'.self::URL.'"', false);
        $raw = DB::connection('sqlite')->table('google_invitation_sources')->first();
        $this->assertNotSame(self::URL, $raw->url);
        $this->assertFalse(GoogleInvitationSource::find(self::ACTOR)->enabled);
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439022', 'other@example.test', 'Other'));
        $this->get('/usuarios/importar')->assertOk()->assertDontSee(self::URL, false);
    }

    public function test_daily_auto_configuration_and_results_links_are_available(): void
    {
        $this->post('/usuarios/importar/programacion', ['google_url' => self::URL, 'enabled' => '1', 'auto_invite' => '1', 'interval_minutes' => 1440])->assertRedirect('/usuarios/importar')->assertSessionHasNoErrors();
        $source = GoogleInvitationSource::find(self::ACTOR);
        $this->assertTrue($source->enabled);
        $this->assertTrue($source->auto_invite);
        $this->assertSame(1440, $source->interval_minutes);
        $this->get('/usuarios/importar')->assertOk()->assertSee('Ver últimos resultados automáticos');
        $this->get('/usuarios/importar/resultados')->assertRedirect();
        Process::assertNothingRan();
    }

    public function test_daily_check_invites_only_new_addresses_without_repeating_on_next_day(): void
    {
        $this->freezeTime();
        $this->sheet(['new@example.test', 'NEW@example.test', 'existing@example.test', 'invalid']);
        $this->existing = [['email' => 'existing@example.test']];
        $this->enable();
        $service = app(ScheduledInvitations::class);
        auth()->logout();
        $this->assertSame(['checked' => 1, 'sent' => 1, 'failed' => 0], $service->run());
        $source = GoogleInvitationSource::find(self::ACTOR);
        $this->assertSame(now('UTC')->addDay()->timestamp, $source->next_check_at->timestamp);
        $this->assertSame(['sent', 'duplicate', 'existing', 'invalid'], array_column($service->results($source), 'state'));
        $this->assertSame(0, $service->run()['checked']);
        $this->travel(24)->hours();
        $this->assertSame(1, $service->run()['checked']);
        Process::assertRanTimes(fn () => true, 1);
        Http::assertSentCount(2);
        $this->assertDatabaseHas('manager_audits', ['action' => 'scheduled_invite_confirmed', 'actor_id' => self::ACTOR, 'subject_id' => 'new@example.test']);
    }

    public function test_check_only_does_not_send_and_pending_work_is_bounded_to_five_per_run(): void
    {
        $this->sheet(array_map(fn ($i) => 'new'.$i.'@example.test', range(1, 7)));
        $source = $this->enable(false);
        $service = app(ScheduledInvitations::class);
        $this->assertSame(0, $service->run()['sent']);
        Process::assertNothingRan();
        $source->update(['auto_invite' => true]);
        $this->assertSame(5, $service->run()['sent']);
        $this->assertSame(2, $service->run()['sent']);
        Process::assertRanTimes(fn () => true, 7);
        Http::assertSentCount(1);
    }

    public function test_partial_failure_disables_automatic_sends_and_is_not_retried(): void
    {
        $this->sheet(['new@example.test', 'other@example.test']);
        $this->enable();
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":false,"code":"invitation_mail_failed","uncertain":true}', exitCode: 1)]);
        $service = app(ScheduledInvitations::class);
        $this->assertSame(1, $service->run()['failed']);
        $source = GoogleInvitationSource::find(self::ACTOR);
        $this->assertFalse($source->enabled);
        $this->assertSame('failed', $service->results($source)[0]['state']);
        $service->run();
        Process::assertRanTimes(fn () => true, 1);
    }

    public function test_lost_result_and_revoked_permissions_cannot_trigger_retries(): void
    {
        $this->sheet(['new@example.test']);
        $this->enable();
        DB::connection('sqlite')->table('google_invitation_attempts')->insert(['actor_id' => self::ACTOR, 'email' => 'new@example.test', 'state' => 'processing']);
        app(ScheduledInvitations::class)->run();
        Process::assertNothingRan();
        $this->admin = false;
        app(ScheduledInvitations::class)->run();
        $this->assertFalse(GoogleInvitationSource::find(self::ACTOR)->enabled);
    }

    public function test_changed_link_disables_schedule_and_read_failure_preserves_old_results(): void
    {
        $source = $this->enable();
        $rows = [['row' => 2, 'email' => 'old@example.test', 'state' => 'pending', 'message' => '']];
        $source->update(['results' => $rows]);
        Http::fake(['https://docs.google.com/*' => Http::response('', 403)]);
        $service = app(ScheduledInvitations::class);
        $this->assertSame(1, $service->run()['failed']);
        $this->assertSame($rows, $source->fresh()->results);
        Process::assertNothingRan();
        $source = $service->remember(self::ACTOR, 'https://docs.google.com/spreadsheets/d/another12345678/edit');
        $this->assertFalse($source->enabled);
        $this->assertSame([], $source->results);
    }

    public function test_source_lock_and_read_only_protect_configuration_and_command_is_registered(): void
    {
        $this->enable();
        $lock = Cache::lock('scheduled-google:'.self::ACTOR, 1200);
        $lock->get();
        $this->post('/usuarios/importar/programacion', ['google_url' => self::URL, 'interval_minutes' => 1440])->assertSessionHasErrors('google_url');
        $this->assertSame(['checked' => 0, 'sent' => 0, 'failed' => 0], app(ScheduledInvitations::class)->run());
        $lock->release();
        config(['overleaf.read_only' => true]);
        $this->post('/usuarios/importar/programacion', ['google_url' => self::URL, 'interval_minutes' => 1440])->assertForbidden();
        $this->artisan('manager:sync-invitations')->assertExitCode(0);
        Process::assertNothingRan();
    }
}
