<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\User;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class UserTest extends TestCase
{
    public function testId(): void
    {
        $user = new User();
        $this->assertNull($user->getId());

        $reflection = new ReflectionClass($user);
        $this->assertFalse($reflection->hasMethod('setId'));
    }

    public function testRoles(): void
    {
        $user = new User();
        $roleUser = 'ROLE_USER';
        $this->assertEquals([$roleUser], $user->getRoles());

        $roles = ['ROLE_ADMIN'];
        $user->setRoles($roles);
        $this->assertEquals([...$roles, $roleUser], $user->getRoles());
    }

    public function testCreatedAt(): void
    {
        $user = new User();
        $this->assertNull($user->getCreatedAt());

        $createdAt = new DateTimeImmutable();
        $user->setCreatedAt($createdAt);
        $this->assertEquals($createdAt, $user->getCreatedAt());
    }

    public function testUpdatedAt(): void
    {
        $user = new User();
        $this->assertNull($user->getUpdatedAt());

        $updatedAt = new DateTimeImmutable();
        $user->setUpdatedAt($updatedAt);
        $this->assertEquals($updatedAt, $user->getUpdatedAt());
    }
}
