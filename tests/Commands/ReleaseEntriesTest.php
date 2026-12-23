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

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Config;
use Lightszentip\LaravelReleaseChangelogGenerator\Tests\TestCase;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use PHPUnit\Framework\Attributes\DataProvider;

class ReleaseEntriesTest extends TestCase
{
    private const string CHANGELOG = '{"unreleased":{"name":"tbd","date":"","release":false,"fix":[{"message":"json"}]},"1.0.0":{"name":"Old","date":"2020-01-01 00:00:00","release":true,"feat":[{"message":"history"}]}}';

    /**
     * @param array<string, string> $arguments
     */
    #[DataProvider('releases')]
    public function testReleaseCollectsAndRemovesEntryFiles(string $command, array $arguments, string $version): void
    {
        self::putChangelog(self::CHANGELOG);
        self::putEntryFile('1.json', ['type' => 'fix', 'message' => 'file']);
        self::putEntryFile('.gitkeep', '');
        self::assertSame([0, ''], $this->runCommand($command, $arguments));

        $changelog = self::changelog();
        self::assertSame(['unreleased', '1.0.0', $version], array_keys($changelog));
        self::assertSame(['name' => 'tbd', 'date' => '', 'release' => false], $changelog['unreleased']);
        self::assertSame([['message' => 'json'], ['message' => 'file']], $changelog[$version]['fix']);
        self::assertSame('Test', $changelog[$version]['name']);
        self::assertTrue($changelog[$version]['release']);
        self::assertSame([['message' => 'history']], $changelog['1.0.0']['feat']);
        self::assertSame([], self::entryFiles());
        self::assertFileExists(self::entryDirectory().'/.gitkeep');
    }

    /**
     * @param array<string, string> $arguments
     */
    #[DataProvider('releases')]
    public function testFailedWriteRestoresTheVersion(string $command, array $arguments, string $version): void
    {
        self::skipAsRoot();
        $directory = sys_get_temp_dir().'/changelog-version-'.bin2hex(random_bytes(4));
        mkdir($directory.'/.version', 0o777, true);
        rename(FileHandler::pathVersion(), $directory.'/.version/version.yml');
        Config::set('releasechangelog.version_path', $directory);
        self::assertSame($directory.'/.version/version.yml', FileHandler::pathVersion());
        self::putChangelog(self::CHANGELOG);
        self::putEntryFile('1.json', ['type' => 'fix', 'message' => 'file']);
        $before = file_get_contents(FileHandler::pathVersion());

        chmod(\dirname(FileHandler::pathChangelog()), 0o555);

        try {
            self::assertSame(1, $this->runCommand($command, $arguments)[0]);
        } finally {
            chmod(\dirname(FileHandler::pathChangelog()), 0o755);
        }

        try {
            self::assertSame($before, file_get_contents(FileHandler::pathVersion()));
            self::assertSame(self::CHANGELOG, file_get_contents(FileHandler::pathChangelog()));
            self::assertSame(['1.json'], self::entryFiles());
            self::assertSame('1.0.0', app('releasechangelog.version')->showVersion('version'));

            self::assertSame(0, $this->runCommand('changelog:release', ['--releasename' => 'x'])[0]);
            self::assertArrayHasKey('1.0.1', self::changelog());
            self::assertArrayNotHasKey($version, self::changelog());
        } finally {
            (new Filesystem())->deleteDirectory($directory);
        }
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, string>, 2: string}>
     */
    public static function releases(): iterable
    {
        yield 'release' => ['changelog:release', ['--releasename' => 'Test', '--type' => 'minor'], '1.1.0'];

        yield 'set-release' => ['changelog:set-release', ['--releasename' => 'Test', '--versionnumber' => '2.1.0'], '2.1.0'];
    }

