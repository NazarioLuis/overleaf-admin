<?php

namespace App\Overleaf;

use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\Regex;
use MongoDB\BSON\UTCDateTime;

final class Catalog
{
    public const USER_FIELDS = ['_id' => 1, 'email' => 1, 'first_name' => 1, 'last_name' => 1, 'isAdmin' => 1, 'holdingAccount' => 1, 'suspended' => 1, 'signUpDate' => 1, 'lastLoggedIn' => 1, 'lastActive' => 1, 'role' => 1];

    public const PROJECT_FIELDS = ['_id' => 1, 'name' => 1, 'owner_ref' => 1, 'lastUpdated' => 1, 'lastOpened' => 1, 'collaberator_refs' => 1, 'readOnly_refs' => 1, 'reviewer_refs' => 1, 'tokenAccessReadAndWrite_refs' => 1, 'tokenAccessReadOnly_refs' => 1, 'active' => 1, 'trashed' => 1];

    public const MEMBERS = ['collaberator_refs' => 'Edición', 'readOnly_refs' => 'Lectura', 'reviewer_refs' => 'Revisión', 'tokenAccessReadAndWrite_refs' => 'Edición mediante enlace', 'tokenAccessReadOnly_refs' => 'Lectura mediante enlace'];

    public function __construct(private Reader $db) {}

    public static function date(mixed $value): string
    {
        return $value instanceof UTCDateTime
            ? CarbonImmutable::instance($value->toDateTime())->setTimezone(config('app.timezone'))->format('d/m/Y H:i') : 'No disponible';
    }

    public static function trashInfo(array $project, ?string $userId = null): array
    {
        if (! isset($project['trashed']) || ! is_array($project['trashed'])) {
            return ['known' => false, 'owner' => null, 'user' => null, 'count' => 0];
        }
        $ids = array_unique(array_map('strval', $project['trashed']));

        return ['known' => true,
            'owner' => isset($project['owner_ref']) ? in_array((string) $project['owner_ref'], $ids, true) : null,
            'user' => $userId !== null ? in_array($userId, $ids, true) : null,
            'count' => count($ids)];
    }

    public function userFilter(array $filters): array
    {
        $filter = [];
        if ($search = trim($filters['search'] ?? '')) {
            $pattern = new Regex(preg_quote(mb_substr($search, 0, 120)), 'i');
            $filter['$or'] = [['first_name' => $pattern], ['last_name' => $pattern], ['email' => $pattern]];
        }
        if (in_array($filters['role'] ?? '', ['admin', 'user'], true)) {
            $filter['isAdmin'] = $filters['role'] === 'admin' ? true : ['$ne' => true];
        }
        if (($filters['state'] ?? '') === 'holding') {
            $filter['holdingAccount'] = true;
        } elseif (($filters['state'] ?? '') === 'regular') {
            $filter['holdingAccount'] = ['$ne' => true];
            $filter['suspended'] = ['$ne' => true];
        } elseif (($filters['state'] ?? '') === 'suspended') {
            $filter['suspended'] = true;
        }
        foreach (['from' => '$gte', 'until' => '$lt'] as $field => $operator) {
            if (! empty($filters[$field])) {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $filters[$field], config('app.timezone'));
                $filter['signUpDate'][$operator] = new UTCDateTime($field === 'until' ? $date->addDay() : $date);
            }
        }

