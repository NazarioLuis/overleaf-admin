<?php

namespace App\Overleaf;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;

final class UserAdministration
{
    public function enabled(): bool
    {
        return config('overleaf.read_only') === false && config('overleaf.user_admin.enabled') === true
            && app(AdminPolicy::class)->configured();
    }

    public function execute(string $action, string $actorId, string $targetId, string $email, string $ip): void
    {
        if (! $this->enabled() || ! in_array($action, ['delete', 'suspend', 'resume'], true)
            || ! preg_match('/^[a-f0-9]{24}$/D', $actorId) || ! preg_match('/^[a-f0-9]{24}$/D', $targetId) || $actorId === $targetId) {
            throw new AdministrationFailure('operation_not_allowed');
        }
        $this->run(compact('action', 'actorId', 'targetId', 'email', 'ip'));
    }

    public function deleteProject(string $actorId, string $targetId, string $ownerId, string $name, string $ip): void
    {
        if (! app(ProjectDeletion::class)->enabled() || ! preg_match('/^[a-f0-9]{24}$/D', $actorId)
            || ! preg_match('/^[a-f0-9]{24}$/D', $targetId) || ! preg_match('/^[a-f0-9]{24}$/D', $ownerId)) {
            throw new AdministrationFailure('operation_not_allowed');
        }
        $this->run(['action' => 'project-delete'] + compact('actorId', 'targetId', 'ownerId', 'name', 'ip'));
    }

    public function check(): void
    {
        $this->run(['action' => 'check', 'targetId' => '000000000000000000000000'], 'overleaf-admin-check.mjs');
    }

    public function invite(string $actorId, string $email): void
    {
        if (! $this->enabled() || ! preg_match('/^[a-f0-9]{24}$/D', $actorId) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AdministrationFailure('operation_not_allowed');
        }
        $this->run(['action' => 'invite', 'actorId' => $actorId, 'targetId' => bin2hex(random_bytes(12)), 'email' => $email], 'overleaf-user-invite.mjs');
    }

    public function resendActivation(string $actorId, string $targetId, string $email, int $days): void
    {
        if (! $this->enabled() || ! preg_match('/^[a-f0-9]{24}$/D', $actorId) || ! preg_match('/^[a-f0-9]{24}$/D', $targetId)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! in_array($days, [7, 14, 30], true)) {
            throw new AdministrationFailure('operation_not_allowed');
        }
        $this->run(['action' => 'resend'] + compact('actorId', 'targetId', 'email', 'days'), 'overleaf-activation-resend.mjs');
    }

    private function run(array $data, string $scriptFile = 'overleaf-user-admin.mjs'): void
    {
        $settings = config('overleaf.user_admin');
        if (! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.:-]*$/D', $settings['host'])
            || ! preg_match('/^[a-z_][a-z0-9_-]*$/iD', $settings['user'])
            || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]*$/D', $settings['container'])
            || $settings['port'] < 1 || $settings['port'] > 65535) {
            throw new AdministrationFailure('ssh_settings');
        }
        if (! is_file($settings['key']) || ! is_readable($settings['key'])) {
            throw new AdministrationFailure('ssh_key_missing');
        }
        if (! is_file($settings['known_hosts']) || ! is_readable($settings['known_hosts'])) {
            throw new AdministrationFailure('ssh_known_hosts_missing');
        }
        $payload = base64_encode(json_encode($data, JSON_THROW_ON_ERROR));
        $script = "const payload = JSON.parse(Buffer.from('".$payload."', 'base64').toString('utf8'));\n".file_get_contents(base_path('scripts/'.$scriptFile));
        $command = ['ssh', '-T', '-o', 'BatchMode=yes', '-o', 'StrictHostKeyChecking=yes', '-o', 'ConnectTimeout=10',
            '-o', 'UserKnownHostsFile='.$settings['known_hosts'], '-i', $settings['key'], '-p', (string) $settings['port'],
            $settings['user'].'@'.$settings['host'], 'docker exec -i --workdir /overleaf/services/web '.$settings['container'].' node --input-type=module'];
        try {
            $response = Process::timeout(180)->input($script)->run($command);
        } catch (ProcessTimedOutException) {
            throw new AdministrationFailure('timeout', $data['action'] !== 'check');
        } catch (\Throwable) {
            throw new AdministrationFailure('ssh_execution', $data['action'] !== 'check');
        }
        $success = false;
        $result = null;
        foreach (explode("\n", $response->output()) as $line) {
            if (str_starts_with($line, 'OVERLEAF_MANAGER_RESULT:')) {
                $result = json_decode(substr($line, strlen('OVERLEAF_MANAGER_RESULT:')), true);
                $success = ($result['ok'] ?? false) === true && ($result['targetId'] ?? '') === $data['targetId'] && ($result['action'] ?? '') === $data['action'];
            }
        }
        if (! $response->successful() || ! $success) {
            $nativeCodes = ['native_incompatible', 'permission_denied', 'user_changed', 'project_changed', 'last_administrator', 'operation_not_allowed', 'email_registered', 'mail_not_configured', 'invitation_mail_failed', 'activation_mail_failed'];
            if (is_array($result) && ($result['ok'] ?? null) === false) {
                $reason = in_array($result['code'] ?? null, $nativeCodes, true) ? $result['code'] : 'unconfirmed';
                throw new AdministrationFailure($reason, $data['action'] !== 'check' && ($result['uncertain'] ?? true) !== false);
            }
            $stderr = strtolower($response->errorOutput());
            $reason = match (true) {
                str_contains($stderr, 'ssh: not found'), str_contains($stderr, 'ssh: command not found') => 'ssh_execution',
                str_contains($stderr, 'unprotected private key'), str_contains($stderr, 'bad permissions'), str_contains($stderr, 'too open') => 'ssh_key_permissions',
                str_contains($stderr, 'host key verification failed'), str_contains($stderr, 'remote host identification has changed') => 'ssh_host_key',
                str_contains($stderr, 'permission denied (publickey'), str_contains($stderr, 'permission denied (password'), str_contains($stderr, 'no supported authentication methods') => 'ssh_authentication',
                str_contains($stderr, 'could not resolve hostname'), str_contains($stderr, 'connection refused'), str_contains($stderr, 'connection timed out'), str_contains($stderr, 'no route to host'), str_contains($stderr, 'network is unreachable') => 'ssh_connection',
                str_contains($stderr, 'permission denied') && (str_contains($stderr, 'docker') || str_contains($stderr, 'docker.sock')) => 'docker_permission',
                str_contains($stderr, 'cannot connect to the docker daemon'), str_contains($stderr, 'docker: not found') => 'docker_unavailable',
                str_contains($stderr, 'no such container'), str_contains($stderr, 'is not running') => 'docker_container',
                str_contains($stderr, 'err_module_not_found'), str_contains($stderr, 'cannot find module'), str_contains($stderr, 'chdir to cwd'), str_contains($stderr, 'node: not found') => 'native_incompatible',
                default => 'unconfirmed',
            };
            throw new AdministrationFailure($reason, $data['action'] !== 'check' && $reason === 'unconfirmed');
        }
    }
}
