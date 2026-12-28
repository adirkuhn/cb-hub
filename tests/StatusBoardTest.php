<?php

namespace CbHub\Tests;

use CbHub\Domain\Catalog;
use CbHub\Domain\PluginStatus;
use CbHub\Domain\StatusBoard;
use PHPUnit\Framework\TestCase;

final class StatusBoardTest extends TestCase
{
    /** @return array<string,PluginStatus> */
    private function rows(): array
    {
        $rows = (new StatusBoard(Catalog::default()))->rows(
            installed: ['cb-i18n/cb-i18n.php' => '0.1.0', 'akantio-pos/akantio-pos.php' => '0.1.4', 'akache/akantio-cache.php' => '1.8.3'],
            active: ['cb-i18n/cb-i18n.php', 'akache/akantio-cache.php'],
            latest: ['cb-i18n' => '0.2.0', 'akantio-pos' => '0.1.4', 'cb-measurement' => '1.1.0', 'akache' => '1.8.4'],
            errors: ['commerceos-woo' => 'Release not found (no access?)'],
        );

        return array_combine(array_map(static fn(PluginStatus $r) => $r->entry->slug, $rows), $rows);
    }

    public function testOneRowPerCatalogEntryInOrder(): void
    {
        self::assertSame(
            ['cb-hub', 'cb-i18n', 'cb-frozen-delivery', 'cb-email-guard', 'cb-order-care', 'cb-measurement', 'commerceos-woo', 'akantio-pos', 'akache'],
            array_keys($this->rows())
        );
    }

    public function testInstalledActiveWithUpdate(): void
    {
        $row = $this->rows()['cb-i18n'];

        self::assertTrue($row->installed());
        self::assertTrue($row->active);
        self::assertTrue($row->updateAvailable());
        self::assertSame('0.2.0', $row->latest);
    }

    public function testInstalledInactiveUpToDate(): void
    {
        $row = $this->rows()['akantio-pos'];

        self::assertFalse($row->active);
        self::assertFalse($row->updateAvailable());
    }

    public function testNotInstalledCanBeInstalledWhenAReleaseExists(): void
    {
        $rows = $this->rows();

        self::assertTrue($rows['cb-measurement']->canInstall());
        self::assertFalse($rows['cb-frozen-delivery']->canInstall());
    }

    public function testErrorsAreKeptPerPlugin(): void
    {
        self::assertSame('Release not found (no access?)', $this->rows()['commerceos-woo']->error);
        self::assertNull($this->rows()['cb-i18n']->error);
    }

    public function testWordPressOrgUpdatesAreShownButNotInstalledByTheHub(): void
    {
        $row = $this->rows()['akache'];

        self::assertTrue($row->updateAvailable());
        self::assertFalse($row->entry->updatesFromGitHub());
    }
}
