<?php

namespace Tests\Feature;

use App\Overleaf\Catalog;
use App\Overleaf\Reader;
use Mockery;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Tests\TestCase;

final class CatalogTest extends TestCase
{
    public function test_filters_escape_search_and_use_full_local_days(): void
    {
        $catalog = new Catalog(Mockery::mock(Reader::class));
        $filter = $catalog->userFilter(['search' => '.*@', 'from' => '2026-11-01', 'until' => '2026-11-27', 'role' => 'admin', 'state' => 'regular']);
        $this->assertSame('\\.\\*@', $filter['$or'][0]['first_name']->getPattern());
        $this->assertTrue($filter['isAdmin']);
        $this->assertSame('2026-11-01T03:00:00+00:00', $filter['signUpDate']['$gte']->toDateTime()->format('c'));
        $this->assertSame('2026-11-28T03:00:00+00:00', $filter['signUpDate']['$lt']->toDateTime()->format('c'));
    }

    public function test_deleted_users_use_observed_envelope_without_hash_projection(): void
    {
        $reader = Mockery::mock(Reader::class);
        $id = new ObjectId;
        $reader->shouldReceive('find')->once()->with('deletedUsers', Mockery::on(fn ($filter) => isset($filter['$or'][0]['user.first_name'])), Mockery::on(fn ($options) => isset($options['projection']['user.email']) && ! isset($options['projection']['user.hashedPassword'])))->andReturn([['_id' => new ObjectId, 'user' => ['first_name' => 'Eliminado'], 'deleterData' => ['deletedUserId' => $id, 'deletedAt' => new UTCDateTime]]]);
        $reader->shouldReceive('count')->with('deletedUsers', Mockery::type('array'))->andReturn(1);
        $users = (new Catalog($reader))->users(['state' => 'deleted', 'search' => 'Eliminado']);
        $this->assertTrue($users[0]['_deleted']);
        $this->assertSame((string) $id, (string) $users[0]['_id']);
    }

    public function test_project_permissions_keep_historical_field_spelling(): void
    {
        $id = new ObjectId;
        $project = ['owner_ref' => $id, 'collaberator_refs' => [$id], 'readOnly_refs' => [$id], 'reviewer_refs' => [], 'tokenAccessReadOnly_refs' => [$id]];
        $this->assertSame('Propietario, Edición, Lectura, Lectura mediante enlace', Catalog::permissions($project, (string) $id));
    }
}
