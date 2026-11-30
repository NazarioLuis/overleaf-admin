<?php

namespace Tests\Feature;

use App\Overleaf\AdministrationFailure;
use App\Overleaf\UserAdministration;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AdministrationDiagnosticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['overleaf.user_admin.host' => 'overleaf.example.test', 'overleaf.user_admin.user' => 'manager',
            'overleaf.user_admin.key' => __FILE__, 'overleaf.user_admin.known_hosts' => __FILE__]);
        Process::fake();
    }

    public static function sshErrors(): array
    {
        return [
            ['Permission denied (publickey).', 'ssh_authentication'],
            ['Host key verification failed.', 'ssh_host_key'],
            ['WARNING: UNPROTECTED PRIVATE KEY FILE!', 'ssh_key_permissions'],
            ['connect to host internal.example: Connection refused', 'ssh_connection'],
            ['permission denied while trying to connect to the Docker daemon socket', 'docker_permission'],
            ['Cannot connect to the Docker daemon', 'docker_unavailable'],
            ['Error response from daemon: No such container: sharelatex', 'docker_container'],
            ['Cannot find module /overleaf/services/web', 'native_incompatible'],
        ];
    }

    #[DataProvider('sshErrors')]
    public function test_classifies_errors_without_exposing_remote_output(string $stderr, string $reason): void
    {
        Process::fake(['*' => Process::result(errorOutput: $stderr.' mongodb://secret:password@private', exitCode: 255)]);
        try {
            app(UserAdministration::class)->check();
            $this->fail('Expected diagnostic failure');
        } catch (AdministrationFailure $error) {
            $this->assertSame($reason, $error->reason);
            $this->assertFalse($error->uncertain);
            $this->assertStringNotContainsString('secret', $error->getMessage());
            $this->assertStringNotContainsString('private', $error->getMessage());
        }
    }

    public function test_missing_key_is_reported_without_starting_ssh(): void
    {
        config(['overleaf.user_admin.key' => base_path('nonexistent-private-key')]);
        $this->artisan('manager:check-ssh')->expectsOutputToContain('[ssh_key_missing]')->assertExitCode(1);
        Process::assertNothingRan();
    }

    public function test_native_partial_failure_retains_the_uncertain_outcome_warning(): void
    {
        config(['overleaf.user_admin.enabled' => true, 'overleaf.read_only' => false, 'overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4']);
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":false,"code":"unconfirmed","uncertain":true}', exitCode: 1)]);
        try {
            app(UserAdministration::class)->execute('suspend', '507f1f77bcf86cd799439011', '507f1f77bcf86cd799439022', 'target@example.test', '127.0.0.1');
            $this->fail('Expected partial failure');
        } catch (AdministrationFailure $error) {
            $this->assertTrue($error->uncertain);
            $this->assertStringContainsString('parcialmente', $error->getMessage());
        }
    }

    public function test_preflight_has_its_own_read_only_script_and_works_in_read_only_mode(): void
    {
        config(['overleaf.read_only' => true, 'overleaf.user_admin.enabled' => false]);
        Process::fake(['*' => Process::result(output: 'OVERLEAF_MANAGER_RESULT:{"ok":true,"action":"check","targetId":"000000000000000000000000"}')]);
        $this->artisan('manager:check-ssh')->expectsOutputToContain('No se modificaron cuentas ni proyectos')->assertExitCode(0);
        Process::assertRan(fn ($process) => str_contains($process->input, 'Read-only preflight') && ! str_contains($process->input, 'await User.updateOne'));
    }
}
