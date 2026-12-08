<?php

namespace CbHub\WordPress;

use CbHub\Domain\Catalog;
use CbHub\Domain\PluginStatus;
use CbHub\Domain\StatusBoard;
use CbHub\Infrastructure\ReleaseStore;

/**
 * CB → Plugins: every own plugin with its installed and latest version.
 * Install, update and activate go through WordPress's own screens and nonces.
 */
final class HubPage
{
    private const REFRESH = 'cb_hub_refresh';

    public function __construct(private readonly Catalog $catalog, private readonly ReleaseStore $releases)
    {
    }

    public function register(): void
    {
        add_action('admin_post_' . self::REFRESH, [$this, 'refresh']);
    }

    public function refresh(): void
    {
        if (!current_user_can('update_plugins')) {
            wp_die(esc_html__('You may not check for plugin updates.', 'cb-hub'), 403);
        }
        check_admin_referer(self::REFRESH);
        $this->releases->refresh();
        delete_site_transient('update_plugins');
        wp_update_plugins();
        wp_safe_redirect(admin_url('admin.php?page=' . AdminMenu::SLUG . '&checked=1'));
        exit;
    }

    public function render(): void
    {
        if (!current_user_can(AdminMenu::CAPABILITY)) {
            return;
        }
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $store = $this->releases->get();
        $rows = (new StatusBoard($this->catalog))->rows(
            installed: array_map(static fn(array $p) => (string) $p['Version'], get_plugins()),
            active: (array) get_option('active_plugins', []),
            latest: $this->latestVersions($store['releases']),
            errors: $store['errors'],
        );

        echo '<div class="wrap"><h1>' . esc_html__('CB plugins', 'cb-hub') . '</h1>';
        if (isset($_GET['checked'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Checked GitHub for new releases.', 'cb-hub') . '</p></div>';
        }
        printf(
            '<p>%s %s · %s</p>',
            esc_html__('Last check:', 'cb-hub'),
            esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), $store['checked_at'])),
            defined('CB_HUB_GITHUB_TOKEN') && CB_HUB_GITHUB_TOKEN !== ''
                ? esc_html__('GitHub token: set', 'cb-hub')
                : esc_html__('GitHub token: not set (private repositories cannot be read)', 'cb-hub')
        );

        echo '<table class="widefat striped"><thead><tr>';
        foreach ([__('Plugin', 'cb-hub'), __('Installed', 'cb-hub'), __('Latest', 'cb-hub'), __('Status', 'cb-hub'), ''] as $heading) {
            echo '<th>' . esc_html($heading) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $this->row($row);
        }
        echo '</tbody></table>';

        if (current_user_can('update_plugins')) {
            printf(
                '<form method="post" action="%s" style="margin-top:1em"><input type="hidden" name="action" value="%s">%s<button class="button">%s</button></form>',
                esc_url(admin_url('admin-post.php')),
                esc_attr(self::REFRESH),
                wp_nonce_field(self::REFRESH, '_wpnonce', true, false),
                esc_html__('Check now', 'cb-hub')
            );
        }
        echo '</div>';
    }

    private function row(PluginStatus $row): void
    {
        $entry = $row->entry;
        $status = match (true) {
            !$row->installed() => __('Not installed', 'cb-hub'),
            $row->active => __('Active', 'cb-hub'),
            default => __('Inactive', 'cb-hub'),
        };
        echo '<tr><td><strong>' . esc_html($entry->name) . '</strong><br><small>' . esc_html($entry->description) . '</small>';
        if ($row->error !== null) {
            echo '<br><small style="color:#b32d2e">' . esc_html($row->error) . '</small>';
        }
        echo '</td><td>' . esc_html($row->installedVersion ?? '—') . '</td>';
        echo '<td>' . esc_html($row->latest ?? '—') . '</td>';
        echo '<td>' . esc_html($status) . '</td><td>';
        foreach ($this->actions($row) as $label => $url) {
            printf('<a class="button" href="%s">%s</a> ', esc_url($url), esc_html($label));
        }
        echo '</td></tr>';
    }

    /** @return array<string,string> label => URL of the core screen that does it */
    private function actions(PluginStatus $row): array
    {
        $entry = $row->entry;
        $actions = [];
        if ($row->canInstall() && $entry->updatesFromGitHub() && current_user_can('install_plugins')) {
            $actions[__('Install', 'cb-hub')] = wp_nonce_url(self_admin_url('update.php?action=install-plugin&plugin=' . rawurlencode($entry->slug)), 'install-plugin_' . $entry->slug);
        }
        if ($row->updateAvailable() && current_user_can('update_plugins')) {
            $actions[__('Update', 'cb-hub')] = wp_nonce_url(self_admin_url('update.php?action=upgrade-plugin&plugin=' . rawurlencode($entry->file)), 'upgrade-plugin_' . $entry->file);
        }
        if ($row->installed() && !$row->active && current_user_can('activate_plugins')) {
            $actions[__('Activate', 'cb-hub')] = wp_nonce_url(self_admin_url('plugins.php?action=activate&plugin=' . rawurlencode($entry->file)), 'activate-plugin_' . $entry->file);
        }
        if ($row->active && $entry->menuSlug !== null) {
            $actions[__('Open', 'cb-hub')] = admin_url('admin.php?page=' . $entry->menuSlug);
        }
        return $actions;
    }

    /**
     * GitHub releases, plus WordPress.org's answer for plugins it updates.
     *
     * @param array<string,\CbHub\Domain\Release> $releases
     * @return array<string,string>
     */
    private function latestVersions(array $releases): array
    {
        $latest = array_map(static fn($release) => $release->version, $releases);
        $updates = get_site_transient('update_plugins');
        foreach ($this->catalog->entries() as $entry) {
            if ($entry->updatesFromGitHub() || !is_object($updates)) {
                continue;
            }
            $offer = $updates->response[$entry->file] ?? $updates->no_update[$entry->file] ?? null;
            if (is_object($offer) && is_string($offer->new_version ?? null)) {
                $latest[$entry->slug] = $offer->new_version;
            }
        }
        return $latest;
    }
}
