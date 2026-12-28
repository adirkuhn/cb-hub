<?php

namespace CbHub\Domain;

/** The plugins the hub lists, installs and updates, in display order. */
final class Catalog
{
    /** @param CatalogEntry[] $entries */
    public function __construct(private readonly array $entries)
    {
    }

    public static function default(): self
    {
        return new self([
            new CatalogEntry('cb-hub', 'CB Hub', 'cb-hub/cb-hub.php', 'adirkuhn/cb-hub', null, 'Lists, installs and updates the shop\'s own plugins.'),
            new CatalogEntry('cb-i18n', 'CB i18n', 'cb-i18n/cb-i18n.php', 'adirkuhn/cb-i18n', 'cb-i18n', 'Language versions of the shop (/nl/, /en/).'),
            new CatalogEntry('cb-frozen-delivery', 'CB Frozen Delivery', 'cb-frozen-delivery/cb-frozen-delivery.php', 'adirkuhn/cb-frozen-delivery', 'cb-frozen-delivery', 'Local delivery of frozen products on booked days.'),
            new CatalogEntry('cb-email-guard', 'CB Email Guard', 'cb-email-guard/cb-email-guard.php', 'adirkuhn/cb-email-guard', 'cb-email-guard', 'Email typo suggestions; blocks disposable, relay and spam sign-up addresses.'),
            new CatalogEntry('cb-order-care', 'CB Order Care', 'cb-order-care/cb-order-care.php', 'adirkuhn/cb-order-care', 'cb-order-care', 'Shop calendar (holidays, closed days) and the order received email texts.'),
            new CatalogEntry('cb-measurement', 'CB Measurement', 'cb-measurement/cb-measurement.php', 'adirkuhn/cb-measurement', null, 'Google Analytics 4 and Google Ads measurement.'),
            new CatalogEntry('commerceos-woo', 'CommerceOS Sync', 'commerceos-woo/commerceos-woo.php', 'adirkuhn/commerceos-woo', 'commerceos', 'Syncs WooCommerce with CommerceOS.'),
            new CatalogEntry('akantio-pos', 'Akantio POS', 'akantio-pos/akantio-pos.php', 'adirkuhn/akantio_woo', 'akantio-pos-settings', 'Connects the Akantio POS app to WooCommerce.'),
            new CatalogEntry('akache', 'AKantio Cache', 'akache/akantio-cache.php', null, 'akantio-cache', 'Page cache and backups. Updates come from WordPress.org.'),
        ]);
    }

    /** @return CatalogEntry[] */
    public function entries(): array
    {
        return $this->entries;
    }

    public function find(string $slug): ?CatalogEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->slug === $slug) {
                return $entry;
            }
        }
        return null;
    }

    public function findByFile(string $file): ?CatalogEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->file === $file) {
                return $entry;
            }
        }
        return null;
    }
}
