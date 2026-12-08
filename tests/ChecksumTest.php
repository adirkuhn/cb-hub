<?php

namespace CbHub\Tests;

use CbHub\Domain\Checksum;
use PHPUnit\Framework\TestCase;

final class ChecksumTest extends TestCase
{
    public function testMatchesTheFileHash(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'cbhub');
        file_put_contents($file, 'zip bytes');
        try {
            self::assertTrue(Checksum::matches($file, hash('sha256', 'zip bytes')));
            self::assertFalse(Checksum::matches($file, hash('sha256', 'other')));
            self::assertFalse(Checksum::matches($file . '.missing', hash('sha256', 'zip bytes')));
        } finally {
            unlink($file);
        }
    }
}
