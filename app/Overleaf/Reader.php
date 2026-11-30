<?php

namespace App\Overleaf;

interface Reader
{
    public function find(string $collection, array $filter = [], array $options = []): array;

    public function one(string $collection, array $filter, array $options = []): ?array;

    public function count(string $collection, array $filter = []): int;

    public function aggregate(string $collection, array $pipeline): array;
}
