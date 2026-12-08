<?php

namespace CbHub\WordPress;

use CbHub\Domain\Catalog;
use CbHub\Domain\MenuLinks;

/** The "CB" menu: the hub's plugin list, then a link to each plugin's own admin page. */
final class AdminMenu
{
    public const SLUG = 'cb-hub';
    public const CAPABILITY = 'activate_plugins';

    public function __construct(private readonly Catalog $catalog, private readonly HubPage $page)
    {
    }

    public function register(): void
    {
        add_action('admin_menu', function (): void {
            add_menu_page('CB', 'CB', self::CAPABILITY, self::SLUG, [$this->page, 'render'], 'dashicons-screenoptions', 58);
            add_submenu_page(self::SLUG, __('CB plugins', 'cb-hub'), __('Plugins', 'cb-hub'), self::CAPABILITY, self::SLUG, [$this->page, 'render']);
        });
        // After every plugin added its menus; WordPress drops the links the user may not open.
        add_action('admin_menu', [$this, 'addLinks'], PHP_INT_MAX);
    }

    public function addLinks(): void
    {
        global $menu, $submenu;
        foreach ((new MenuLinks($this->catalog))->build((array) $menu, (array) $submenu) as $link) {
            $submenu[self::SLUG][] = [esc_html($link['label']), $link['capability'], $link['url'], $link['label']];
        }
    }
}
