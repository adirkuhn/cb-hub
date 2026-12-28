<?php

namespace CbHub\Tests;

use CbHub\Domain\Catalog;
use CbHub\Domain\CatalogEntry;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase
{
    public function testListsEveryOwnPlugin(): void
    {
        $slugs = array_map(static fn(CatalogEntry $e) => $e->slug, Catalog::default()->entries());

        self::assertSame(
            ['cb-hub', 'cb-i18n', 'cb-frozen-delivery', 'cb-email-guard', 'cb-order-care', 'cb-measurement', 'commerceos-woo', 'akantio-pos', 'akache'],
            $slugs
        );
    }

    public function testEmailGuardUpdatesFromItsOwnRepository(): void
    {
        $guard = Catalog::default()->find('cb-email-guard');

        self::assertSame('cb-email-guard/cb-email-guard.php', $guard->file);
        self::assertSame('adirkuhn/cb-email-guard', $guard->repo);
        self::assertSame('cb-email-guard', $guard->menuSlug);
        self::assertTrue($guard->updatesFromGitHub());
    }

    public function testRepositoryCanDifferFromFolder(): void
    {
        $pos = Catalog::default()->find('akantio-pos');

        self::assertSame('akantio-pos/akantio-pos.php', $pos->file);
        self::assertSame('adirkuhn/akantio_woo', $pos->repo);
        self::assertTrue($pos->updatesFromGitHub());
    }

    public function testWordPressOrgPluginIsListedButNotUpdatedByTheHub(): void
    {
        $akache = Catalog::default()->find('akache');

        self::assertFalse($akache->updatesFromGitHub());
        self::assertNull($akache->repo);
        self::assertSame('akantio-cache', $akache->menuSlug);
    }

    public function testFindsByFileAndUnknownGivesNull(): void
    {
        $catalog = Catalog::default();

        self::assertSame('cb-i18n', $catalog->findByFile('cb-i18n/cb-i18n.php')?->slug);
        self::assertNull($catalog->find('woocommerce'));
        self::assertNull($catalog->findByFile('woocommerce/woocommerce.php'));
    }
}
