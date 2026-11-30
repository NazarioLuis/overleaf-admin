<?php

namespace App\Overleaf;

use Illuminate\Support\Facades\DB;
use MongoDB\Collection;

final class MongoReader implements Reader
{
    private const COLLECTIONS = ['users', 'projects', 'deletedUsers', 'deletedProjects', 'projectInvites', 'userAuditLogEntries', 'projectAuditLogEntries'];

    private function collection(string $name): Collection
    {
        if (! in_array($name, self::COLLECTIONS, true)) {
            throw new \InvalidArgumentException('Colección no autorizada.');
        }

        return DB::connection('overleaf')->getDatabase()->selectCollection($name);
    }

    public function find(string $collection, array $filter = [], array $options = []): array
    {
        return $this->collection($collection)->find($filter, $options + [
            'maxTimeMS' => 10000, 'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
        ])->toArray();
    }

    public function one(string $collection, array $filter, array $options = []): ?array
    {
        return $this->find($collection, $filter, ['limit' => 1] + $options)[0] ?? null;
    }

    public function count(string $collection, array $filter = []): int
    {
        return $this->collection($collection)->countDocuments($filter, ['maxTimeMS' => 10000]);
    }

    public function aggregate(string $collection, array $pipeline): array
    {
        // No output stages: this boundary intentionally has no write methods.
        foreach ($pipeline as $stage) {
            if (isset($stage['$out']) || isset($stage['$merge'])) {
                throw new \InvalidArgumentException('Escritura MongoDB deshabilitada.');
            }
        }

        return $this->collection($collection)->aggregate($pipeline, [
            'maxTimeMS' => 10000, 'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
        ])->toArray();
    }
}
