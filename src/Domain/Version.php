<?php

namespace CbHub\Domain;

/** Plugin versions as release tags carry them ("v1.2.3" or "1.2.3"). */
final class Version
{
    private const PATTERN = '/^v?(\d+(?:\.\d+){0,3}(?:-[0-9A-Za-z.]+)?)$/';

    public static function fromTag(string $tag): ?string
    {
        return preg_match(self::PATTERN, $tag, $m) ? $m[1] : null;
    }

    public static function isValid(mixed $version): bool
    {
        return is_string($version) && preg_match(self::PATTERN, $version) === 1 && $version[0] !== 'v';
    }

    public static function isNewer(string $candidate, string $installed): bool
    {
        return version_compare($candidate, $installed, '>');
    }
}
