<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\Catalog;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class ProjectDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Admin'));
    }

    public function test_suggestions_match_each_word_and_return_only_identity_fields(): void
    {
        $this->admin();
        $id = new ObjectId;
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->once()->with('users', Mockery::on(fn ($filter) => count($filter['$and']) === 2 && $filter['$and'][0]['$or'][0]['first_name']->getPattern() === 'Ana' && $filter['$and'][1]['$or'][1]['last_name']->getPattern() === 'Gomez'), ['projection' => Catalog::IDENTITY_FIELDS, 'sort' => ['first_name' => 1, 'last_name' => 1, 'email' => 1], 'limit' => 10])->andReturn([['_id' => $id, 'first_name' => 'Ana', 'last_name' => 'Gomez', 'email' => 'ana@example.test', 'hashedPassword' => 'SECRET']]);
        $this->app->instance(Reader::class, $reader);
        $this->getJson('/usuarios/sugerencias?q=Ana%20Gomez')->assertOk()->assertExactJson(['users' => [['id' => (string) $id, 'name' => 'Ana Gomez', 'email' => 'ana@example.test']]])->assertDontSee('SECRET');
        $this->getJson('/usuarios/sugerencias?q=a')->assertExactJson(['users' => []]);
        $this->getJson('/usuarios/sugerencias?q[$ne]=x')->assertUnprocessable();
        $this->getJson('/usuarios/sugerencias?q='.str_repeat('x', 121))->assertUnprocessable();
    }

    public function test_project_details_deduplicate_members_resolve_names_and_escape_description(): void
    {
        $this->admin();
        $id = new ObjectId;
        $owner = new ObjectId;
        $member = new ObjectId;
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('projects', Mockery::any(), Mockery::on(fn ($o) => isset($o['projection']['description']) && ! isset($o['projection']['rootFolder'])))->andReturn(['_id' => $id, 'name' => 'Proyecto ejemplo', 'owner_ref' => $owner, 'description' => '<script>alert(1)</script>', 'compiler' => 'xelatex', 'trashed' => [$owner], 'collaberator_refs' => [$member, $owner], 'readOnly_refs' => [$member]]);
        $reader->shouldReceive('find')->with('projectInvites', Mockery::on(fn ($f) => isset($f['expires']['$gt']) && (string) $f['projectId'] === (string) $id), Mockery::on(fn ($o) => ! isset($o['projection']['tokenHmac']) && $o['limit'] === 25))->andReturn([['email' => 'nuevo@example.test', 'privileges' => 'readOnly', 'sendingUserId' => $owner]]);
        $reader->shouldReceive('find')->with('projectAuditLogEntries', Mockery::any(), Mockery::on(fn ($o) => ! isset($o['projection']['info']) && isset($o['projection']['info.collaboratorEmail'])))->andReturn([['operation' => 'invite', 'initiatorId' => $owner]]);
        $reader->shouldReceive('find')->once()->with('users', Mockery::on(fn ($f) => count($f['_id']['$in']) === 2), Mockery::any())->andReturn([['_id' => $owner, 'first_name' => 'Ana', 'last_name' => 'Gomez'], ['_id' => $member, 'first_name' => 'Juan']]);
        $reader->shouldReceive('count')->andReturn(1);
        $this->app->instance(Reader::class, $reader);
        $this->get('/proyectos/'.$id)->assertOk()->assertSee('Ana Gomez')->assertSee('Juan')->assertSee('xelatex')->assertSee('nuevo@example.test')->assertSee('En papelera del propietario')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertViewHas('members', fn ($members) => $members->total() === 1 && str_contains($members[0]['permissions'], 'Lectura'));
        $this->assertDatabaseHas('manager_audits', ['action' => 'project_view']);
    }

    public function test_missing_project_and_invalid_pages_are_rejected(): void
    {
        $this->admin();
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('projects', Mockery::any(), Mockery::any())->andReturn(null);
        $this->app->instance(Reader::class, $reader);
        $id = new ObjectId;
        $this->get('/proyectos/'.$id)->assertNotFound();
        $this->get('/proyectos/invalid')->assertNotFound();
        $this->getJson('/proyectos/'.$id.'?members_page=0')->assertUnprocessable();
    }

    public function test_new_endpoints_require_login(): void
    {
        $this->getJson('/usuarios/sugerencias?q=Ana')->assertRedirect('/login');
        $this->get('/proyectos/'.new ObjectId)->assertRedirect('/login');
    }

    public function test_detail_sections_have_independent_pagination(): void
    {
        $this->admin();
        $id = new ObjectId;
        $members = array_map(fn () => new ObjectId, range(1, 26));
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->andReturn(['_id' => $id, 'collaberator_refs' => $members]);
        $reader->shouldReceive('find')->with('projectInvites', Mockery::any(), Mockery::on(fn ($o) => $o['skip'] === 25 && $o['limit'] === 25))->andReturn([]);
        $reader->shouldReceive('find')->with('projectAuditLogEntries', Mockery::any(), Mockery::on(fn ($o) => $o['skip'] === 50 && $o['limit'] === 25))->andReturn([]);
        $reader->shouldReceive('find')->with('users', Mockery::on(fn ($f) => count($f['_id']['$in']) === 1 && (string) $f['_id']['$in'][0] === (string) $members[25]), Mockery::any())->andReturn([]);
        $reader->shouldReceive('count')->andReturn(80);
        $this->app->instance(Reader::class, $reader);
        $this->get('/proyectos/'.$id.'?members_page=2&invites_page=2&audit_page=3')->assertOk()
            ->assertViewHas('members', fn ($p) => $p->total() === 26 && count($p) === 1 && str_contains($p->url(1), 'invites_page=2') && str_contains($p->url(1), 'audit_page=3'))
            ->assertViewHas('invitations', fn ($p) => $p->currentPage() === 2)
            ->assertViewHas('audit', fn ($p) => $p->currentPage() === 3);
    }
}
