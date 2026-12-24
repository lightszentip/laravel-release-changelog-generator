<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Tests\Commands;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Lightszentip\LaravelReleaseChangelogGenerator\ServiceProvider;
use Lightszentip\LaravelReleaseChangelogGenerator\Tests\TestCase;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\VersionUtil;
use PHPUnit\Framework\Attributes\DataProvider;

class PrereleaseVersionTest extends TestCase
{
    /**
     * @param array<string, null|int> $version
     */
    #[DataProvider('provideFirstReleaseCandidateHasNumberOneCases')]
    public function testFirstReleaseCandidateHasNumberOne(array $version): void
    {
        file_put_contents(FileHandler::pathVersion(), json_encode(['major' => 1, 'minor' => 1, 'patch' => 0, 'prerelease' => 'rc'] + $version));
        $this->releaseCandidate();
        $this->releaseCandidate();
        self::assertSame(['unreleased', '1.1.0.rc1', '1.1.0.rc2'], array_keys(self::changelog()));
    }

    /**
     * @return iterable<string, array{0: array<string, null|int>}>
     */
    public static function provideFirstReleaseCandidateHasNumberOneCases(): iterable
    {
        yield 'null' => [['prereleasenumber' => null]];

        yield 'zero' => [['prereleasenumber' => 0]];

        yield 'missing' => [['buildmetadata' => null]];
    }

    public function testPrereleaseOptionOnlyChangesTheDisplayedVersion(): void
    {
        Config::set('releasechangelog.prerelease', false);
        $this->releaseCandidate();
        $this->releaseCandidate();
        self::assertSame(['unreleased', '1.0.0.rc1', '1.0.0.rc2'], array_keys(self::changelog()));

        self::assertSame('1.0.0', app('releasechangelog.version')->showVersion('min'));
        self::assertSame([0, '1.0.0'], $this->runCommand('changelog:show-version', ['--format' => 'changelogversion']));
        self::assertSame('1.0.0', Blade::render("@releasechangelog('changelogversion')"));

        Config::set('releasechangelog.prerelease', true);
        self::assertSame('1.0.0[rc2]', app('releasechangelog.version')->showVersion('min'));
        self::assertSame([0, '1.0.0.rc2'], $this->runCommand('changelog:show-version', ['--format' => 'changelogversion']));
    }

    public function testDeprecatedMethodKeepsReleaseCandidatesApart(): void
    {
        Config::set('releasechangelog.prerelease', false);
        $changelog = ['unreleased' => ['fix' => [['message' => 'x']]]];
        foreach (['1.0.0.rc1', '1.0.0.rc2'] as $version) {
            VersionUtil::updateVersionByType('rc');
            $changelog = VersionUtil::generateChangelogWithNewVersion($changelog, 'x');
            self::assertArrayHasKey($version, $changelog);
        }
    }

    public function testViewCanBePublishedWithoutTheDataFiles(): void
    {
        $paths = ServiceProvider::pathsToPublish(ServiceProvider::class, 'releasechangelog-views');
        self::assertSame([resource_path('views/changelog-md.blade.php')], array_values($paths));
    }

    private function releaseCandidate(): void
    {
        self::assertSame(0, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x'])[0]);
        [$exitCode, $output] = $this->runCommand('changelog:release', ['--releasename' => 'x', '--type' => 'rc']);
        self::assertSame(0, $exitCode, $output);
    }
}
