<?php

namespace CbHub\WordPress;

use CbHub\Domain\Catalog;
use CbHub\Domain\Checksum;
use CbHub\Domain\UpdateOffers;
use CbHub\Infrastructure\GitHubClient;
use CbHub\Infrastructure\GitHubError;
use CbHub\Infrastructure\ReleaseStore;

/**
 * Plugs the GitHub releases into WordPress's own updater and installer, so
 * updates also show in Dashboard → Updates and use the core upgrade screens.
 */
final class UpdateHooks
{
    public function __construct(
        private readonly Catalog $catalog,
        private readonly ReleaseStore $releases,
        private readonly GitHubClient $github,
    ) {
    }

    public function register(): void
    {
        add_filter('pre_set_site_transient_update_plugins', [$this, 'offerUpdates']);
        add_filter('plugins_api', [$this, 'information'], 10, 3);
        add_filter('upgrader_pre_download', [$this, 'download'], 10, 2);
    }

    public function offerUpdates(mixed $transient): mixed
    {
        if (!is_object($transient)) {
            return $transient;
        }
        $installed = $this->installedVersions($transient);
        $offers = (new UpdateOffers($this->catalog))->build($installed, $this->releases->get()['releases']);

        foreach ($this->catalog->entries() as $entry) {
            if ($entry->updatesFromGitHub()) {
                unset($transient->response[$entry->file], $transient->no_update[$entry->file]);
            }
        }
        foreach ($offers['update'] as $file => $offer) {
            $transient->response[$file] = (object) $offer;
        }
        foreach ($offers['no_update'] as $file => $offer) {
            $transient->no_update[$file] = (object) $offer;
        }
        return $transient;
    }

    public function information(mixed $result, mixed $action, mixed $args): mixed
    {
        if ($action !== 'plugin_information' || !is_object($args) || !is_string($args->slug ?? null)) {
            return $result;
        }
        $info = (new UpdateOffers($this->catalog))->information($args->slug, $this->releases->get()['releases']);
        return $info === null ? $result : (object) $info;
    }

    /** Downloads a catalog package with the token and checks its SHA-256 before WordPress unpacks it. */
    public function download(mixed $reply, mixed $package): mixed
    {
        if ($reply !== false || !is_string($package)) {
            return $reply;
        }
        $release = $this->releases->findByPackage($package);
        if ($release === null) {
            return $reply;
        }
        try {
            $file = $this->github->downloadAsset($package);
        } catch (GitHubError $e) {
            return new \WP_Error('cb_hub_download', $e->getMessage());
        }
        if (!Checksum::matches($file, $release->sha256)) {
            wp_delete_file($file);
            return new \WP_Error('cb_hub_checksum', sprintf('The %s package does not match its SHA-256. Nothing was installed.', $release->slug));
        }
        return $file;
    }

    /** @return array<string,string> */
    private function installedVersions(object $transient): array
    {
        if (isset($transient->checked) && is_array($transient->checked) && $transient->checked !== []) {
            return array_map('strval', $transient->checked);
        }
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        return array_map(static fn(array $data) => (string) ($data['Version'] ?? ''), get_plugins());
    }
}
