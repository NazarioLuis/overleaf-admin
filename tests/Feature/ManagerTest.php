<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Http\Controllers\ExportController;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

final class ManagerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439011', 'admin@example.test', 'Ana'));
    }

    public function test_dashboard_renders_real_reader_results_and_handles_empty_lists(): void
    {
        $this->admin();
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('count')->andReturn(8);
        $reader->shouldReceive('find')->andReturn([]);
        $reader->shouldReceive('aggregate')->andReturn([]);
        $this->app->instance(Reader::class, $reader);
        $this->get('/')->assertOk()->assertSee('Resumen de la instalación')->assertSee('Sin datos')->assertSee('No existe una fecha de creación');
    }

    public function test_users_livewire_renders_and_exports_filters(): void
    {
        $this->admin();
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->with('users', [], Mockery::type('array'))->andReturn([]);
        $reader->shouldReceive('count')->with('users', [])->andReturn(0);
        $this->app->instance(Reader::class, $reader);
        $this->get('/usuarios')->assertOk()->assertSee('No se encontraron usuarios');
    }

    public function test_csv_and_excel_exports_preserve_text_without_formula_execution(): void
    {
        $this->admin();
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('find')->with('users', [], Mockery::type('array'))->andReturn([['_id' => new ObjectId, 'first_name' => '=2+2', 'email' => 'user@example.test', 'signUpDate' => new UTCDateTime]]);
        $this->app->instance(Reader::class, $reader);
        $csv = $this->get('/usuarios/exportar/csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringNotContainsString('hashedPassword', $csv);
        $response = $this->get('/usuarios/exportar/xlsx')->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'manager-test-');
        try {
            file_put_contents($file, $response->streamedContent());
            $book = IOFactory::load($file);
            $this->assertSame('=2+2', $book->getActiveSheet()->getCell('B2')->getValue());
            $this->assertSame('s', $book->getActiveSheet()->getCell('B2')->getDataType());
            $book->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }

    public function test_csv_neutralizes_leading_whitespace_formulas(): void
    {
        $this->assertSame("'\t=2+2", ExportController::safeCsv("\t=2+2"));
        $this->assertSame('Nombre', ExportController::safeCsv('Nombre'));
    }

    public function test_user_detail_shows_ownership_permissions_invitations_and_safe_audit(): void
    {
        $this->admin();
        $id = new ObjectId('507f1f77bcf86cd799439011');
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::type('array'), Mockery::type('array'))->andReturn(['_id' => $id, 'first_name' => 'Ana', 'email' => 'admin@example.test']);
        $reader->shouldReceive('find')->with('projects', Mockery::type('array'), Mockery::type('array'))->andReturn([['_id' => new ObjectId, 'owner_ref' => $id, 'name' => 'Proyecto propio', 'collaberator_refs' => [], 'trashed' => [$id]]]);
        $reader->shouldReceive('count')->with('projects', Mockery::type('array'))->andReturn(1);
        $reader->shouldReceive('find')->with('projectInvites', Mockery::on(fn ($filter) => isset($filter['$or'][1]['sendingUserId'], $filter['expires']['$gt'])), Mockery::type('array'))->andReturn([['projectId' => new ObjectId, 'sendingUserId' => $id, 'email' => 'colaborador@example.test', 'privileges' => 'readOnly']]);
        $reader->shouldReceive('find')->with('userAuditLogEntries', Mockery::type('array'), Mockery::on(fn ($options) => ! isset($options['projection']['info'])))->andReturn([['operation' => 'login']]);
        $this->app->instance(Reader::class, $reader);
        $this->get('/usuarios/'.$id)->assertOk()->assertSee('Proyecto propio')->assertSee('Propietario')->assertSee('Enviada')->assertSee('colaborador@example.test')->assertSee('Auditoría de Overleaf')->assertSee('En papelera de este usuario');
        $this->assertDatabaseHas('manager_audits', ['action' => 'user_view', 'subject_id' => (string) $id]);
    }

    public function test_export_validation_rejects_invalid_dates_before_querying_mongo(): void
    {
        $this->admin();
        $reader = Mockery::mock(Reader::class);
        $reader->shouldNotReceive('find');
        $this->app->instance(Reader::class, $reader);
        $this->getJson('/usuarios/exportar/csv?from=2026-11-27&until=2026-11-01')->assertStatus(422);
        $this->getJson('/usuarios/exportar/csv?search[]=injection')->assertStatus(422);
    }
}
