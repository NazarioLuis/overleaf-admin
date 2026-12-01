<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\ActivationCatalog;
use App\Overleaf\Catalog;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Mockery;
use MongoDB\BSON\Document;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Tests\TestCase;

final class ActivationTest extends TestCase
{
    use RefreshDatabase;

    private const ACTOR = '507f1f77bcf86cd799439011';

    private const TARGET = '507f1f77bcf86cd799439022';

    private bool $admin = true;

    private bool $suspended = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4', 'overleaf.user_admin.enabled' => true,
            'overleaf.user_admin.host' => 'overleaf.example.test', 'overleaf.user_admin.user' => 'manager', 'overleaf.user_admin.key' => __FILE__, 'overleaf.user_admin.known_hosts' => __FILE__]);
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::any(), Mockery::any())->andReturnUsing(fn ($c, $filter) => (string) $filter['_id'] === self::ACTOR ? ['_id' => new ObjectId(self::ACTOR), 'email' => 'admin@example.test', 'isAdmin' => $this->admin] : ['_id' => new ObjectId(self::TARGET), 'email' => 'target@example.test', 'first_name' => 'Destino', 'suspended' => $this->suspended]);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::any(), Mockery::any())->andReturn(null);
        $this->app->instance(Reader::class, $reader);
        $this->actingAs(new OverleafAdmin(self::ACTOR, 'admin@example.test', 'Admin'));
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => 'resend', 'targetId' => self::TARGET]))]);
    }

    private function url(): string
    {
        return '/usuarios/'.self::TARGET.'/reenviar-activacion';
    }

    public function test_activation_filters_and_pagination_apply_after_safe_latest_token_lookup(): void
    {
        $reader = app(Reader::class);
        $reader->shouldReceive('aggregate')->once()->with('users', Mockery::on(function ($pipeline) {
            $lookup = $pipeline[2]['$lookup'];
            $this->assertSame('tokens', $lookup['from']);
            $this->assertSame(['_id' => 0, 'createdAt' => 1, 'expiresAt' => 1, 'usedAt' => 1, 'peekCount' => 1], $lookup['pipeline'][3]['$project']);
            $this->assertSame(1, $lookup['pipeline'][2]['$limit']);
            $this->assertSame(['$in' => ['pending', 'expired', 'blocked']], $pipeline[5]['$match']['_activation_state']);
            $this->assertSame(25, $pipeline[6]['$facet']['items'][1]['$skip']);
            $this->assertSame('ana\\.test', $pipeline[0]['$match']->{'$or'}[0]['email']->getPattern());

            return true;
        }))->andReturn([['items' => [['_id' => new ObjectId(self::TARGET), 'email' => 'target@example.test', 'first_name' => 'Destino', 'loginCount' => 0, '_activation_state' => 'expired', '_activation' => ['expiresAt' => new UTCDateTime(now()->subDay())]]], 'total' => [['count' => 60]]]]);
        $this->get('/usuarios/activaciones?activation=unused&search=ana.test&page=2')->assertOk()->assertSee('Sin uso registrado')->assertSee('caducado')->assertSee('sin inicios de sesión registrados')->assertSee('Reenviar enlace')->assertSee('activation=unused', false);
    }

    public function test_used_label_is_honest_and_missing_data_is_not_called_expired(): void
    {
        app(Reader::class)->shouldReceive('aggregate')->andReturn([['items' => [
            ['_id' => new ObjectId, 'email' => 'used@example.test', '_activation_state' => 'consumed', 'loginCount' => 1],
            ['_id' => new ObjectId, 'email' => 'unknown@example.test', '_activation_state' => 'unknown'],
        ], 'total' => [['count' => 2]]]]);
        $this->get('/usuarios/activaciones')->assertOk()->assertDontSee('used@example.test')->assertSee('Sin información del enlace')->assertViewHas('users', fn ($users) => count($users) === 1);
    }

    public function test_empty_activation_search_encodes_match_as_bson_document(): void
    {
        app(Reader::class)->shouldReceive('aggregate')->once()->with('users', Mockery::on(function ($pipeline) {
            $bson = Document::fromPHP(['pipeline' => $pipeline]);
            $document = json_decode($bson->toCanonicalExtendedJSON());
            $broken = json_decode(Document::fromPHP(['stage' => ['$match' => []]])->toCanonicalExtendedJSON());
            $this->assertIsArray($broken->stage->{'$match'});
            $this->assertInstanceOf(\stdClass::class, $document->pipeline[0]->{'$match'});
            $this->assertSame(true, $document->pipeline[0]->{'$match'}->suspended->{'$ne'});
            $this->assertObjectHasProperty('$expr', $document->pipeline[0]->{'$match'});

            return true;
        }))->andReturn([]);
        $this->get('/usuarios/activaciones')->assertOk()->assertSee('Sin usuarios coincidentes');
    }

    public function test_activation_evidence_is_independent_of_any_new_link(): void
    {
        foreach (['pending', 'expired', 'blocked', 'consumed', 'unknown'] as $state) {
            $this->assertTrue(ActivationCatalog::activated(['loginCount' => 1, '_activation_state' => $state]));
            $this->assertTrue(ActivationCatalog::activated(['lastLoggedIn' => new UTCDateTime, '_activation_state' => $state]));
        }
        $this->assertFalse(ActivationCatalog::activated(['loginCount' => 0, '_activation_state' => 'consumed']));
        $this->assertFalse(ActivationCatalog::activated([]));
        $this->assertFalse(ActivationCatalog::activated(['loginCount' => 'unknown', 'lastLoggedIn' => null]));
    }

    public function test_previously_activated_account_with_new_unused_token_still_displays_activated(): void
    {
        app(Reader::class)->shouldReceive('aggregate')->andReturn([['items' => [
            ['_id' => new ObjectId, 'email' => 'activated@example.test', 'loginCount' => 3, '_activation_state' => 'pending', '_activation' => ['createdAt' => new UTCDateTime, 'expiresAt' => new UTCDateTime(now()->addDays(7))]],
        ], 'total' => [['count' => 1]]]]);
        $this->get('/usuarios/activaciones')->assertOk()->assertDontSee('activated@example.test')->assertDontSee(Catalog::date(new UTCDateTime(now()->addDays(7))))->assertViewHas('users', fn ($users) => count($users) === 0);
    }

    public function test_account_filter_applies_before_pagination_and_preserves_link_filter(): void
    {
        app(Reader::class)->shouldReceive('aggregate')->once()->with('users', Mockery::on(function ($pipeline) {
            $this->assertSame(['$not' => [ActivationCatalog::activationExpression()]], $pipeline[0]['$match']->{'$expr'});
            $this->assertSame(['$ne' => true], $pipeline[0]['$match']->suspended);
            $this->assertSame(['$ne' => true], $pipeline[0]['$match']->holdingAccount);
            $this->assertSame('pending', $pipeline[5]['$match']['_activation_state']);
            $this->assertArrayHasKey('_account_activated', $pipeline[1]['$project']);
            $bson = json_decode(Document::fromPHP(['pipeline' => $pipeline])->toCanonicalExtendedJSON());
            $this->assertInstanceOf(\stdClass::class, $bson->pipeline[0]->{'$match'});

            return true;
        }))->andReturn([['items' => [], 'total' => [['count' => 60]]]]);
        $this->get('/usuarios/activaciones?activation=pending')->assertOk()->assertSee('activation=pending', false);
        $this->get('/usuarios/activaciones?activation=activated')->assertRedirect(route('users', ['state' => 'regular']));
        $this->getJson('/usuarios/activaciones?activation[$ne]=x')->assertUnprocessable();
    }

    public function test_resend_confirms_only_email_and_supports_thirty_day_link(): void
    {
        $this->get($this->url())->assertOk()->assertSee('name="days"', false)->assertSee('30 días')->assertDontSee('type="password"', false);
        $this->post($this->url(), ['email' => 'TARGET@example.test', 'days' => 30])->assertRedirect('/usuarios/activaciones')->assertSessionHas('status');
        Process::assertRan(function ($p) {
            preg_match("/Buffer.from\('([^']+)'/", $p->input, $match);
            $data = json_decode(base64_decode($match[1]), true);

            return $data['action'] === 'resend' && $data['days'] === 30 && $data['targetId'] === self::TARGET && str_contains($p->input, 'getNewToken') && ! str_contains($p->input, 'registerNewUser');
        });
        $this->assertDatabaseHas('manager_audits', ['action' => 'activation_resend_confirmed', 'subject_id' => self::TARGET]);
        $this->post($this->url(), ['email' => 'target@example.test', 'days' => 7])->assertSessionHasErrors('email');
        Process::assertRanTimes(fn () => true, 1);
    }

    public function test_invalid_inputs_and_revoked_permissions_cannot_send(): void
    {
        $this->post($this->url(), ['email' => 'other@example.test', 'days' => 7])->assertSessionHasErrors('email');
        $this->postJson($this->url(), ['email' => 'target@example.test', 'days' => 999])->assertUnprocessable();
        $this->getJson('/usuarios/activaciones?activation[$ne]=x')->assertUnprocessable();
        $this->admin = false;
        $this->post($this->url(), ['email' => 'target@example.test', 'days' => 7])->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_read_only_suspended_account_guests_and_email_lock_are_protected(): void
    {
        $lock = Cache::lock('user-invite:'.hash('sha256', 'target@example.test'), 210);
        $lock->get();
        $this->post($this->url(), ['email' => 'target@example.test', 'days' => 7])->assertSessionHasErrors('email');
        $lock->release();
        $this->suspended = true;
        $this->get($this->url())->assertForbidden();
        $this->suspended = false;
        config(['overleaf.read_only' => true]);
        $this->post($this->url(), ['email' => 'target@example.test', 'days' => 7])->assertForbidden();
        auth()->logout();
        $this->get('/usuarios/activaciones')->assertRedirect(route('login'));
        Process::assertNothingRan();
    }

    public function test_smtp_failure_is_reported_without_success(): void
    {
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":false,"code":"activation_mail_failed","uncertain":true}', exitCode: 1)]);
        $this->post($this->url(), ['email' => 'target@example.test', 'days' => 14])->assertSessionHasErrors('email')->assertSessionMissing('status');
        $this->assertDatabaseHas('manager_audits', ['action' => 'activation_resend_unconfirmed']);
        $this->assertDatabaseMissing('manager_audits', ['action' => 'activation_resend_confirmed']);
    }
}
