<?php

namespace Tests\Feature;

use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Js;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class ManagerPrefixTest extends TestCase
{
    use RefreshDatabase;

    private array $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://latex.facitec.edu.py/manager', 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4', 'session.path' => '/manager']);
        TrustProxies::at(['192.0.2.10']);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
        $this->withHeaders(['Host' => 'manager.internal', 'X-Forwarded-Host' => 'latex.facitec.edu.py', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443', 'X-Forwarded-Prefix' => '/manager']);
        $this->admin = ['_id' => new ObjectId('507f1f77bcf86cd799439011'), 'email' => 'admin@example.test', 'first_name' => 'Ana', 'isAdmin' => true, 'hashedPassword' => password_hash('Example-secure-42', PASSWORD_BCRYPT)];
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::type('array'), Mockery::any())->andReturnUsing(fn () => $this->admin);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::type('array'), Mockery::any())->andReturn(null);
        $reader->shouldReceive('find')->andReturn([]);
        $reader->shouldReceive('count')->andReturn(0);
        $this->app->instance(Reader::class, $reader);
    }

    protected function tearDown(): void
    {
        Request::setTrustedProxies([], 0);
        TrustProxies::flushState();
        parent::tearDown();
    }

    public function test_login_form_assets_and_cookie_use_manager_prefix(): void
    {
        // Nginx has stripped /manager before forwarding the upstream URI.
        $response = $this->get('http://manager.internal/login')->assertOk()
            ->assertSee('action="https://latex.facitec.edu.py/manager/login"', false)
            ->assertSee('https://latex.facitec.edu.py/manager/build/', false);
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertSame('/manager', $cookie->getPath());
    }

    public function test_authentication_and_logout_redirects_keep_prefix(): void
    {
        $this->get('http://manager.internal/usuarios')->assertRedirect('https://latex.facitec.edu.py/manager/login');
        $this->post('http://manager.internal/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertRedirect('https://latex.facitec.edu.py/manager');
        Auth::forgetGuards();
        $this->post('http://manager.internal/logout')->assertRedirect('https://latex.facitec.edu.py/manager/login');
    }

    public function test_livewire_links_configuration_and_update_work_under_prefix(): void
    {
        $this->post('http://manager.internal/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertRedirect();
        Auth::forgetGuards();
        $response = $this->get('http://manager.internal/usuarios')->assertOk()
            ->assertSee('href="https://latex.facitec.edu.py/manager/proyectos"', false)
            ->assertSee('action="https://latex.facitec.edu.py/manager/logout"', false)
            ->assertSee('window.livewireScriptConfig.uri = '.Js::from('https://latex.facitec.edu.py/manager/livewire/update').';', false)
            ->assertDontSee('src="/livewire/', false);
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $match);
        $this->assertNotEmpty($match);
        $snapshot = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
        Auth::forgetGuards();
        $this->postJson('http://manager.internal/livewire/update', ['components' => [['snapshot' => $snapshot, 'updates' => ['search' => 'Ana'], 'calls' => []]]])->assertOk()->assertJsonStructure(['components']);
        $this->admin['isAdmin'] = false;
        Auth::forgetGuards();
        $this->postJson('http://manager.internal/livewire/update', ['components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]]])->assertRedirect('https://latex.facitec.edu.py/manager/login');
    }

    public function test_untrusted_proxy_cannot_set_prefix_or_host(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99']);
        $this->get('http://manager.internal/login')->assertOk()->assertSee('action="http://manager.internal/login"', false)
            ->assertDontSee('https://latex.facitec.edu.py/manager/login', false);
    }

    public function test_project_autocomplete_uses_manager_prefix(): void
    {
        $this->post('http://manager.internal/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertRedirect();
        Auth::forgetGuards();
        $this->get('http://manager.internal/proyectos')->assertOk()->assertSee('data-user-autocomplete="https://latex.facitec.edu.py/manager/usuarios/sugerencias"', false);
        Auth::forgetGuards();
        $this->getJson('http://manager.internal/usuarios/sugerencias?q=Ana')->assertOk()->assertExactJson(['users' => []]);
    }

    public function test_registration_invitation_form_uses_manager_prefix(): void
    {
        config(['overleaf.read_only' => false, 'overleaf.user_admin.enabled' => true]);
        $this->post('http://manager.internal/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertRedirect();
        Auth::forgetGuards();
        $this->get('http://manager.internal/usuarios/invitar')->assertOk()->assertSee('action="https://latex.facitec.edu.py/manager/usuarios/invitar"', false)->assertDontSee('type="password"', false);
        Auth::forgetGuards();
        $this->get('http://manager.internal/usuarios/importar')->assertOk()->assertSee('action="https://latex.facitec.edu.py/manager/usuarios/importar"', false);
        Auth::forgetGuards();
        $this->get('http://manager.internal/usuarios/importar')->assertOk()->assertSee('action="https://latex.facitec.edu.py/manager/usuarios/importar/programacion"', false);
    }

    public function test_activation_list_and_resend_form_use_manager_prefix(): void
    {
        config(['overleaf.read_only' => false, 'overleaf.user_admin.enabled' => true]);
        $this->post('http://manager.internal/login', ['email' => 'admin@example.test', 'password' => 'Example-secure-42'])->assertRedirect();
        Auth::forgetGuards();
        $reader = app(Reader::class);
        $reader->shouldReceive('aggregate')->with('users', Mockery::any())->andReturn([]);
        $this->get('http://manager.internal/usuarios/activaciones')->assertOk()->assertSee('action="https://latex.facitec.edu.py/manager/usuarios/activaciones"', false);
        Auth::forgetGuards();
        $this->get('http://manager.internal/usuarios/'.$this->admin['_id'].'/reenviar-activacion')->assertOk()->assertSee('action="https://latex.facitec.edu.py/manager/usuarios/'.$this->admin['_id'].'/reenviar-activacion"', false);
    }
}
