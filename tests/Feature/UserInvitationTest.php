<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Auth\OverleafUserProvider;
use App\Overleaf\AdminPolicy;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class UserInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4', 'overleaf.user_admin.enabled' => true,
            'overleaf.user_admin.host' => 'overleaf.example.test', 'overleaf.user_admin.user' => 'manager', 'overleaf.user_admin.key' => __FILE__, 'overleaf.user_admin.known_hosts' => __FILE__]);
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::any(), Mockery::any())->andReturn(['_id' => new ObjectId('507f1f77bcf86cd799439011'), 'email' => 'admin@example.test', 'isAdmin' => true]);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::any(), Mockery::any())->andReturn(null);
        $reader->shouldReceive('find')->andReturn([]);
        $reader->shouldReceive('count')->andReturn(0);
        $this->app->instance(Reader::class, $reader);
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Admin'));
        Process::fake();
    }

    public function test_invitation_form_requires_only_email_and_is_linked_from_users(): void
    {
        $this->get('/usuarios')->assertOk()->assertSee('href="'.route('users.invite').'"', false);
        $this->get('/usuarios/invitar')->assertOk()->assertSee('name="email"', false)->assertDontSee('type="password"', false)->assertSee('Enviar invitación');
    }

    public function test_invitation_sends_normalized_email_via_ssh_and_records_result(): void
    {
        Process::fake(function ($process) {
            preg_match("/Buffer.from\('([^']+)'/", $process->input, $match);
            $data = json_decode(base64_decode($match[1]), true);
            $this->assertSame('nuevo@example.test', $data['email']);
            $this->assertSame('invite', $data['action']);
            $this->assertStringContainsString('UserRegistrationHandler', $process->input);

            return Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => 'invite', 'targetId' => $data['targetId']]));
        });
        $this->post('/usuarios/invitar', ['email' => 'NUEVO@example.test'])->assertRedirect('/usuarios')->assertSessionHas('status');
        $this->assertDatabaseHas('manager_audits', ['action' => 'user_invite_confirmed', 'subject_id' => 'nuevo@example.test']);
        Process::assertRan(fn ($p) => is_array($p->command) && $p->command[0] === 'ssh' && in_array('StrictHostKeyChecking=yes', $p->command, true));
    }

    public function test_invalid_email_and_read_only_do_not_run_ssh(): void
    {
        $this->postJson('/usuarios/invitar', ['email' => ['$ne' => 'x']])->assertUnprocessable();
        $this->postJson('/usuarios/invitar', ['email' => 'invalid'])->assertUnprocessable();
        config(['overleaf.read_only' => true]);
        $this->get('/usuarios/invitar')->assertForbidden();
        $this->post('/usuarios/invitar', ['email' => 'new@example.test'])->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_partial_send_is_reported_as_error_and_audited(): void
    {
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":false,"code":"invitation_mail_failed","uncertain":true}', exitCode: 1)]);
        $this->from('/usuarios/invitar')->post('/usuarios/invitar', ['email' => 'new@example.test'])->assertRedirect('/usuarios/invitar')->assertSessionHasErrors('email')->assertSessionMissing('status');
        $this->assertDatabaseHas('manager_audits', ['action' => 'user_invite_unconfirmed']);
        $this->assertDatabaseMissing('manager_audits', ['action' => 'user_invite_confirmed']);
    }

    public function test_disabled_integration_and_guests_cannot_invite(): void
    {
        config(['overleaf.user_admin.enabled' => false]);
        $this->post('/usuarios/invitar', ['email' => 'new@example.test'])->assertForbidden();
        auth()->logout();
        $this->get('/usuarios/invitar')->assertRedirect(route('login'));
        $this->post('/usuarios/invitar', ['email' => 'new@example.test'])->assertRedirect(route('login'));
        Process::assertNothingRan();
    }

    public function test_revoked_admin_cannot_send_even_with_existing_manager_session(): void
    {
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::any(), Mockery::any())->andReturn(['_id' => new ObjectId('507f1f77bcf86cd799439011'), 'email' => 'admin@example.test', 'isAdmin' => false]);
        $this->app->instance(Reader::class, $reader);
        // Replace the already-resolved provider while retaining the session user.
        auth()->setProvider(new OverleafUserProvider($reader, new AdminPolicy));
        $this->post('/usuarios/invitar', ['email' => 'new@example.test'])->assertForbidden();
        Process::assertNothingRan();
    }
}
