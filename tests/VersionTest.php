<?php

namespace CbHub\Tests;

use CbHub\Domain\Version;
use PHPUnit\Framework\TestCase;

final class VersionTest extends TestCase
{
    public function testParsesTagsWithOrWithoutV(): void
    {
        self::assertSame('1.2.3', Version::fromTag('v1.2.3'));
        self::assertSame('0.1.0', Version::fromTag('0.1.0'));
        self::assertSame('2.0.0-beta.1', Version::fromTag('v2.0.0-beta.1'));
    }

    public function testRejectsInvalidTags(): void
    {
        foreach (['', 'latest', 'v', '1..2', 'v1.2.3 ', '1.2.3/evil'] as $tag) {
            self::assertNull(Version::fromTag($tag), $tag);
        }
    }

    public function testComparesNumerically(): void
    {
        self::assertTrue(Version::isNewer('1.10.0', '1.9.9'));
        self::assertFalse(Version::isNewer('1.2.0', '1.2.0'));
        self::assertFalse(Version::isNewer('1.2.0', '1.3.0'));
    }
}
