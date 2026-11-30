<?php

namespace App\Auth;

use App\Overleaf\AdminPolicy;
use App\Overleaf\Reader;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use MongoDB\BSON\ObjectId;

final class OverleafUserProvider implements UserProvider
{
    private const ACCESS_FIELDS = ['_id' => 1, 'email' => 1, 'first_name' => 1, 'isAdmin' => 1, 'holdingAccount' => 1, 'must_reconfirm' => 1, 'suspended' => 1, 'twoFactorAuthentication' => 1, 'samlIdentifiers' => 1, 'thirdPartyIdentifiers' => 1, 'adminRoles' => 1, 'enrollment' => 1];

    public function __construct(private Reader $reader, private AdminPolicy $policy) {}

    private function admin(?array $document): ?OverleafAdmin
    {
        if (! $document || ! $this->policy->allows($document)) {
            return null;
        }
        if ($this->reader->one('deletedUsers', ['deleterData.deletedUserId' => $document['_id']], ['projection' => ['_id' => 1]])) {
            return null;
        }

        return new OverleafAdmin((string) $document['_id'], $document['email'], $document['first_name'] ?? 'Administrador');
    }

    public function retrieveById($identifier)
    {
        if (! $this->policy->configured() || ! preg_match('/^[a-f0-9]{24}$/iD', (string) $identifier)) {
            return null;
        }

        return $this->admin($this->reader->one('users', ['_id' => new ObjectId($identifier)], ['projection' => self::ACCESS_FIELDS]));
    }

    public function retrieveByCredentials(array $credentials)
    {
        if (! $this->policy->configured() || empty($credentials['email'])) {
            return null;
        }

        return $this->admin($this->reader->one('users', ['email' => mb_strtolower(trim($credentials['email']))], [
            'collation' => ['locale' => 'en', 'strength' => 2], 'projection' => self::ACCESS_FIELDS,
        ]));
    }

    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        $document = $this->reader->one('users', ['_id' => new ObjectId($user->getAuthIdentifier())], ['projection' => self::ACCESS_FIELDS + ['hashedPassword' => 1]]);

        return $this->admin($document) !== null
            && $this->policy->passwordMatches($credentials['password'] ?? '', $document['hashedPassword'] ?? '');
    }

    public function retrieveByToken($identifier, $token)
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token) {}

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false) {}
}
