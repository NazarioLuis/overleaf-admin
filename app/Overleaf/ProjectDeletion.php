<?php

namespace App\Overleaf;

final class ProjectDeletion
{
    public function enabled(): bool
    {
        return config('overleaf.read_only') === false && app(AdminPolicy::class)->configured();
    }

    public function delete(string $projectId, string $actorId, string $ownerId, string $name): void
    {
        app(UserAdministration::class)->deleteProject($actorId, $projectId, $ownerId, $name, (string) request()->ip());
    }
}
