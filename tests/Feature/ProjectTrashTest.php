<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\Catalog;
use App\Overleaf\Reader;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class ProjectTrashTest extends TestCase
{
    public function test_trash_is_individual_and_not_a_global_deletion_flag(): void
    {
        $owner = new ObjectId;
        $collaborator = new ObjectId;
        $project = ['owner_ref' => $owner, 'trashed' => [$collaborator, $collaborator]];
        $info = Catalog::trashInfo($project, (string) $collaborator);
        $this->assertTrue($info['known']);
        $this->assertFalse($info['owner']);
        $this->assertTrue($info['user']);
        $this->assertSame(1, $info['count']);
        $project['trashed'][] = $owner;
        $this->assertTrue(Catalog::trashInfo($project)['owner']);
    }

    public function test_missing_trash_data_is_not_assumed_to_be_empty(): void
    {
        $this->assertFalse(Catalog::trashInfo([])['known']);
        $this->assertFalse(Catalog::trashInfo(['trashed' => true])['known']);
        $this->assertTrue(Catalog::trashInfo(['trashed' => []])['known']);
    }

    public function test_project_list_displays_owners_trash_status_from_mongo_projection(): void
    {
        $owner = new ObjectId;
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Ana'));
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->with('users', Mockery::any(), Mockery::any())->andReturn([['_id' => $owner, 'first_name' => 'Ana', 'last_name' => 'Gomez', 'email' => 'ana@example.test']]);
        $reader->shouldReceive('find')->with('projects', [], Mockery::on(fn ($options) => ($options['projection']['trashed'] ?? 0) === 1))
            ->andReturn([['_id' => new ObjectId, 'name' => 'Proyecto en papelera', 'owner_ref' => $owner, 'trashed' => [$owner]]]);
        $reader->shouldReceive('count')->with('projects', [])->andReturn(1);
        $this->app->instance(Reader::class, $reader);
        $this->get('/proyectos')->assertOk()->assertSee('Ana Gomez')->assertSee('Ver detalles')->assertSee('En papelera del propietario')->assertSee('En papelera de 1 usuario');
    }

    public function test_user_trash_badge_does_not_confuse_collaborator_with_owner(): void
    {
        $owner = new ObjectId;
        $collaborator = new ObjectId;
        $project = ['owner_ref' => $owner, 'trashed' => [$owner]];
        $html = view('components.project-trash', ['project' => $project, 'userId' => (string) $collaborator])->render();
        $this->assertStringContainsString('Fuera de papelera de este usuario', $html);
        $this->assertStringNotContainsString('En papelera de este usuario', $html);
    }

    public function test_users_page_links_to_native_invitation_page_without_manager_prefix(): void
    {
        config(['overleaf.base_url' => 'https://latex.facitec.edu.py']);
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Ana'));
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->andReturn([]);
        $reader->shouldReceive('count')->andReturn(0);
        $this->app->instance(Reader::class, $reader);
        $this->get('/usuarios')->assertOk()->assertSee('Invitar nuevo usuario')->assertSee('href="https://latex.facitec.edu.py/admin/register"', false);
    }
}