    public function testReportsEntryFilesThatCannotBeDeleted(): void
    {
        self::skipAsRoot();
        self::putChangelog(self::CHANGELOG);
        self::putEntryFile('1-keep.json', ['type' => 'fix', 'message' => 'file']);
        chmod(self::entryDirectory(), 0o555);

        try {
            [$exitCode, $output] = $this->runCommand('changelog:release', ['--releasename' => 'x']);
        } finally {
            chmod(self::entryDirectory(), 0o755);
        }
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('1-keep.json', $output);
        self::assertStringContainsString('1.0.1', $output);
        self::assertCount(2, self::changelog()['1.0.1']['fix']);
        self::assertSame('1.0.1', app('releasechangelog.version')->showVersion('version'));
    }

    /**
     * @param array<string, string> $arguments
     */
    #[DataProvider('provideExistingVersionIsNeverOverwrittenCases')]
    public function testExistingVersionIsNeverOverwritten(string $command, array $arguments): void
    {
        self::putChangelog(self::CHANGELOG);
        self::putEntryFile('1.json', ['type' => 'fix', 'message' => 'file']);
        $version = file_get_contents(FileHandler::pathVersion());

        [$exitCode, $output] = $this->runCommand($command, $arguments);
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('1.0.0', $output);
        self::assertSame(self::CHANGELOG, file_get_contents(FileHandler::pathChangelog()));
        self::assertSame($version, file_get_contents(FileHandler::pathVersion()));
        self::assertSame(['1.json'], self::entryFiles());
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, string>}>
     */
    public static function provideExistingVersionIsNeverOverwrittenCases(): iterable
    {
        yield 'set-release' => ['changelog:set-release', ['--releasename' => 'x', '--versionnumber' => '1.0.0']];

        yield 'timestamp' => ['changelog:release', ['--releasename' => 'x', '--type' => 'timestamp']];
    }

    public function testTimestampReleaseOfANewVersion(): void
    {
        self::putChangelog('{"unreleased":{"name":"tbd","date":"","release":false,"fix":[{"message":"x"}]}}');
        self::assertSame(0, $this->runCommand('changelog:release', ['--releasename' => 'x', '--type' => 'timestamp'])[0]);
        self::assertSame(['unreleased', '1.0.0'], array_keys(self::changelog()));
    }

    public function testReleaseWithoutEntriesIsRejected(): void
    {
        $version = file_get_contents(FileHandler::pathVersion());
        foreach ([
            '{"unreleased":{"name":"tbd","date":"","release":false}}',
            '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[]}}',
            '{"unreleased":{"name":"tbd","date":"","release":false,"modules":[{"name":"Energy","feat":[]}]}}',
        ] as $content) {
            foreach (self::releases() as [$command, $arguments]) {
                self::putChangelog($content);
                [$exitCode, $output] = $this->runCommand($command, $arguments);
                self::assertSame(1, $exitCode);
                self::assertStringContainsString('No unreleased entries', $output);
                self::assertSame($content, file_get_contents(FileHandler::pathChangelog()));
                self::assertSame($version, file_get_contents(FileHandler::pathVersion()));
            }
        }
    }

    public function testVersionKeyContainsTheNewTimestamp(): void
    {
        Config::set('releasechangelog.version_formats.changelogversion', '{major}.{minor}.{patch}-{timestamp}');
        file_put_contents(FileHandler::pathVersion(), "major: 1\nminor: 0\npatch: 0\nprerelease: rc\nprereleasenumber: 0\ntimestamp:\n    date: '2023-11-14 22:13'\n    timestamp: 1700000000\n");
        self::putChangelog('{"unreleased":{"fix":[{"message":"x"}]},"1.0.0-1700000000":{"name":"Old","date":"","release":true}}');

        [$exitCode, $output] = $this->runCommand('changelog:release', ['--releasename' => 'x', '--type' => 'timestamp']);
        self::assertSame(0, $exitCode, $output);
        $key = app('releasechangelog.version')->showVersion('changelogversion');
        self::assertNotSame('1.0.0-1700000000', $key);
        self::assertSame(['unreleased', '1.0.0-1700000000', $key], array_keys(self::changelog()));
    }

    private static function skipAsRoot(): void
    {
        if (\function_exists('posix_geteuid') && 0 === posix_geteuid()) {
            self::markTestSkipped('File permissions do not apply to root');
        }
    }
}
