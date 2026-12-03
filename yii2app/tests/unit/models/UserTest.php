<?php

namespace tests\unit\models;

use app\models\User;

class UserTest extends \Codeception\Test\Unit
{
    public function testFindUserById()
    {
        $user = User::findIdentity(1);
        $this->assertNotNull($user);
        $this->assertEquals('admin', $user->username);

        $this->assertNull(User::findIdentity(999));
    }

    public function testFindUserByAccessToken()
    {
        $user = User::findIdentityByAccessToken('token-admin-1234567890');
        $this->assertNotNull($user);
        $this->assertEquals('admin', $user->username);

        $this->assertNull(User::findIdentityByAccessToken('non-existing'));
    }

    public function testFindUserByUsername()
    {
        $this->assertNotNull(User::findByUsername('admin'));
        $this->assertNull(User::findByUsername('not-admin'));
    }

    /**
     * @depends testFindUserByUsername
     */
    public function testValidateUser()
    {
        $user = User::findByUsername('admin');
        $this->assertNotNull($user);
        $this->assertTrue($user->validateAuthKey('fU9xM82yZ_N5K0a9G1r3mB4qW6eT7yUi'));
        $this->assertFalse($user->validateAuthKey('invalid-auth-key'));

        $this->assertTrue($user->validatePassword('admin'));
        $this->assertFalse($user->validatePassword('123456'));
    }

}
