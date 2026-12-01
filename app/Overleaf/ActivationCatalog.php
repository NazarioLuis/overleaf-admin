<?php

namespace App\Overleaf;

use Illuminate\Pagination\LengthAwarePaginator;
use MongoDB\BSON\Regex;
use MongoDB\BSON\UTCDateTime;

final class ActivationCatalog
{
    public const LABELS = ['pending' => 'Sin uso registrado · vigente', 'expired' => 'Sin uso registrado · caducado', 'blocked' => 'Sin uso registrado · límite de consultas', 'consumed' => 'Usado o invalidado', 'unknown' => 'Sin información del enlace'];

    public function __construct(private Reader $db) {}

    public function users(array $filters): LengthAwarePaginator
    {
        $match = [];
        if ($search = trim($filters['search'] ?? '')) {
            $pattern = new Regex(preg_quote($search), 'i');
            $match['$or'] = [['email' => $pattern], ['first_name' => $pattern], ['last_name' => $pattern]];
        }
        $pipeline = [
            // An empty PHP array encodes as a BSON array; $match requires a document.
            ['$match' => (object) $match],
            ['$project' => ['email' => 1, 'first_name' => 1, 'last_name' => 1, 'lastLoggedIn' => 1, 'loginCount' => 1, 'suspended' => 1, 'holdingAccount' => 1]],
            ['$lookup' => ['from' => 'tokens', 'let' => ['userId' => ['$toString' => '$_id'], 'email' => '$email'], 'pipeline' => [
                ['$match' => ['use' => 'password', '$expr' => ['$and' => [['$eq' => ['$data.user_id', '$$userId']], ['$eq' => ['$data.email', '$$email']]]]]],
                ['$sort' => ['createdAt' => -1, '_id' => -1]], ['$limit' => 1],
                ['$project' => ['_id' => 0, 'createdAt' => 1, 'expiresAt' => 1, 'usedAt' => 1, 'peekCount' => 1]],
            ], 'as' => '_links']],
            ['$set' => ['_activation' => ['$arrayElemAt' => ['$_links', 0]]]],
            ['$set' => ['_activation_state' => ['$switch' => ['branches' => [
                ['case' => ['$eq' => [['$type' => '$_activation'], 'missing']], 'then' => 'unknown'],
                ['case' => ['$ne' => [['$type' => '$_activation.usedAt'], 'missing']], 'then' => 'consumed'],
                ['case' => ['$ne' => [['$type' => '$_activation.expiresAt'], 'date']], 'then' => 'unknown'],
                ['case' => ['$lte' => ['$_activation.expiresAt', new UTCDateTime(now())]], 'then' => 'expired'],
                ['case' => ['$gte' => [['$ifNull' => ['$_activation.peekCount', 0]], 4]], 'then' => 'blocked'],
            ], 'default' => 'pending']]]],
        ];
        $state = $filters['activation'] ?? '';
        if ($state !== '') {
            $pipeline[] = ['$match' => ['_activation_state' => $state === 'unused' ? ['$in' => ['pending', 'expired', 'blocked']] : $state]];
        }
        $page = (int) ($filters['page'] ?? 1);
        $pipeline[] = ['$facet' => [
            'items' => [['$sort' => ['email' => 1, '_id' => 1]], ['$skip' => ($page - 1) * 25], ['$limit' => 25], ['$project' => ['_links' => 0]]],
            'total' => [['$count' => 'count']],
        ]];
        $result = $this->db->aggregate('users', $pipeline)[0] ?? [];

        return (new LengthAwarePaginator($result['items'] ?? [], $result['total'][0]['count'] ?? 0, 25, $page, ['path' => request()->url()]))->appends($filters);
    }
}