        return $filter;
    }

    public function users(array $filters, int $page = 1): LengthAwarePaginator
    {
        [$collection, $filter, $projection] = $this->userQuery($filters);
        $sortField = $collection === 'users' ? 'signUpDate' : 'deleterData.deletedAt';
        $items = $this->db->find($collection, $filter, ['projection' => $projection, 'sort' => [$sortField => -1, '_id' => -1], 'skip' => (max(1, $page) - 1) * 25, 'limit' => 25]);
        if ($collection === 'deletedUsers') {
            $items = array_map($this->deletedUser(...), $items);
        }

        return new LengthAwarePaginator($items, $this->db->count($collection, $filter), 25, $page);
    }

    private function userQuery(array $filters): array
    {
        $filter = $this->userFilter($filters);
        if (($filters['state'] ?? '') !== 'deleted') {
            return ['users', $filter, self::USER_FIELDS];
        }
        $prefix = function (array $query) use (&$prefix): array {
            $result = [];
            foreach ($query as $key => $value) {
                $result[str_starts_with($key, '$') ? $key : 'user.'.$key] = str_starts_with($key, '$') ? array_map($prefix, $value) : $value;
            }

            return $result;
        };
        $projection = ['_id' => 1, 'deleterData.deletedUserId' => 1, 'deleterData.deletedAt' => 1];
        foreach (self::USER_FIELDS as $field => $include) {
            $projection['user.'.$field] = $include;
        }

        return ['deletedUsers', $prefix($filter), $projection];
    }

    private function deletedUser(array $document): array
    {
        return array_merge($document['user'] ?? [], ['_id' => $document['deleterData']['deletedUserId'] ?? $document['_id'], '_deleted' => true, 'deletedAt' => $document['deleterData']['deletedAt'] ?? null]);
    }

    public function exportUsers(array $filters): \Generator
    {
        [$collection, $filter, $projection] = $this->userQuery($filters);
        $last = null;
        do {
            $batchFilter = $last ? ['$and' => [$filter, ['_id' => ['$gt' => $last]]]] : $filter;
            $batch = $this->db->find($collection, $batchFilter, ['projection' => $projection, 'sort' => ['_id' => 1], 'limit' => 500]);
            foreach ($batch as $user) {
                $last = $user['_id'];
                yield $collection === 'deletedUsers' ? $this->deletedUser($user) : $user;
            }
        } while (count($batch) === 500);
    }

    public function user(string $id): ?array
    {
        return $this->db->one('users', ['_id' => new ObjectId($id)], ['projection' => self::USER_FIELDS]);
    }

    public function relations(array $user, int $page = 1): array
    {
        $id = $user['_id'];
        $membership = [['owner_ref' => $id]];
        foreach (self::MEMBERS as $field => $label) {
            $membership[] = [$field => $id];
        }
        $filter = ['$or' => $membership];
        $projects = $this->db->find('projects', $filter, ['projection' => self::PROJECT_FIELDS, 'sort' => ['_id' => 1], 'skip' => (max(1, $page) - 1) * 25, 'limit' => 25]);
        $invitations = $this->db->find('projectInvites', ['$or' => [['email' => $user['email']], ['sendingUserId' => $id]], 'expires' => ['$gt' => new UTCDateTime(now())]], ['projection' => ['projectId' => 1, 'email' => 1, 'sendingUserId' => 1, 'privileges' => 1, 'expires' => 1], 'collation' => ['locale' => 'en', 'strength' => 2], 'limit' => 100]);
        $audit = $this->db->find('userAuditLogEntries', ['userId' => $id], ['projection' => ['operation' => 1, 'initiatorId' => 1, 'timestamp' => 1, 'ipAddress' => 1], 'sort' => ['timestamp' => -1], 'limit' => 100]);

        return ['projects' => new LengthAwarePaginator($projects, $this->db->count('projects', $filter), 25, $page, ['path' => request()->url()]), 'invitations' => $invitations, 'audit' => $audit];
    }

    public function projectFilter(string $user, string $membership = 'owner'): array
    {
        $user = trim($user);
        if ($user === '') {
            return [];
        }
        if (preg_match('/^[a-f0-9]{24}$/iD', $user)) {
            $ids = [new ObjectId($user)];
        } else {
            $users = $this->db->find('users', $this->userFilter(['search' => $user]), ['projection' => ['_id' => 1], 'limit' => 51]);
            if (count($users) > 50) {
                throw ValidationException::withMessages(['user' => 'Coinciden más de 50 usuarios. Escribe un correo o nombre más específico.']);
            }
            $ids = array_column($users, '_id');
        }
        $owned = ['owner_ref' => ['$in' => $ids]];
        if ($membership === 'owner') {
            return $owned;
        }
        $shared = [];
        foreach (self::MEMBERS as $field => $label) {
            $shared[] = [$field => ['$in' => $ids]];
        }

        return ['$or' => $membership === 'all' ? [$owned, ...$shared] : $shared];
    }

    public function projects(int $page, array $filters = []): LengthAwarePaginator
    {
        $filter = $this->projectFilter($filters['user'] ?? '', $filters['membership'] ?? 'owner');

        return (new LengthAwarePaginator($this->db->find('projects', $filter, ['projection' => self::PROJECT_FIELDS, 'sort' => ['lastUpdated' => -1, '_id' => -1], 'limit' => 25, 'skip' => (max(1, $page) - 1) * 25]), $this->db->count('projects', $filter), 25, $page, ['path' => request()->url()]))->appends($filters);
    }

    public static function permissions(array $project, string $userId): string
    {
        $roles = (string) ($project['owner_ref'] ?? '') === $userId ? ['Propietario'] : [];
        foreach (self::MEMBERS as $field => $label) {
            if (in_array($userId, array_map('strval', $project[$field] ?? []), true)) {
                $roles[] = $label;
            }
        }

        return implode(', ', $roles);
    }

    public function dashboard(): array
    {
        $since = new UTCDateTime(now()->subDays(30));
        $cards = [];
        foreach (['Usuarios activos' => ['users', ['holdingAccount' => ['$ne' => true], 'suspended' => ['$ne' => true]]], 'Administradores' => ['users', ['isAdmin' => true]], 'Usuarios eliminados' => ['deletedUsers', []], 'Proyectos presentes' => ['projects', []], 'Proyectos eliminados' => ['deletedProjects', []], 'Invitaciones vigentes' => ['projectInvites', ['expires' => ['$gt' => new UTCDateTime(now())]]], 'Registros en 30 días' => ['users', ['signUpDate' => ['$gte' => $since]]], 'Actividad en 30 días' => ['users', ['lastActive' => ['$gte' => $since]]]] as $label => [$collection, $filter]) {
            $cards[$label] = $this->db->count($collection, $filter);
        }
        $monthly = $this->db->aggregate('users', [
            ['$match' => ['signUpDate' => ['$type' => 'date', '$gte' => new UTCDateTime(now()->startOfMonth()->subMonths(11))]]],
            ['$group' => ['_id' => ['$dateToString' => ['format' => '%Y-%m', 'date' => '$signUpDate', 'timezone' => config('app.timezone')]], 'total' => ['$sum' => 1]]], ['$sort' => ['_id' => 1]],
        ]);
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i)->format('Y-m');
            $months[$month] = 0;
        }
        foreach ($monthly as $row) {
            $months[$row['_id']] = $row['total'];
        }
        $owners = $this->db->aggregate('projects', [
            ['$group' => ['_id' => '$owner_ref', 'total' => ['$sum' => 1]]], ['$sort' => ['total' => -1]], ['$limit' => 10],
            ['$lookup' => ['from' => 'users', 'localField' => '_id', 'foreignField' => '_id', 'as' => 'owner', 'pipeline' => [['$project' => ['email' => 1, 'first_name' => 1]]]]],
        ]);
        $sets = [];
        foreach (array_keys(self::MEMBERS) as $field) {
            $sets[] = ['$ifNull' => ['$'.$field, []]];
        }
        $collaborators = $this->db->aggregate('projects', [
            ['$project' => ['name' => 1, 'total' => ['$size' => ['$setUnion' => $sets]]]], ['$sort' => ['total' => -1]], ['$limit' => 10],
        ]);

        return compact('cards', 'months', 'owners', 'collaborators') + [
            'recentUsers' => $this->db->find('users', ['signUpDate' => ['$gte' => $since]], ['projection' => self::USER_FIELDS, 'sort' => ['signUpDate' => -1], 'limit' => 10]),
            'recentActivity' => $this->db->find('users', ['lastActive' => ['$gte' => $since]], ['projection' => self::USER_FIELDS, 'sort' => ['lastActive' => -1], 'limit' => 10]),
            'recentProjects' => $this->db->find('projects', ['lastUpdated' => ['$gte' => $since]], ['projection' => ['name' => 1, 'lastUpdated' => 1], 'sort' => ['lastUpdated' => -1], 'limit' => 10]),
        ];
    }
}
