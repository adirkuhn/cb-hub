<?php

namespace CbHub\Tests;

use CbHub\Domain\Catalog;
use CbHub\Domain\MenuLinks;
use PHPUnit\Framework\TestCase;

final class MenuLinksTest extends TestCase
{
    public function testLinksEveryRegisteredPluginPageWithItsOwnCapability(): void
    {
        $menu = [
            56 => ['CommerceOS', 'manage_woocommerce', 'commerceos', 'CommerceOS', 'menu-top', '', 'dashicons-update'],
            57 => ['Translations', 'manage_options', 'cb-i18n', 'Translations'],
            81 => ['AKantio Cache', 'manage_options', 'akantio-cache', 'AKantio Cache'],
        ];
        $submenu = [
            'woocommerce' => [
                ['Orders', 'edit_shop_orders', 'wc-orders'],
                ['Entrega congelados', 'manage_woocommerce', 'cb-frozen-delivery', 'Entrega de congelados'],
            ],
        ];

        $links = (new MenuLinks(Catalog::default()))->build($menu, $submenu);

        self::assertSame([
            ['label' => 'CB i18n', 'capability' => 'manage_options', 'url' => 'admin.php?page=cb-i18n'],
            ['label' => 'CB Frozen Delivery', 'capability' => 'manage_woocommerce', 'url' => 'admin.php?page=cb-frozen-delivery'],
            ['label' => 'CommerceOS Sync', 'capability' => 'manage_woocommerce', 'url' => 'admin.php?page=commerceos'],
            ['label' => 'AKantio Cache', 'capability' => 'manage_options', 'url' => 'admin.php?page=akantio-cache'],
        ], $links);
    }

    public function testInactivePluginsWithoutPagesGetNoLink(): void
    {
        self::assertSame([], (new MenuLinks(Catalog::default()))->build([], []));
    }
}
