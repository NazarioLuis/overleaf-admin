<?php

namespace App\Overleaf;

final class AdminPolicy
{
    public function configured(): bool
    {
        return config('overleaf.auth_verified') === true
            && (string) config('overleaf.version') !== ''
            && config('overleaf.version') === config('overleaf.reviewed_version');
    }

    public function allows(array $user): bool
    {
        if (! $this->configured() || ($user['isAdmin'] ?? null) !== true) {
            return false;
        }
        // Conservative: refuse MFA enrollment, external identities and managed accounts.
        foreach (['holdingAccount', 'must_reconfirm', 'suspended'] as $field) {
            if (! empty($user[$field])) {
                return false;
            }
        }
        foreach (['twoFactorAuthentication', 'samlIdentifiers', 'thirdPartyIdentifiers', 'adminRoles'] as $field) {
            if (! empty($user[$field])) {
                return false;
            }
        }

        return empty($user['enrollment']['sso']) && empty($user['enrollment']['managedBy']);
    }

    public function passwordMatches(string $password, string $hash): bool
    {
        // Overleaf uses bcrypt; PHP accepts Node's $2a$ and $2b$ hashes.
        // Reject control characters and long inputs rather than transforming credentials.
        return strlen($password) <= 72 && strlen($password) > 0
            && ! preg_match('/[\x00-\x1F\x7F]/', $password)
            && preg_match('/^\$2[aby]\$(0[4-9]|[12][0-9]|3[01])\$[.\/A-Za-z0-9]{53}$/D', $hash)
            && password_verify($password, $hash);
    }
}
