<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_only_an_explicit_admin_role_is_privileged(): void
    {
        $account = new User;
        $this->assertFalse($account->isAdmin());
        $account->role = 'user';
        $this->assertFalse($account->isAdmin());
        $account->role = 'admin';
        $this->assertTrue($account->isAdmin());
    }
}
