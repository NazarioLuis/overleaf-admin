<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\ActivationCatalog;
use App\Overleaf\Catalog;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Tests\TestCase;

final class UserStatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_states_have_distinct_colors_and_suspension_takes_precedence(): void
    {
        foreach ([
            [['loginCount' => 1], 'regular', 'success'],
            [['lastLoggedIn' => new UTCDateTime], 'regular', 'success'],
            [['loginCount' => 0], 'pending', 'warning'],
            [[], 'pending', 'warning'],
            [['loginCount' => 1, 'suspended' => true], 'suspended', 'danger'],
            [['holdingAccount' => true, 'loginCount' => 0], 'holding', 'info'],
            [['_deleted' => true, 'suspended' => true], 'deleted', 'neutral'],
        ] as [$user, $state, $color]) {
            $this->assertSame($state, Catalog::userState($user));
            $html = view('components.user-state', compact('user'))->render();
            $this->assertStringContainsString('pill '.$color, $html);
            $this->assertStringContainsString(Catalog::STATE_LABELS[$state], $html);
        }
    }

    public function test_pending_and_active_filters_are_opposites_and_exclude_suspended_and_holding(): void
    {
        $catalog = new Catalog(Mockery::mock(Reader::class));
        $pending = $catalog->userFilter(['state' => 'pending']);
        $active = $catalog->userFilter(['state' => 'regular']);
        $this->assertSame(['$not' => [ActivationCatalog::activationExpression()]], $pending['$expr']);
        $this->assertSame(ActivationCatalog::activationExpression(), $active['$expr']);
        foreach ([$pending, $active] as $filter) {
            $this->assertSame(['$ne' => true], $filter['suspended']);
            $this->assertSame(['$ne' => true], $filter['holdingAccount']);
        }
    }

    public function test_pending_users_are_displayed_and_exported_with_the_same_label(): void
    {
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Admin'));
        $reader = Mockery::mock(Reader::class);
        $user = ['_id' => new ObjectId, 'email' => 'pending@example.test', 'loginCount' => 0];
        $reader->shouldReceive('find')->with('users', Mockery::type('array'), Mockery::on(fn ($o) => $o['projection']['loginCount'] === 1))->andReturn([$user]);
        $reader->shouldReceive('count')->andReturn(1);
        $this->app->instance(Reader::class, $reader);
        $this->get('/usuarios?state=pending')->assertOk()->assertSee('Pendientes de activación')->assertSee('pill warning', false)->assertSee('Pendiente de activación');
        $csv = $this->get('/usuarios/exportar/csv?state=pending')->assertOk()->streamedContent();
        $this->assertStringContainsString('Pendiente de activación', $csv);
        $this->assertStringContainsString('pending@example.test', $csv);
    }
}
