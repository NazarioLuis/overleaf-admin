<?php

namespace App\Auth;

use Illuminate\Contracts\Auth\Authenticatable;

final class OverleafAdmin implements Authenticatable
{
    public function __construct(public readonly string $id, public readonly string $email, public readonly string $name) {}

    public function getAuthIdentifierName()
    {
        return 'id';
    }

    public function getAuthIdentifier()
    {
        return $this->id;
    }

    public function getAuthPasswordName()
    {
        return 'hashedPassword';
    }

    public function getAuthPassword()
    {
        return '';
    }

    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value) {}

    public function getRememberTokenName()
    {
        return '';
    }
}
