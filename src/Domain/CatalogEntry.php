<?php

namespace CbHub\Domain;

/**
 * One of the shop's own plugins.
 *
 * $repo is "owner/name" on GitHub; null for a plugin that WordPress.org updates.
 * $menuSlug is the ?page= slug of the plugin's main admin page, if it has one.
 */
final class CatalogEntry
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $file,
        public readonly ?string $repo,
        public readonly ?string $menuSlug,
        public readonly string $description,
    ) {
    }

    public function updatesFromGitHub(): bool
    {
        return $this->repo !== null;
    }
}
