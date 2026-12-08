<?php

namespace CbHub\Infrastructure;

use CbHub\Domain\Catalog;
use CbHub\Domain\InvalidRelease;
use CbHub\Domain\Release;
use CbHub\Domain\ReleaseParser;

/**
 * Latest release of every catalog plugin that updates from GitHub, cached for
 * six hours in a site transient. Errors are kept per plugin and logged.
 */
final class ReleaseStore
{
    private const CACHE = 'cb_hub_releases';
    private const TTL = 6 * HOUR_IN_SECONDS;

    public function __construct(
        private readonly Catalog $catalog,
        private readonly GitHubClient $github,
    ) {
    }

    /** @return array{checked_at:int, releases:array<string,Release>, errors:array<string,string>} */
    public function get(): array
    {
        $cached = get_site_transient(self::CACHE);
        if (!is_array($cached) || !isset($cached['checked_at'], $cached['releases'], $cached['errors'])) {
            return $this->refresh();
        }
        $releases = [];
        foreach ((array) $cached['releases'] as $slug => $data) {
            $release = is_array($data) ? Release::fromArray($data) : null;
            if ($release !== null) {
                $releases[$slug] = $release;
            }
        }
        return ['checked_at' => (int) $cached['checked_at'], 'releases' => $releases, 'errors' => (array) $cached['errors']];
    }

    /** @return array{checked_at:int, releases:array<string,Release>, errors:array<string,string>} */
    public function refresh(): array
    {
        $releases = [];
        $errors = [];
        foreach ($this->catalog->entries() as $entry) {
            if (!$entry->updatesFromGitHub()) {
                continue;
            }
            try {
                $parser = new ReleaseParser($entry);
                $latest = $this->github->latestRelease((string) $entry->repo);
                $releases[$entry->slug] = $parser->release($latest, $this->github->jsonAsset($parser->manifestUrl($latest)));
            } catch (GitHubError|InvalidRelease $e) {
                $errors[$entry->slug] = $e->getMessage();
                error_log(sprintf('[cb-hub] %s: %s', $entry->slug, $e->getMessage()));
            }
        }

        set_site_transient(self::CACHE, [
            'checked_at' => time(),
            'releases' => array_map(static fn(Release $r) => $r->toArray(), $releases),
            'errors' => $errors,
        ], self::TTL);

        return ['checked_at' => time(), 'releases' => $releases, 'errors' => $errors];
    }

    public function findByPackage(string $url): ?Release
    {
        foreach ($this->get()['releases'] as $release) {
            if ($release->packageUrl === $url) {
                return $release;
            }
        }
        return null;
    }
}
