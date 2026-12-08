<?php

namespace CbHub\Domain;

/**
 * What WordPress's own updater and installer get for the catalog plugins:
 * entries for the update_plugins transient and the plugins_api answer.
 */
final class UpdateOffers
{
    public function __construct(private readonly Catalog $catalog)
    {
    }

    /**
     * @param array<string,string> $installed plugin file => installed version
     * @param array<string,Release> $releases slug => latest release
     * @return array{update: array<string,array<string,string|null>>, no_update: array<string,array<string,string|null>>}
     */
    public function build(array $installed, array $releases): array
    {
        $result = ['update' => [], 'no_update' => []];
        foreach ($this->catalog->entries() as $entry) {
            $release = $releases[$entry->slug] ?? null;
            if (!$entry->updatesFromGitHub() || $release === null || !isset($installed[$entry->file])) {
                continue;
            }
            $bucket = Version::isNewer($release->version, $installed[$entry->file]) ? 'update' : 'no_update';
            $result[$bucket][$entry->file] = [
                'id' => 'cb-hub/' . $entry->slug,
                'slug' => $entry->slug,
                'plugin' => $entry->file,
                'new_version' => $release->version,
                'url' => $release->htmlUrl,
                'package' => $release->packageUrl,
                'requires' => $release->requiresWp,
                'requires_php' => $release->requiresPhp,
            ];
        }
        return $result;
    }

    /**
     * plugins_api('plugin_information') answer, used by the core installer.
     *
     * @param array<string,Release> $releases
     * @return array<string,mixed>|null
     */
    public function information(string $slug, array $releases): ?array
    {
        $entry = $this->catalog->find($slug);
        $release = $releases[$slug] ?? null;
        if ($entry === null || !$entry->updatesFromGitHub() || $release === null) {
            return null;
        }
        return [
            'name' => $entry->name,
            'slug' => $entry->slug,
            'version' => $release->version,
            'download_link' => $release->packageUrl,
            'homepage' => $release->htmlUrl,
            'requires' => $release->requiresWp,
            'requires_php' => $release->requiresPhp,
            'sections' => [
                'description' => $entry->description,
                'changelog' => sprintf('<a href="%1$s">%1$s</a>', $release->htmlUrl),
            ],
        ];
    }
}
