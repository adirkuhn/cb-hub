<?php

namespace CbHub\Tests;

use CbHub\Domain\Catalog;
use CbHub\Domain\Release;
use CbHub\Domain\UpdateOffers;
use PHPUnit\Framework\TestCase;

final class UpdateOffersTest extends TestCase
{
    private function release(string $slug, string $version): Release
    {
        return new Release(
            slug: $slug,
            version: $version,
            packageUrl: "https://api.github.com/repos/adirkuhn/$slug/releases/assets/1",
            sha256: str_repeat('a', 64),
            requiresPhp: '8.1',
            requiresWp: '6.5',
            htmlUrl: "https://github.com/adirkuhn/$slug/releases/tag/v$version",
        );
    }

    public function testOffersANewerRelease(): void
    {
        $offers = new UpdateOffers(Catalog::default());

        $result = $offers->build(['cb-i18n/cb-i18n.php' => '0.1.0'], ['cb-i18n' => $this->release('cb-i18n', '0.2.0')]);

        self::assertSame([
            'cb-i18n/cb-i18n.php' => [
                'id' => 'cb-hub/cb-i18n',
                'slug' => 'cb-i18n',
                'plugin' => 'cb-i18n/cb-i18n.php',
                'new_version' => '0.2.0',
                'url' => 'https://github.com/adirkuhn/cb-i18n/releases/tag/v0.2.0',
                'package' => 'https://api.github.com/repos/adirkuhn/cb-i18n/releases/assets/1',
                'requires' => '6.5',
                'requires_php' => '8.1',
            ],
        ], $result['update']);
        self::assertSame([], $result['no_update']);
    }

    public function testSameVersionIsNoUpdate(): void
    {
        $result = (new UpdateOffers(Catalog::default()))
            ->build(['cb-i18n/cb-i18n.php' => '0.2.0'], ['cb-i18n' => $this->release('cb-i18n', '0.2.0')]);

        self::assertSame([], $result['update']);
        self::assertSame('0.2.0', $result['no_update']['cb-i18n/cb-i18n.php']['new_version']);
    }

    public function testIgnoresPluginsNotInstalledOrNotFromGitHub(): void
    {
        $result = (new UpdateOffers(Catalog::default()))->build(
            ['akache/akantio-cache.php' => '1.8.3', 'woocommerce/woocommerce.php' => '11.2.1'],
            [
                'akache' => $this->release('akache', '9.0.0'),
                'cb-measurement' => $this->release('cb-measurement', '9.0.0'),
            ]
        );

        self::assertSame(['update' => [], 'no_update' => []], $result);
    }

    public function testPluginInformationForTheInstaller(): void
    {
        $info = (new UpdateOffers(Catalog::default()))
            ->information('akantio-pos', ['akantio-pos' => $this->release('akantio-pos', '0.2.0')]);

        self::assertSame('Akantio POS', $info['name']);
        self::assertSame('akantio-pos', $info['slug']);
        self::assertSame('0.2.0', $info['version']);
        self::assertSame('https://api.github.com/repos/adirkuhn/akantio-pos/releases/assets/1', $info['download_link']);
        self::assertSame('8.1', $info['requires_php']);
        self::assertArrayHasKey('description', $info['sections']);
    }

    public function testNoInformationWithoutRelease(): void
    {
        $offers = new UpdateOffers(Catalog::default());

        self::assertNull($offers->information('cb-i18n', []));
        self::assertNull($offers->information('woocommerce', ['woocommerce' => $this->release('woocommerce', '1.0.0')]));
    }
}
