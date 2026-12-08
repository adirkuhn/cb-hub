<?php

namespace CbHub\Domain;

/** A validated GitHub release of a catalog plugin. */
final class Release
{
    public function __construct(
        public readonly string $slug,
        public readonly string $version,
        public readonly string $packageUrl,
        public readonly string $sha256,
        public readonly ?string $requiresPhp,
        public readonly ?string $requiresWp,
        public readonly string $htmlUrl,
    ) {
    }

    /** @return array<string,string|null> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): ?self
    {
        foreach (['slug', 'version', 'packageUrl', 'sha256', 'htmlUrl'] as $key) {
            if (!is_string($data[$key] ?? null)) {
                return null;
            }
        }
        return new self(
            $data['slug'],
            $data['version'],
            $data['packageUrl'],
            $data['sha256'],
            is_string($data['requiresPhp'] ?? null) ? $data['requiresPhp'] : null,
            is_string($data['requiresWp'] ?? null) ? $data['requiresWp'] : null,
            $data['htmlUrl'],
        );
    }
}
