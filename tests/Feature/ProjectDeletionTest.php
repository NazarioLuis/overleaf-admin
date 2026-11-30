<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class ProjectDeletionTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '507f1f77bcf86cd799439022';

    private const ADMIN = '507f1f77bcf86cd799439011';

    private array $project;

    private array $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4',
            'overleaf.user_admin.host' => 'overleaf.example.test', 'overleaf.user_admin.user' => 'manager',
            'overleaf.user_admin.key' => __FILE__, 'overleaf.user_admin.known_hosts' => __FILE__]);
        Process::fake();
        $this->project = ['_id' => new ObjectId(self::ID), 'name' => 'Proyecto ajeno', 'owner_ref' => new ObjectId('507f1f77bcf86cd799439033')];
        $this->admin = ['_id' => new ObjectId(self::ADMIN), 'email' => 'admin@example.test', 'isAdmin' => true];
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('projects', Mockery::type('array'), Mockery::type('array'))->andReturnUsing(fn () => $this->project);
        $reader->shouldReceive('one')->with('users', Mockery::type('array'), Mockery::type('array'))->andReturnUsing(fn ($collection, $filter) => (string) ($filter['_id'] ?? '') === self::ADMIN ? $this->admin : ['email' => 'owner@example.test']);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::type('array'), Mockery::type('array'))->andReturn(null);
        $this->app->instance(Reader::class, $reader);
        $this->actingAs(new OverleafAdmin(self::ADMIN, 'admin@example.test', 'Ana'));
    }

    private function input(): array
    {
        $html = $this->get('/proyectos/'.self::ID.'/eliminar')->assertOk()->assertSee('owner@example.test')->assertDontSee('type="password"', false)->getContent();
        preg_match('/name="confirmation" value="([^"]+)"/', $html, $match);

        return ['confirmation' => html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'), 'project_id' => self::ID];
    }

    private function nativeSuccess(?string $targetId = null): void
    {
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => 'project-delete', 'targetId' => $targetId ?? self::ID]))]);
    }

    public function test_admin_deletes_another_users_project_without_password_using_native_runner(): void
    {
        $this->nativeSuccess();
        $this->delete('/proyectos/'.self::ID, $this->input())->assertRedirect('/proyectos')->assertSessionHasNoErrors()->assertSessionHas('status');
        Process::assertRan(function ($process) {
            if ($process->command[0] !== 'ssh' || ! preg_match("/Buffer.from\\('([^']+)'/", $process->input, $match)) {
                return false;
            }
            $payload = json_decode(base64_decode($match[1]), true);

            return $payload['action'] === 'project-delete' && $payload['actorId'] === self::ADMIN && $payload['targetId'] === self::ID
                && $payload['name'] === 'Proyecto ajeno' && ! isset($payload['password']);
        });
        $this->assertDatabaseHas('manager_audits', ['action' => 'project_deleted', 'subject_id' => self::ID, 'actor_id' => self::ADMIN]);
    }

    public function test_read_only_blocks_both_confirmation_and_deletion(): void
    {
        $input = $this->input();
        config(['overleaf.read_only' => true]);
        $this->get('/proyectos/'.self::ID.'/eliminar')->assertForbidden();
        $this->delete('/proyectos/'.self::ID, $input)->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_guests_cannot_request_deletion(): void
    {
        Auth::logout();
        $this->get('/proyectos/'.self::ID.'/eliminar')->assertRedirect('/login');
        $this->delete('/proyectos/'.self::ID)->assertRedirect('/login');
        Process::assertNothingRan();
    }

    public function test_admin_permissions_are_revalidated_before_deleting(): void
    {
        $input = $this->input();
        $this->admin['isAdmin'] = false;
        $this->delete('/proyectos/'.self::ID, $input)->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_typed_project_id_must_match(): void
    {
        $input = $this->input();
        $input['project_id'] = self::ADMIN;
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        Process::assertNothingRan();
    }

    public function test_confirmation_is_bound_to_project_owner_and_expiration(): void
    {
        $input = $this->input();
        $this->project['owner_ref'] = new ObjectId;
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        $input = $this->input();
        $this->travel(11)->minutes();
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        Process::assertNothingRan();
    }

    public function test_invalid_confirmation_is_rejected(): void
    {
        $input = $this->input();
        $input['confirmation'] = 'tampered';
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        Process::assertNothingRan();
    }

    public function test_native_denial_is_not_reported_as_success(): void
    {
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":false}', exitCode: 1)]);
        $this->delete('/proyectos/'.self::ID, $this->input())->assertSessionHasErrors('project_id');
        $this->assertDatabaseMissing('manager_audits', ['action' => 'project_deleted']);
        $this->assertDatabaseHas('manager_audits', ['action' => 'project_delete_unconfirmed']);
    }

    public function test_result_must_identify_the_requested_project(): void
    {
        $this->nativeSuccess(self::ADMIN);
        $this->delete('/proyectos/'.self::ID, $this->input())->assertSessionHasErrors('project_id');
        $this->assertDatabaseMissing('manager_audits', ['action' => 'project_deleted']);
    }

    public function test_missing_ssh_key_is_reported_without_executing_a_command(): void
    {
        config(['overleaf.user_admin.key' => base_path('missing-ssh-key')]);
        $this->delete('/proyectos/'.self::ID, $this->input())->assertSessionHasErrors('project_id');
        Process::assertNothingRan();
    }

    public function test_csrf_is_required_for_destructive_action(): void
    {
        $input = $this->input();
        $this->app->instance('env', 'local');
        $this->delete('/proyectos/'.self::ID, $input)->assertStatus(419);
        Process::assertNothingRan();
    }

    public function test_concurrent_deletion_is_blocked(): void
    {
        $input = $this->input();
        $lock = Cache::lock('project-delete:'.self::ID, 150);
        $this->assertTrue($lock->get());
        try {
            $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
            Process::assertNothingRan();
        } finally {
            $lock->release();
        }
    }

    public function test_deletion_attempts_are_rate_limited(): void
    {
        $input = $this->input();
        $input['project_id'] = self::ADMIN;
        for ($i = 0; $i < 5; $i++) {
            $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        }
        $this->delete('/proyectos/'.self::ID, $input)->assertStatus(429);
        Process::assertNothingRan();
    }
}
