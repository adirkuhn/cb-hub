<?php

namespace CbHub\Domain;

/**
 * Validates GitHub's "latest release" response and the release's cb-hub.json
 * manifest against the contract in openapi.yaml, and turns them into a Release.
 *
 * Asset URLs must point to this entry's own repository on api.github.com, so a
 * tampered response cannot make the hub download from anywhere else.
 */
final class ReleaseParser
{
    public const MANIFEST = 'cb-hub.json';
    private const SHA256 = '/^[a-f0-9]{64}$/';

    public function __construct(private readonly CatalogEntry $entry)
    {
    }

    /** @param array<string,mixed> $release */
    public function manifestUrl(array $release): string
    {
        return $this->asset($this->assets($release), self::MANIFEST);
    }

    /**
     * @param array<string,mixed> $release GitHub GET /repos/{owner}/{repo}/releases/latest
     * @param array<string,mixed> $manifest the cb-hub.json asset
     */
    public function release(array $release, array $manifest): Release
    {
        if (($release['draft'] ?? null) !== false || ($release['prerelease'] ?? null) !== false) {
            throw new InvalidRelease('The latest release is a draft or prerelease.');
        }
        $version = is_string($release['tag_name'] ?? null) ? Version::fromTag($release['tag_name']) : null;
        if ($version === null) {
            throw new InvalidRelease('The release tag is not a version.');
        }
        $htmlUrl = $release['html_url'] ?? null;
        if (!is_string($htmlUrl) || !str_starts_with($htmlUrl, 'https://github.com/' . $this->entry->repo . '/')) {
            throw new InvalidRelease('The release page is not on this repository.');
        }
        $assets = $this->assets($release);

        if (($manifest['slug'] ?? null) !== $this->entry->slug) {
            throw new InvalidRelease('The manifest is for another plugin.');
        }
        if (($manifest['version'] ?? null) !== $version) {
            throw new InvalidRelease('The manifest version differs from the release tag.');
        }
        $package = $manifest['package'] ?? null;
        if (!is_string($package) || $package === self::MANIFEST) {
            throw new InvalidRelease('The manifest names no package.');
        }
        $sha256 = $manifest['sha256'] ?? null;
        if (!is_string($sha256) || preg_match(self::SHA256, $sha256) !== 1) {
            throw new InvalidRelease('The manifest sha256 is not a lowercase SHA-256.');
        }

        return new Release(
            slug: $this->entry->slug,
            version: $version,
            packageUrl: $this->asset($assets, $package),
            sha256: $sha256,
            requiresPhp: $this->requirement($manifest, 'requires_php'),
            requiresWp: $this->requirement($manifest, 'requires_wp'),
            htmlUrl: $htmlUrl,
        );
    }

    /**
     * @param array<string,mixed> $release
     * @return array<string,string> asset name => API URL
     */
    private function assets(array $release): array
    {
        if (!is_array($release['assets'] ?? null)) {
            throw new InvalidRelease('The release has no asset list.');
        }
        $prefix = 'https://api.github.com/repos/' . $this->entry->repo . '/releases/assets/';
        $assets = [];
        foreach ($release['assets'] as $asset) {
            $name = is_array($asset) ? ($asset['name'] ?? null) : null;
            $url = is_array($asset) ? ($asset['url'] ?? null) : null;
            if (!is_string($name) || !is_string($url) || !preg_match('/^\d+$/', substr($url, strlen($prefix))) || !str_starts_with($url, $prefix)) {
                throw new InvalidRelease('A release asset is not on this repository.');
            }
            $assets[$name] = $url;
        }
        return $assets;
    }

    /** @param array<string,string> $assets */
    private function asset(array $assets, string $name): string
    {
        if (!isset($assets[$name])) {
            throw new InvalidRelease(sprintf('The release has no %s asset.', $name));
        }
        return $assets[$name];
    }

    /** @param array<string,mixed> $manifest */
    private function requirement(array $manifest, string $key): ?string
    {
        if (!array_key_exists($key, $manifest) || $manifest[$key] === null) {
            return null;
        }
        if (!Version::isValid($manifest[$key])) {
            throw new InvalidRelease(sprintf('The manifest %s is not a version.', $key));
        }
        return $manifest[$key];
    }
}
