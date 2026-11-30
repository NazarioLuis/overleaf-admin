<?php

namespace App\Overleaf;

use Illuminate\Support\Facades\Process;
use RuntimeException;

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
            throw new RuntimeException('Operación no permitida.');
        }
        $this->run(compact('action', 'actorId', 'targetId', 'email', 'ip'));
    }

    public function deleteProject(string $actorId, string $targetId, string $ownerId, string $name, string $ip): void
    {
        if (! app(ProjectDeletion::class)->enabled() || ! preg_match('/^[a-f0-9]{24}$/D', $actorId)
            || ! preg_match('/^[a-f0-9]{24}$/D', $targetId) || ! preg_match('/^[a-f0-9]{24}$/D', $ownerId)) {
            throw new RuntimeException('Operación no permitida.');
        }
        $this->run(['action' => 'project-delete'] + compact('actorId', 'targetId', 'ownerId', 'name', 'ip'));
    }

    private function run(array $data): void
    {
        $settings = config('overleaf.user_admin');
        if (! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.:-]*$/D', $settings['host'])
            || ! preg_match('/^[a-z_][a-z0-9_-]*$/iD', $settings['user'])
            || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]*$/D', $settings['container'])
            || $settings['port'] < 1 || $settings['port'] > 65535
            || ! is_readable($settings['key']) || ! is_readable($settings['known_hosts'])) {
            throw new RuntimeException('Configura la conexión SSH y los archivos de confianza.');
        }
        $payload = base64_encode(json_encode($data, JSON_THROW_ON_ERROR));
        $script = "const payload = JSON.parse(Buffer.from('".$payload."', 'base64').toString('utf8'));\n".file_get_contents(base_path('scripts/overleaf-user-admin.mjs'));
        $command = ['ssh', '-T', '-o', 'BatchMode=yes', '-o', 'StrictHostKeyChecking=yes', '-o', 'ConnectTimeout=10',
            '-o', 'UserKnownHostsFile='.$settings['known_hosts'], '-i', $settings['key'], '-p', (string) $settings['port'],
            $settings['user'].'@'.$settings['host'], 'docker exec -i --workdir /overleaf/services/web '.$settings['container'].' node --input-type=module'];
        $response = Process::timeout(180)->input($script)->run($command);
        $success = false;
        foreach (explode("\n", $response->output()) as $line) {
            if (str_starts_with($line, 'OVERLEAF_MANAGER_RESULT:')) {
                $result = json_decode(substr($line, strlen('OVERLEAF_MANAGER_RESULT:')), true);
                $success = ($result['ok'] ?? false) === true && ($result['targetId'] ?? '') === $data['targetId'] && ($result['action'] ?? '') === $data['action'];
            }
        }
        if (! $response->successful() || ! $success) {
            throw new RuntimeException('Resultado no confirmado por Overleaf.');
        }
    }
}
