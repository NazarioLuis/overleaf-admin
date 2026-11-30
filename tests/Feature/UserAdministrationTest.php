<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class UserAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private const ACTOR = '507f1f77bcf86cd799439011';

    private const TARGET = '507f1f77bcf86cd799439022';

    private array $target;

    private array $actor;

    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4',
            'overleaf.user_admin.enabled' => true, 'overleaf.user_admin.host' => 'overleaf.example.test',
            'overleaf.user_admin.user' => 'manager', 'overleaf.user_admin.key' => __FILE__, 'overleaf.user_admin.known_hosts' => __FILE__]);
        $this->target = ['_id' => new ObjectId(self::TARGET), 'email' => 'target@example.test', 'first_name' => 'Usuario', 'suspended' => false];
        $this->actor = ['_id' => new ObjectId(self::ACTOR), 'email' => 'admin@example.test', 'isAdmin' => true, 'hashedPassword' => password_hash('Example-secure-42', PASSWORD_BCRYPT)];
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::type('array'), Mockery::type('array'))->andReturnUsing(fn ($collection, $filter) => isset($filter['email']) || (string) ($filter['_id'] ?? '') === self::ACTOR ? $this->actor : $this->target);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::type('array'), Mockery::type('array'))->andReturn(null);
        $this->app->instance(Reader::class, $reader);
        $this->actingAs(new OverleafAdmin(self::ACTOR, 'admin@example.test', 'Admin'));
        Process::fake();
    }

    private function url(string $action): string
    {
        return '/usuarios/'.self::TARGET.'/administrar/'.$action;
    }

    private function input(string $action): array
    {
        $html = $this->get($this->url($action))->assertOk()->getContent();
        preg_match('/name="confirmation" value="([^"]+)"/', $html, $match);

        $this->assertStringNotContainsString('type="password"', $html);

        return ['confirmation' => html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'), 'email' => $this->target['email']];
    }

    public function test_admin_can_suspend_and_resume_another_account_via_native_runner(): void
    {
        DB::table('sessions')->insert([
            ['id' => 'target-session', 'user_id' => self::TARGET, 'payload' => 'fixture', 'last_activity' => now()->timestamp],
            ['id' => 'actor-session', 'user_id' => self::ACTOR, 'payload' => 'fixture', 'last_activity' => now()->timestamp],
        ]);
        foreach (['suspend', 'resume'] as $action) {
            $this->target['suspended'] = $action === 'resume';
            Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => $action, 'targetId' => self::TARGET]))]);
            $this->post($this->url($action), $this->input($action))->assertRedirect('/usuarios/'.self::TARGET)->assertSessionHas('status');
            $this->assertDatabaseHas('manager_audits', ['action' => 'user_'.$action.'_confirmed', 'subject_id' => self::TARGET, 'actor_id' => self::ACTOR]);
        }
        Process::assertRan(fn ($process) => is_array($process->command) && $process->command[0] === 'ssh'
            && in_array('StrictHostKeyChecking=yes', $process->command, true)
            && str_contains($process->command[array_key_last($process->command)], 'docker exec -i --workdir /overleaf/services/web sharelatex node --input-type=module'));
        $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'actor-session']);
    }

    public function test_delete_requires_confirmation_and_returns_to_directory(): void
    {
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => 'delete', 'targetId' => self::TARGET]))]);
        $this->post($this->url('delete'), $this->input('delete'))->assertRedirect('/usuarios')->assertSessionHas('status');
        $this->assertDatabaseHas('manager_audits', ['action' => 'user_delete_confirmed']);
        $this->assertStringNotContainsString('Example-secure-42', json_encode(session()->all()));
    }

    public function test_self_modification_and_read_only_are_blocked(): void
    {
        $this->get('/usuarios/'.self::ACTOR.'/administrar/delete')->assertForbidden();
        config(['overleaf.read_only' => true]);
        $this->get($this->url('suspend'))->assertForbidden();
        $this->post($this->url('delete'))->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_guest_and_disabled_integration_are_blocked(): void
    {
        config(['overleaf.user_admin.enabled' => false]);
        $this->get($this->url('delete'))->assertForbidden();
        Auth::logout();
        $this->post($this->url('delete'))->assertRedirect('/login');
        Process::assertNothingRan();
    }

    public function test_revoked_permissions_do_not_execute_ssh(): void
    {
        $input = $this->input('delete');
        $this->actor['isAdmin'] = false;
        $this->post($this->url('delete'), $input)->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_confirmation_cannot_change_action_or_target_email(): void
    {
        $input = $this->input('delete');
        $this->post($this->url('suspend'), $input)->assertSessionHasErrors('confirmation');
        $this->target['email'] = 'changed@example.test';
        $this->post($this->url('delete'), $input)->assertSessionHasErrors('confirmation');
        Process::assertNothingRan();
    }

    public function test_confirmation_expires_and_password_is_not_flashed(): void
    {
        $input = $this->input('delete');
        $this->travel(11)->minutes();
        $this->post($this->url('delete'), $input)->assertSessionHasErrors(['confirmation' => 'La confirmación caducó. Vuelve a abrirla desde la ficha del usuario.']);
        $this->assertStringNotContainsString('Example-secure-42', json_encode(session()->all()));
        Process::assertNothingRan();
    }

    public function test_partial_or_unconfirmed_native_operation_is_not_a_success(): void
    {
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":false}', exitCode: 1)]);
        $this->post($this->url('delete'), $this->input('delete'))->assertSessionHasErrors('email');
        $this->assertDatabaseHas('manager_audits', ['action' => 'user_delete_unconfirmed']);
        $this->assertDatabaseMissing('manager_audits', ['action' => 'user_delete_confirmed']);
    }

    public function test_invalid_ssh_configuration_is_rejected_before_execution(): void
    {
        config(['overleaf.user_admin.container' => 'sharelatex; whoami']);
        $this->post($this->url('delete'), $this->input('delete'))->assertSessionHasErrors('email');
        Process::assertNothingRan();
    }

    public function test_missing_ssh_key_is_explained_in_the_form(): void
    {
        config(['overleaf.user_admin.key' => base_path('missing-key')]);
        $this->post($this->url('suspend'), $this->input('suspend'))->assertSessionHasErrors([
            'email' => 'La clave privada SSH no existe o no es legible por www-data. Revisa OVERLEAF_SSH_KEY.',
        ]);
        Process::assertNothingRan();
    }

    public function test_csrf_is_required(): void
    {
        $input = $this->input('delete');
        $this->app->instance('env', 'local');
        $this->post($this->url('delete'), $input)->assertStatus(419);
        Process::assertNothingRan();
    }

    public function test_each_confirmation_renders_only_its_own_warning(): void
    {
        $warnings = [
            'delete' => 'La eliminación también afecta a todos los proyectos propios',
            'suspend' => 'Se bloquearán nuevos inicios de sesión',
            'resume' => 'Se permitirá de nuevo el acceso a la cuenta',
        ];
        foreach ($warnings as $action => $warning) {
            $response = $this->get($this->url($action))->assertOk()->assertSee($warning)->assertDontSee('@else')->assertDontSee('@endif');
            foreach ($warnings as $otherAction => $otherWarning) {
                if ($otherAction !== $action) {
                    $response->assertDontSee($otherWarning);
                }
            }
        }
    }

    public function test_target_email_confirmation_accepts_case_and_surrounding_spaces(): void
    {
        $input = $this->input('suspend');
        $input['email'] = '  TARGET@EXAMPLE.TEST  ';
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => 'suspend', 'targetId' => self::TARGET]))]);
        $this->post($this->url('suspend'), $input)->assertRedirect('/usuarios/'.self::TARGET)->assertSessionHasNoErrors();
    }

    public function test_admin_email_in_target_field_gets_specific_error_without_running_ssh(): void
    {
        $input = $this->input('suspend');
        $input['email'] = $this->actor['email'];
        $this->post($this->url('suspend'), $input)->assertSessionHasErrors(['email' => 'Escribe el correo del usuario seleccionado, no el correo del administrador.']);
        Process::assertNothingRan();
    }

    public function test_invalid_token_and_changed_user_state_get_specific_errors(): void
    {
        $input = $this->input('suspend');
        $original = $input['confirmation'];
        $input['confirmation'] = 'invalid';
        $this->post($this->url('suspend'), $input)->assertSessionHasErrors(['confirmation' => 'El formulario no es válido. Vuelve a abrir la confirmación desde la ficha del usuario.']);
        $input['confirmation'] = $original;
        $this->target['suspended'] = true;
        $this->post($this->url('suspend'), $input)->assertSessionHasErrors(['confirmation' => 'Los datos o el estado del usuario cambiaron. Actualiza su ficha y vuelve a confirmar.']);
        Process::assertNothingRan();
    }
}
