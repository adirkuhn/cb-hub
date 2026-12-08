<?php

namespace CbHub\Tests;

use CbHub\Domain\Catalog;
use CbHub\Domain\InvalidRelease;
use CbHub\Domain\ReleaseParser;
use PHPUnit\Framework\TestCase;

final class ReleaseParserTest extends TestCase
{
    private const ASSETS = 'https://api.github.com/repos/adirkuhn/cb-i18n/releases/assets/';
    private const SHA = 'a3f1c2d4e5b6a7980123456789abcdef0123456789abcdef0123456789abcdef';

    /** @return array<string,mixed> */
    private function release(array $override = []): array
    {
        return array_merge([
            'tag_name' => 'v0.2.0',
            'draft' => false,
            'prerelease' => false,
            'html_url' => 'https://github.com/adirkuhn/cb-i18n/releases/tag/v0.2.0',
            'assets' => [
                ['name' => 'cb-i18n.zip', 'url' => self::ASSETS . '11', 'size' => 52000],
                ['name' => 'cb-hub.json', 'url' => self::ASSETS . '12', 'size' => 210],
            ],
        ], $override);
    }

    /** @return array<string,mixed> */
    private function manifest(array $override = []): array
    {
        return array_merge([
            'slug' => 'cb-i18n',
            'version' => '0.2.0',
            'package' => 'cb-i18n.zip',
            'sha256' => self::SHA,
            'requires_php' => '8.1',
            'requires_wp' => '6.5',
        ], $override);
    }

    private function parser(): ReleaseParser
    {
        return new ReleaseParser(Catalog::default()->find('cb-i18n'));
    }

    public function testFindsTheManifestAsset(): void
    {
        self::assertSame(self::ASSETS . '12', $this->parser()->manifestUrl($this->release()));
    }

    public function testBuildsTheReleaseFromReleaseAndManifest(): void
    {
        $release = $this->parser()->release($this->release(), $this->manifest());

        self::assertSame('cb-i18n', $release->slug);
        self::assertSame('0.2.0', $release->version);
        self::assertSame(self::ASSETS . '11', $release->packageUrl);
        self::assertSame(self::SHA, $release->sha256);
        self::assertSame('8.1', $release->requiresPhp);
        self::assertSame('6.5', $release->requiresWp);
        self::assertSame('https://github.com/adirkuhn/cb-i18n/releases/tag/v0.2.0', $release->htmlUrl);
    }

    public function testRequirementsAreOptional(): void
    {
        $manifest = $this->manifest();
        unset($manifest['requires_php'], $manifest['requires_wp']);

        $release = $this->parser()->release($this->release(), $manifest);

        self::assertNull($release->requiresPhp);
        self::assertNull($release->requiresWp);
    }

    /** @return iterable<string,array{array<string,mixed>}> */
    public static function invalidReleases(): iterable
    {
        yield 'draft' => [['draft' => true]];
        yield 'prerelease' => [['prerelease' => true]];
        yield 'bad tag' => [['tag_name' => 'latest']];
        yield 'no assets' => [['assets' => []]];
        yield 'assets not a list' => [['assets' => 'x']];
        yield 'asset on another host' => [['assets' => [
            ['name' => 'cb-i18n.zip', 'url' => 'https://evil.example/11', 'size' => 1],
            ['name' => 'cb-hub.json', 'url' => self::ASSETS . '12', 'size' => 1],
        ]]];
        yield 'asset of another repo' => [['assets' => [
            ['name' => 'cb-i18n.zip', 'url' => 'https://api.github.com/repos/someone/cb-i18n/releases/assets/11', 'size' => 1],
            ['name' => 'cb-hub.json', 'url' => self::ASSETS . '12', 'size' => 1],
        ]]];
        yield 'html url elsewhere' => [['html_url' => 'https://evil.example/x']];
    }

    /** @dataProvider invalidReleases */
    public function testRejectsInvalidReleases(array $override): void
    {
        $this->expectException(InvalidRelease::class);
        $this->parser()->release($this->release($override), $this->manifest());
    }

    /** @return iterable<string,array{array<string,mixed>}> */
    public static function invalidManifests(): iterable
    {
        yield 'other slug' => [['slug' => 'cb-measurement']];
        yield 'version differs from tag' => [['version' => '0.3.0']];
        yield 'package missing from release' => [['package' => 'other.zip']];
        yield 'short sha' => [['sha256' => 'abc']];
        yield 'uppercase sha' => [['sha256' => strtoupper(self::SHA)]];
        yield 'bad requires_php' => [['requires_php' => '8.x']];
        yield 'number instead of string' => [['version' => 2]];
    }

    /** @dataProvider invalidManifests */
    public function testRejectsInvalidManifests(array $override): void
    {
        $this->expectException(InvalidRelease::class);
        $this->parser()->release($this->release(), $this->manifest($override));
    }

    public function testMissingManifestAssetIsInvalid(): void
    {
        $this->expectException(InvalidRelease::class);
        $this->parser()->manifestUrl($this->release(['assets' => [
            ['name' => 'cb-i18n.zip', 'url' => self::ASSETS . '11', 'size' => 1],
        ]]));
    }
}
