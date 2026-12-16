<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Tag;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class TagTest extends TestCase
{
    public function testId(): void
    {
        $tag = new Tag();
        $this->assertNull($tag->getId());

        $reflection = new ReflectionClass($tag);
        $this->assertFalse($reflection->hasMethod('setId'));
    }

    public function testCreatedAt(): void
    {
        $tag = new Tag();
        $this->assertNull($tag->getCreatedAt());

        $createdAt = new DateTimeImmutable();
        $tag->setCreatedAt($createdAt);
        $this->assertEquals($createdAt, $tag->getCreatedAt());
    }
}
