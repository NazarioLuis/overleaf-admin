<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\Catalog;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

final class ProjectFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_by_user_id_is_exact_and_includes_shared_roles_when_requested(): void
    {
        $reader = Mockery::mock(Reader::class);
        $reader->shouldNotReceive('find');
        $catalog = new Catalog($reader);
        $id = new ObjectId;
        $filter = $catalog->projectFilter((string) $id);
        $this->assertSame((string) $id, (string) $filter['owner_ref']['$in'][0]);
        $shared = $catalog->projectFilter((string) $id, 'shared');
        $this->assertCount(5, $shared['$or']);
        $this->assertArrayHasKey('collaberator_refs', $shared['$or'][0]);
        $all = $catalog->projectFilter((string) $id, 'all');
        $this->assertCount(6, $all['$or']);
        $this->assertArrayHasKey('owner_ref', $all['$or'][0]);
    }

    public function test_name_or_email_search_uses_user_ids_in_project_filter(): void
    {
        $id = new ObjectId;
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->once()->with('users', ['email' => 'ana@example.test'], ['projection' => ['_id' => 1], 'limit' => 51, 'collation' => ['locale' => 'en', 'strength' => 2]])->andReturn([['_id' => $id]]);
        $filter = (new Catalog($reader))->projectFilter('ana@example.test');
        $this->assertSame((string) $id, (string) $filter['owner_ref']['$in'][0]);
    }

    public function test_no_matching_users_produces_no_projects_instead_of_all_projects(): void
    {
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->andReturn([]);
        $this->assertSame(['owner_ref' => ['$in' => []]], (new Catalog($reader))->projectFilter('no existe'));
    }

    public function test_broad_search_is_not_silently_truncated(): void
    {
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->andReturn(array_fill(0, 51, ['_id' => new ObjectId]));
        $this->expectException(ValidationException::class);
        (new Catalog($reader))->projectFilter('a');
    }

    public function test_project_page_preserves_filters_on_pagination(): void
    {
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Ana'));
        $id = new ObjectId;
        $reader = Mockery::mock(Reader::class);
        $check = fn ($filter) => (string) $filter['$or'][0]['owner_ref']['$in'][0] === (string) $id;
        $reader->shouldReceive('one')->with('users', Mockery::any(), Mockery::any())->andReturn(['_id' => $id, 'email' => 'ana@example.test']);
        $reader->shouldReceive('find')->with('projects', Mockery::on($check), Mockery::type('array'))->andReturn([]);
        $reader->shouldReceive('count')->with('projects', Mockery::on($check))->andReturn(60);
        $this->app->instance(Reader::class, $reader);
        $this->get('/proyectos?user='.$id.'&membership=all')->assertOk()->assertSee('Nombre, apellido, correo o ID')->assertSee('membership=all', false)->assertSee('user='.$id, false);
    }

    public function test_project_filters_reject_query_operator_injection(): void
    {
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Ana'));
        $this->getJson('/proyectos?user[$ne]=x')->assertStatus(422);
        $this->getJson('/proyectos?membership=unsupported')->assertStatus(422);
    }
}
