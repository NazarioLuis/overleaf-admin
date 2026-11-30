<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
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
        config(['overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4', 'overleaf.base_url' => 'https://overleaf.example.test']);
        Http::preventStrayRequests();
        $this->project = ['_id' => new ObjectId(self::ID), 'name' => 'Proyecto ajeno', 'owner_ref' => new ObjectId('507f1f77bcf86cd799439033')];
        $this->admin = ['_id' => new ObjectId(self::ADMIN), 'email' => 'admin@example.test', 'first_name' => 'Ana', 'isAdmin' => true, 'hashedPassword' => password_hash('Example-secure-42', PASSWORD_BCRYPT)];
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('projects', Mockery::type('array'), Mockery::type('array'))->andReturnUsing(fn () => $this->project);
        $reader->shouldReceive('one')->with('users', Mockery::type('array'), Mockery::type('array'))->andReturnUsing(fn ($collection, $filter) => isset($filter['email']) || (string) ($filter['_id'] ?? '') === self::ADMIN ? $this->admin : ['email' => 'owner@example.test']);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::type('array'), Mockery::type('array'))->andReturn(null);
        $this->app->instance(Reader::class, $reader);
        $this->actingAs(new OverleafAdmin(self::ADMIN, 'admin@example.test', 'Ana'));
    }

    private function confirmation(): string
    {
        $html = $this->get('/proyectos/'.self::ID.'/eliminar')->assertOk()->assertSee('owner@example.test')->getContent();
        preg_match('/name="confirmation" value="([^"]+)"/', $html, $match);

        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    }

    private function input(): array
    {
        return ['confirmation' => $this->confirmation(), 'project_id' => self::ID, 'password' => 'Example-secure-42'];
    }

    private function fakeOverleaf(string $body = 'OK', int $status = 200, string $redirect = '/project'): void
    {
        Http::fake([
            'https://overleaf.example.test/login' => Http::sequence()->push('<input name="_csrf" value="login-token">')->push(['redir' => $redirect]),
            'https://overleaf.example.test/project' => Http::response('<meta name="ol-csrfToken" content="&quot;project-token&quot;">'),
            'https://overleaf.example.test/Project/'.self::ID => Http::response($body, $status),
            'https://overleaf.example.test/logout' => Http::response('OK'),
        ]);
    }

    public function test_admin_can_request_deletion_of_another_users_project_through_overleaf(): void
    {
        $this->fakeOverleaf();
        $this->delete('/proyectos/'.self::ID, $this->input())->assertRedirect('/proyectos')->assertSessionHas('status');
        Http::assertSent(fn ($request) => $request->method() === 'DELETE' && $request->url() === 'https://overleaf.example.test/Project/'.self::ID && $request['_csrf'] === 'project-token' && $request->hasHeader('X-CSRF-Token', 'project-token'));
        Http::assertSentCount(5);
        $this->assertDatabaseHas('manager_audits', ['action' => 'project_delete_requested', 'subject_id' => self::ID, 'actor_id' => self::ADMIN]);
        $this->assertDatabaseHas('manager_audits', ['action' => 'project_deleted', 'subject_id' => self::ID]);
        $this->assertStringNotContainsString('Example-secure-42', json_encode(session()->all()));
    }

    public function test_read_only_blocks_both_confirmation_and_deletion(): void
    {
        $input = $this->input();
        config(['overleaf.read_only' => true]);
        $this->get('/proyectos/'.self::ID.'/eliminar')->assertForbidden();
        $this->delete('/proyectos/'.self::ID, $input)->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_guests_cannot_request_deletion(): void
    {
        Auth::logout();
        $this->get('/proyectos/'.self::ID.'/eliminar')->assertRedirect('/login');
        $this->delete('/proyectos/'.self::ID)->assertRedirect('/login');
        Http::assertNothingSent();
    }

    public function test_wrong_password_prevents_any_remote_request(): void
    {
        $input = $this->input();
        $input['password'] = 'incorrect';
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('password');
        Http::assertNothingSent();
        $this->assertDatabaseMissing('manager_audits', ['action' => 'project_deleted']);
    }

    public function test_admin_permissions_are_revalidated_before_deleting(): void
    {
        $input = $this->input();
        $this->admin['isAdmin'] = false;
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('password');
        Http::assertNothingSent();
    }

    public function test_typed_project_id_must_match(): void
    {
        $input = $this->input();
        $input['project_id'] = self::ADMIN;
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        Http::assertNothingSent();
    }

    public function test_confirmation_is_bound_to_project_owner_and_expiration(): void
    {
        $input = $this->input();
        $this->project['owner_ref'] = new ObjectId;
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        $input = $this->input();
        $this->travel(11)->minutes();
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        Http::assertNothingSent();
    }

    public function test_invalid_confirmation_is_rejected(): void
    {
        $input = $this->input();
        $input['confirmation'] = 'tampered';
        $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
        Http::assertNothingSent();
    }

    public function test_overleaf_denial_is_not_reported_as_success(): void
    {
        $this->fakeOverleaf('Forbidden', 403);
        $this->delete('/proyectos/'.self::ID, $this->input())->assertSessionHasErrors('project_id');
        $this->assertDatabaseMissing('manager_audits', ['action' => 'project_deleted']);
        $this->assertDatabaseHas('manager_audits', ['action' => 'project_delete_unconfirmed']);
    }

    public function test_additional_login_controls_prevent_delete(): void
    {
        $this->fakeOverleaf(redirect: '/login/2fa');
        $this->delete('/proyectos/'.self::ID, $this->input())->assertSessionHasErrors('project_id');
        Http::assertNotSent(fn ($request) => $request->method() === 'DELETE');
    }

    public function test_html_success_page_cannot_masquerade_as_deletion(): void
    {
        $this->fakeOverleaf('<html>Login</html>');
        $this->delete('/proyectos/'.self::ID, $this->input())->assertSessionHasErrors('project_id');
        $this->assertDatabaseMissing('manager_audits', ['action' => 'project_deleted']);
    }

    public function test_csrf_is_required_for_destructive_action(): void
    {
        $input = $this->input();
        $this->app->instance('env', 'local');
        $this->delete('/proyectos/'.self::ID, $input)->assertStatus(419);
        Http::assertNothingSent();
    }

    public function test_credentials_are_not_sent_over_http(): void
    {
        config(['overleaf.base_url' => 'http://sharelatex']);
        $this->delete('/proyectos/'.self::ID, $this->input())->assertSessionHasErrors('project_id');
        Http::assertNothingSent();
    }

    public function test_concurrent_deletion_is_blocked(): void
    {
        $input = $this->input();
        $lock = Cache::lock('project-delete:'.self::ID, 150);
        $this->assertTrue($lock->get());
        try {
            $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('project_id');
            Http::assertNothingSent();
        } finally {
            $lock->release();
        }
    }

    public function test_deletion_attempts_are_rate_limited(): void
    {
        $input = $this->input();
        $input['password'] = 'incorrect';
        for ($i = 0; $i < 5; $i++) {
            $this->delete('/proyectos/'.self::ID, $input)->assertSessionHasErrors('password');
        }
        $this->delete('/proyectos/'.self::ID, $input)->assertStatus(429);
        Http::assertNothingSent();
    }
}
