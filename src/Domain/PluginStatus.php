<?php

namespace CbHub\Domain;

/** One row of the hub's plugin list. */
final class PluginStatus
{
    public function __construct(
        public readonly CatalogEntry $entry,
        public readonly ?string $installedVersion,
        public readonly bool $active,
        public readonly ?string $latest,
        public readonly ?string $error,
    ) {
    }

    public function installed(): bool
    {
        return $this->installedVersion !== null;
    }

    public function updateAvailable(): bool
    {
        return $this->installed() && $this->latest !== null && Version::isNewer($this->latest, $this->installedVersion);
    }

    public function canInstall(): bool
    {
        return !$this->installed() && $this->latest !== null;
    }
}
