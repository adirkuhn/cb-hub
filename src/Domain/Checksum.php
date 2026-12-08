<?php

namespace CbHub\Domain;

final class Checksum
{
    public static function matches(string $file, string $sha256): bool
    {
        return is_file($file) && hash_equals($sha256, (string) hash_file('sha256', $file));
    }
}
