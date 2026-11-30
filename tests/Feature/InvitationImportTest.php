<?php

namespace Tests\Feature;

use App\Auth\OverleafAdmin;
use App\Overleaf\InvitationSpreadsheet;
use App\Overleaf\Reader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Mockery;
use MongoDB\BSON\ObjectId;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

final class InvitationImportTest extends TestCase
{
    use RefreshDatabase;

    private const ACTOR = '507f1f77bcf86cd799439011';

    private array $existing = [];

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4', 'overleaf.user_admin.enabled' => true,
            'overleaf.user_admin.host' => 'overleaf.example.test', 'overleaf.user_admin.user' => 'manager', 'overleaf.user_admin.key' => __FILE__, 'overleaf.user_admin.known_hosts' => __FILE__]);
        $reader = Mockery::mock(Reader::class);
        $reader->shouldReceive('one')->with('users', Mockery::any(), Mockery::any())->andReturn(['_id' => new ObjectId(self::ACTOR), 'email' => 'admin@example.test', 'isAdmin' => true]);
        $reader->shouldReceive('one')->with('deletedUsers', Mockery::any(), Mockery::any())->andReturn(null);
        $reader->shouldReceive('find')->with('users', Mockery::on(fn ($f) => isset($f['$or'][1]['emails.email']['$in'])), Mockery::on(fn ($o) => $o['projection'] === ['email' => 1, 'emails.email' => 1] && $o['collation']['strength'] === 2))->andReturnUsing(fn () => $this->existing);
        $this->app->instance(Reader::class, $reader);
        $this->actingAs(new OverleafAdmin(self::ACTOR, 'admin@example.test', 'Admin'));
        Process::fake();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function file(array $rows, string $extension = 'xlsx'): UploadedFile
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray($rows);
        $path = tempnam(sys_get_temp_dir(), 'invite-test-');
        $this->files[] = $path;
        ($extension === 'xlsx' ? new Xlsx($book) : new Xls($book))->save($path);
        $book->disconnectWorksheets();

        return new UploadedFile($path, 'usuarios.'.$extension, null, null, true);
    }

    private function batch(array $rows): string
    {
        $batch = (string) Str::uuid();
        Cache::put('invitation-import:'.$batch, ['actor' => self::ACTOR, 'rows' => $rows], 7200);

        return $batch;
    }

    private function row(string $state = 'pending'): array
    {
        return ['row' => 2, 'email' => 'new@example.test', 'state' => $state, 'message' => ''];
    }

    public function test_xlsx_preview_classifies_existing_aliases_duplicates_invalid_and_formulas_without_sending(): void
    {
        $this->existing = [['email' => 'existing@example.test'], ['email' => 'primary@example.test', 'emails' => [['email' => 'alias@example.test']]]];
        $file = $this->file([['Nombre', 'Correo'], ['Nuevo', ' NEW@example.test '], ['Repetido', 'new@example.test'], ['Existente', 'existing@example.test'], ['Alias', 'alias@example.test'], ['Inválido', 'no-es-correo'], ['Fórmula', '=CONCAT("new","@example.test")'], ['Vacío', null]]);
        $response = $this->post('/usuarios/importar', ['file' => $file])->assertRedirect();
        $location = $response->headers->get('Location');
        $preview = $this->get($location)->assertOk()->assertSee('Vista previa')->assertSee('Mostrar solo nuevos');
        $rows = $preview->viewData('rows');
        $this->assertSame(['pending', 'duplicate', 'existing', 'existing', 'invalid', 'invalid'], array_column($rows, 'state'));
        $this->assertSame('new@example.test', $rows[0]['email']);
        $this->assertDatabaseHas('manager_audits', ['action' => 'user_invite_import_preview']);
        Process::assertNothingRan();
    }

    public function test_xls_is_supported_and_header_is_required(): void
    {
        $rows = app(InvitationSpreadsheet::class)->read($this->file([['Email'], ['new@example.test']], 'xls'));
        $this->assertSame('pending', $rows[0]['state']);
        $this->post('/usuarios/importar', ['file' => $this->file([['Nombre'], ['Ana']])])->assertSessionHasErrors('file');
    }

    public function test_oversized_rows_and_non_excel_are_rejected(): void
    {
        $this->post('/usuarios/importar', ['file' => $this->file([['Email'], ...array_fill(0, 1001, ['new@example.test'])])])->assertSessionHasErrors('file');
        $this->post('/usuarios/importar', ['file' => UploadedFile::fake()->createWithContent('evil.xlsx', '<script>bad</script>')])->assertSessionHasErrors('file');
        $this->post('/usuarios/importar', ['file' => UploadedFile::fake()->create('bad.csv', 1)])->assertSessionHasErrors('file');
        Process::assertNothingRan();
    }

    public function test_only_server_side_pending_rows_are_invited_and_repeats_do_not_send_again(): void
    {
        $batch = $this->batch([$this->row(), $this->row('existing'), $this->row('invalid'), $this->row('duplicate')]);
        Process::fake(function ($process) {
            preg_match("/Buffer.from\('([^']+)'/", $process->input, $match);
            $data = json_decode(base64_decode($match[1]), true);
            $this->assertSame('new@example.test', $data['email']);
            $this->assertSame('processing', Cache::get('invitation-import:'.request()->route('batch'))['rows'][0]['state']);

            return Process::result(output: 'OVERLEAF_MANAGER_RESULT:'.json_encode(['ok' => true, 'action' => 'invite', 'targetId' => $data['targetId']]));
        });
        $url = '/usuarios/importar/'.$batch.'/0';
        $this->postJson($url, ['email' => 'attacker@example.test'])->assertOk()->assertJsonPath('state', 'sent');
        $this->postJson($url)->assertOk()->assertJsonPath('state', 'sent');
        foreach ([1 => 'existing', 2 => 'invalid', 3 => 'duplicate'] as $index => $state) {
            $this->postJson('/usuarios/importar/'.$batch.'/'.$index)->assertOk()->assertJsonPath('state', $state);
        }
        Process::assertRanTimes(fn () => true, 1);
    }

    public function test_user_created_after_preview_is_skipped(): void
    {
        $batch = $this->batch([$this->row()]);
        $this->existing = [['email' => 'new@example.test', 'suspended' => true]];
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertOk()->assertJsonPath('state', 'existing');
        Process::assertNothingRan();
    }

    public function test_partial_mail_failure_is_retained_without_retry(): void
    {
        $batch = $this->batch([$this->row()]);
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":false,"code":"invitation_mail_failed","uncertain":true}', exitCode: 1)]);
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertOk()->assertJsonPath('state', 'failed');
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertOk()->assertJsonPath('state', 'failed');
        Process::assertRanTimes(fn () => true, 1);
        $this->assertDatabaseHas('manager_audits', ['action' => 'user_invite_unconfirmed']);
    }

    public function test_expired_foreign_read_only_and_guest_requests_cannot_send(): void
    {
        $batch = $this->batch([$this->row()]);
        $this->postJson('/usuarios/importar/'.$batch.'/99')->assertNotFound();
        $this->get('/usuarios/importar/'.Str::uuid())->assertNotFound();
        $this->actingAs(new OverleafAdmin('507f1f77bcf86cd799439022', 'other@example.test', 'Other'));
        $this->get('/usuarios/importar/'.$batch)->assertNotFound();
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertNotFound();
        config(['overleaf.read_only' => true]);
        $this->get('/usuarios/importar')->assertForbidden();
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertForbidden();
        auth()->logout();
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertRedirect(route('login'));
        Process::assertNothingRan();
    }

    public function test_concurrent_batch_and_shared_email_locks_prevent_duplicate_sends(): void
    {
        $batch = $this->batch([$this->row()]);
        $lock = Cache::lock('invitation-import-lock:'.$batch, 210);
        $lock->get();
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertConflict();
        $lock->release();
        $emailLock = Cache::lock('user-invite:'.hash('sha256', 'new@example.test'), 210);
        $emailLock->get();
        $this->postJson('/usuarios/importar/'.$batch.'/0')->assertConflict();
        $emailLock->release();
        Process::assertNothingRan();
    }
}
