<?php

namespace CbHub\WordPress;

use CbHub\Domain\Catalog;
use CbHub\Infrastructure\GitHubClient;
use CbHub\Infrastructure\ReleaseStore;

final class Plugin
{
    public static function boot(): void
    {
        $catalog = Catalog::default();
        $github = new GitHubClient(defined('CB_HUB_GITHUB_TOKEN') ? (string) CB_HUB_GITHUB_TOKEN : null);
        $releases = new ReleaseStore($catalog, $github);

        // Update checks run in wp-admin, cron and WP-CLI; front-end requests skip all of it.
        if (is_admin() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
            (new UpdateHooks($catalog, $releases, $github))->register();
        }
        if (is_admin()) {
            $page = new HubPage($catalog, $releases);
            $page->register();
            (new AdminMenu($catalog, $page))->register();
        }
    }
}
