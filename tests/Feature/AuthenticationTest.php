<?php

namespace Tests\Feature;

use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private array $admin;

    private $reader;

    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4']);
        $this->admin = ['_id' => new ObjectId('507f1f77bcf86cd799439011'), 'email' => 'admin@example.test', 'first_name' => 'Ana', 'isAdmin' => true, 'hashedPassword' => password_hash('Example-secure-42', PASSWORD_BCRYPT)];
        $this->reader = Mockery::mock(Reader::class);
        $this->app->instance(Reader::class, $this->reader);
    }

    private function lookups(bool $deleted = false): void
    {
        $this->reader->shouldReceive('one')->with('users', Mockery::type('array'), Mockery::any())->andReturnUsing(fn () => $this->admin);
        $this->reader->shouldReceive('one')->with('users', Mockery::type('array'))->andReturnUsing(fn () => $this->admin);
        $this->reader->shouldReceive('one')->with('deletedUsers', Mockery::type('array'), Mockery::any())->andReturn($deleted ? ['_id' => new ObjectId] : null);
    }

    public function test_login_accepts_existing_admin_without_copying_password_and_rotates_session(): void
    {
        $this->lookups();
        $this->withSession(['marker' => 'before']);
        $oldId = session()->getId();
        $this->post('/login', ['email' => 'ADMIN@example.test', 'password' => 'Example-secure-42'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertNotSame($oldId, session()->getId());
        $this->assertSame('', Auth::user()->getAuthPassword());
        $this->assertDatabaseHas('manager_audits', ['action' => 'login', 'actor_id' => (string) $this->admin['_id']]);
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertStringNotContainsString($this->admin['hashedPassword'], json_encode(session()->all()));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->lookups();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_non_admin_and_deleted_admin_are_rejected(): void
    {
        $this->admin['isAdmin'] = false;
        $this->lookups();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deleted_admin_is_rejected(): void
    {
        $this->lookups(true);
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_is_revalidated_on_next_request(): void
    {
        $this->lookups();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertRedirect('/');
        $this->admin['isAdmin'] = false;
        Auth::forgetGuards();
        $this->get('/usuarios')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_database_failure_denies_access_without_disclosing_uri(): void
    {
        $this->reader->shouldReceive('one')->andThrow(new \RuntimeException('mongodb://secret:password@internal'));
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertStatus(503)->assertDontSee('mongodb://');
        $this->assertGuest();
    }

    public function test_login_rate_limit_is_enforced(): void
    {
        config(['overleaf.auth_verified' => false]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'limited@example.test', 'password' => 'x'])->assertStatus(302);
        }
        $this->post('/login', ['email' => 'limited@example.test', 'password' => 'x'])->assertStatus(429);
    }

    public function test_protected_routes_and_public_registration(): void
    {
        foreach (['/', '/usuarios', '/proyectos', '/auditoria', '/usuarios/exportar/csv', '/usuarios/exportar/xlsx'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/up')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_csrf_is_enforced_for_login(): void
    {
        // Laravel normally disables CSRF in tests; switch environment for this request.
        $this->app->instance('env', 'local');
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'x'])->assertStatus(419);
    }

    public function test_livewire_update_is_denied_after_admin_revocation(): void
    {
        $this->lookups();
        $this->reader->shouldReceive('find')->andReturn([]);
        $this->reader->shouldReceive('count')->andReturn(0);
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertRedirect('/');
        Auth::forgetGuards();
        $html = $this->get('/usuarios')->assertOk()->getContent();
        preg_match('/wire:snapshot="([^"]+)"/', $html, $match);
        $this->assertNotEmpty($match);
        $snapshot = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
        $this->admin['isAdmin'] = false;
        Auth::forgetGuards();
        $this->postJson('/livewire/update', ['_token' => csrf_token(), 'components' => [['snapshot' => $snapshot, 'updates' => ['search' => 'Ana'], 'calls' => []]]])->assertRedirect('/login');
    }
}
