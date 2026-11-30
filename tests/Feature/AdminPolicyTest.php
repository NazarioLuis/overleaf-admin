<?php

namespace Tests\Feature;

use App\Overleaf\AdminPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AdminPolicyTest extends TestCase
{
    public static function blockedAccounts(): array
    {
        return [['isAdmin', false], ['isAdmin', 'true'], ['holdingAccount', true], ['must_reconfirm', true], ['suspended', true], ['twoFactorAuthentication', ['enrolledAt' => 'date']], ['twoFactorAuthentication', ['secretEncrypted' => 'secret']], ['samlIdentifiers', ['identity']], ['thirdPartyIdentifiers', ['id']], ['enrollment', ['sso' => ['id']]], ['enrollment', ['managedBy' => 'id']], ['adminRoles', ['restricted-role']]];
    }

    #[DataProvider('blockedAccounts')]
    public function test_rejects_unsupported_or_inactive_accounts(string $field, mixed $value): void
    {
        config(['overleaf.auth_verified' => true, 'overleaf.version' => '6.3.4']);
        $this->assertFalse((new AdminPolicy)->allows(array_merge(['isAdmin' => true], [$field => $value])));
    }

    public function test_unreviewed_version_is_closed(): void
    {
        config(['overleaf.auth_verified' => true, 'overleaf.version' => 'unknown']);
        $this->assertFalse((new AdminPolicy)->allows(['isAdmin' => true]));
    }

    public function test_node_bcrypt_prefixes_are_compatible(): void
    {
        $hash = password_hash('test-password', PASSWORD_BCRYPT);
        foreach (['2a', '2b', '2y'] as $prefix) {
            $this->assertTrue((new AdminPolicy)->passwordMatches('test-password', '$'.$prefix.substr($hash, 3)));
        }
        $this->assertFalse((new AdminPolicy)->passwordMatches('incorrect', $hash));
        $this->assertFalse((new AdminPolicy)->passwordMatches(str_repeat('a', 73), $hash));
        $this->assertFalse((new AdminPolicy)->passwordMatches("bad\0input", $hash));
    }
}
