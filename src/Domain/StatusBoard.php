<?php

namespace CbHub\Domain;

/** Builds the hub's plugin list from what WordPress and GitHub report. */
final class StatusBoard
{
    public function __construct(private readonly Catalog $catalog)
    {
    }

    /**
     * @param array<string,string> $installed plugin file => installed version
     * @param string[] $active active plugin files
     * @param array<string,string> $latest slug => latest version (GitHub or WordPress.org)
     * @param array<string,string> $errors slug => last error
     * @return PluginStatus[]
     */
    public function rows(array $installed, array $active, array $latest, array $errors): array
    {
        return array_map(
            static fn(CatalogEntry $entry) => new PluginStatus(
                $entry,
                $installed[$entry->file] ?? null,
                in_array($entry->file, $active, true),
                $latest[$entry->slug] ?? null,
                $errors[$entry->slug] ?? null,
            ),
            $this->catalog->entries()
        );
    }
}
