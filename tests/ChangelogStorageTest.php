<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Tests;

use Illuminate\Support\Facades\Config;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use PHPUnit\Framework\Attributes\DataProvider;

class ChangelogStorageTest extends TestCase
{
    private const string CONFLICT = "{\n<<<<<<< HEAD\n  \"unreleased\": {}\n=======\n>>>>>>> branch\n}\n";
    private const string HISTORY = '{"unreleased":{"name":"tbd","date":"","release":false,"fix":[{"message":"new"}]},"0.9.0":{"name":"Old","date":"2020-01-01 00:00:00","release":true,"feat":[{"message":"old"}]}}';

    public function testFormatIsReadableAndStable(): void
    {
        $message = "Zählerstände für /energydata    mit  Abständen\n    und \u{2028} Umbruch";
        self::assertSame(0, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => $message])[0]);

        $content = file_get_contents(FileHandler::pathChangelog());
        self::assertStringStartsWith("{\n  \"unreleased\": {\n    \"name\": \"tbd\",\n", $content);
        self::assertStringContainsString('Zählerstände für /energydata    mit  Abständen\n    und', $content);
        self::assertStringEndsWith("}\n", $content);
        self::assertStringEndsNotWith("\n\n", $content);
        self::assertStringNotContainsString('\u', $content);
        self::assertStringNotContainsString("\r", $content);
        self::assertSame($message, self::changelog()['unreleased']['fix'][0]['message']);
    }

    public function testAddingAnEntryKeepsOtherLines(): void
    {
        self::putChangelog(self::HISTORY);
        $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'a']);
        $before = file_get_contents(FileHandler::pathChangelog());
        $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'b']);
        $after = file_get_contents(FileHandler::pathChangelog());

        self::assertNotSame($before, $after);
        self::assertSame(strstr($before, '"0.9.0"'), strstr($after, '"0.9.0"'));
    }

    public function testAllWritePathsUseTheSameFormat(): void
    {
        foreach ([
            ['changelog:add', ['--type' => 'fix', '--message' => 'x']],
            ['changelog:release', ['--releasename' => 'x']],
            ['changelog:set-release', ['--releasename' => 'x', '--versionnumber' => '3.0.0']],
        ] as [$command, $arguments]) {
            self::putChangelog(self::HISTORY);
            self::assertSame(0, $this->runCommand($command, $arguments)[0]);
            $expected = preg_replace('/^( +)\1/m', '$1', json_encode(self::changelog(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))."\n";
            self::assertSame($expected, file_get_contents(FileHandler::pathChangelog()), $command);
        }
    }

    /**
     * @param array<string, string> $arguments
     */
    #[DataProvider('provideInvalidChangelogIsNeverOverwrittenCases')]
    public function testInvalidChangelogIsNeverOverwritten(string $command, array $arguments): void
    {
        $entry = self::putEntryFile('1-fix.json', ['type' => 'fix', 'message' => 'x']);
        $version = file_get_contents(FileHandler::pathVersion());

        foreach ([self::CONFLICT, '[]', '"text"', '{"unreleased":"text"}'] as $content) {
            self::putChangelog($content);
            [$exitCode, $output] = $this->runCommand($command, $arguments);
            if ('changelog:list' === $command && str_contains($content, 'unreleased":"')) {
                continue;
            }
            self::assertSame(1, $exitCode, $content);
            self::assertStringContainsString('changelog.json', $output);
            self::assertSame($content, file_get_contents(FileHandler::pathChangelog()));
            self::assertSame($version, file_get_contents(FileHandler::pathVersion()));
            self::assertFileExists($entry);
        }
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, string>}>
     */
    public static function provideInvalidChangelogIsNeverOverwrittenCases(): iterable
    {
        yield 'add' => ['changelog:add', ['--type' => 'fix', '--message' => 'x']];

        yield 'release' => ['changelog:release', ['--releasename' => 'x']];

        yield 'set-release' => ['changelog:set-release', ['--releasename' => 'x', '--versionnumber' => '3.0.0']];

        yield 'show' => ['changelog:show', []];

        yield 'list' => ['changelog:list', []];

        yield 'suggest-release' => ['changelog:suggest-release', []];

        yield 'generate-md' => ['changelog:generate-md', []];
    }

    public function testReadingAcceptsMissingAndEmptyChangelog(): void
    {
        foreach (['empty', 'missing'] as $state) {
            'empty' === $state ? self::putChangelog('') : unlink(FileHandler::pathChangelog());

            [$exitCode, $output] = $this->runCommand('changelog:show');
            self::assertSame(0, $exitCode);
            self::assertStringContainsString('No unreleased entries', $output);
            self::assertSame([0, '[]'], $this->runCommand('changelog:list', ['--json' => true]));
            [$exitCode, $output] = $this->runCommand('changelog:suggest-release', ['--json' => true]);
            self::assertSame(0, $exitCode);
            self::assertSame('patch', json_decode($output, true)['type']);
            self::assertSame(0, $this->runCommand('changelog:generate-md')[0]);
            self::assertStringNotContainsString('## [', file_get_contents(FileHandler::pathChangelogMd()));
            [$exitCode, $output] = $this->runCommand('changelog:show', ['--ver' => '1.0.0']);
            self::assertSame(1, $exitCode);
            self::assertStringContainsString('1.0.0', $output);

            'empty' === $state
                ? self::assertSame('', file_get_contents(FileHandler::pathChangelog()))
                : self::assertFileDoesNotExist(FileHandler::pathChangelog());
        }
    }

    public function testReleaseCreatesOnlyAMissingChangelog(): void
    {
        $version = file_get_contents(FileHandler::pathVersion());

        foreach ([['changelog:release', []], ['changelog:set-release', ['--versionnumber' => '3.0.0']]] as [$command, $arguments]) {
            unlink(FileHandler::pathChangelog());
            [$exitCode, $output] = $this->runCommand($command, ['--releasename' => 'x'] + $arguments);
            self::assertSame(1, $exitCode);
            self::assertStringContainsString('No unreleased entries', $output);
            self::assertSame(['unreleased' => ['name' => 'tbd', 'date' => '', 'release' => false]], self::changelog());

            self::putChangelog('');
            self::assertSame(1, $this->runCommand($command, ['--releasename' => 'x'] + $arguments)[0]);
            self::assertSame('', file_get_contents(FileHandler::pathChangelog()));
            self::assertSame($version, file_get_contents(FileHandler::pathVersion()));
        }
    }

    public function testAddCreatesAMissingChangelogInSingleModeOnly(): void
    {
        unlink(FileHandler::pathChangelog());
        Config::set('releasechangelog.unreleased_mode', 'files');
        self::assertSame(0, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x'])[0]);
        self::assertFileDoesNotExist(FileHandler::pathChangelog());

        Config::set('releasechangelog.unreleased_mode', 'single');
        self::assertSame(0, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x'])[0]);
        self::assertChangelog('{"unreleased":{"name":"tbd","date":"","release":false,"fix":[{"message":"x"}]}}');
    }

    public function testEncodingErrorKeepsTheFile(): void
    {
        self::putChangelog(self::HISTORY);
        self::assertSame(1, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => "\xB1"])[0]);
        self::assertSame(self::HISTORY, file_get_contents(FileHandler::pathChangelog()));
        self::assertSame(['.', '..', 'changelog.json'], scandir(\dirname(FileHandler::pathChangelog())));
    }

    public function testWritingKeepsFilePermissions(): void
    {
        chmod(FileHandler::pathChangelog(), 0o640);
        $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x']);
        clearstatcache();
        self::assertSame(0o640, fileperms(FileHandler::pathChangelog()) & 0o777);
    }

    public function testWritingKeepsTheGroup(): void
    {
        $groups = \function_exists('posix_getgroups') ? array_diff(posix_getgroups(), [filegroup(FileHandler::pathChangelog())]) : [];
        if ([] === $groups || !@chgrp(FileHandler::pathChangelog(), $group = reset($groups))) {
            self::markTestSkipped('A second group is required');
        }
        self::assertSame(0, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x'])[0]);
        clearstatcache();
        self::assertSame($group, filegroup(FileHandler::pathChangelog()));
    }

    public function testMarkdownIsNotReplacedWithoutChangelogData(): void
    {
        foreach ([null, '', '{}', '{"unreleased":{"name":"tbd","date":"","release":false}}'] as $content) {
            null === $content ? unlink(FileHandler::pathChangelog()) : self::putChangelog($content);
            file_put_contents(FileHandler::pathChangelogMd(), "# Changelog\n\n## [1.0.0]\n");

            [$exitCode, $output] = $this->runCommand('changelog:generate-md');
            self::assertSame(1, $exitCode);
            self::assertStringContainsString('changelog.json', $output);
            self::assertSame("# Changelog\n\n## [1.0.0]\n", file_get_contents(FileHandler::pathChangelogMd()));

            // The header of a new project can be written again
            file_put_contents(FileHandler::pathChangelogMd(), '');
            self::assertSame(0, $this->runCommand('changelog:generate-md')[0]);
            self::assertSame(0, $this->runCommand('changelog:generate-md')[0]);
        }
    }

    public function testWritingWithoutAccessToTheDirectory(): void
    {
        $directory = \dirname(FileHandler::pathChangelog());
        chmod($directory, 0o555);

        try {
            [$exitCode, $output] = $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x']);
        } finally {
            chmod($directory, 0o755);
        }
        self::assertSame(0, $exitCode, $output);
        self::assertSame([['message' => 'x']], self::changelog()['unreleased']['fix']);
        self::assertSame(['.', '..', 'changelog.json'], scandir($directory));
    }

    public function testWritingKeepsASymbolicLink(): void
    {
        $target = sys_get_temp_dir().'/changelog-link-'.bin2hex(random_bytes(4)).'.json';
        rename(FileHandler::pathChangelog(), $target);
        symlink($target, FileHandler::pathChangelog());

        try {
            self::assertSame(0, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x'])[0]);
            self::assertTrue(is_link(FileHandler::pathChangelog()));
            self::assertStringContainsString('"x"', file_get_contents($target));
        } finally {
            unlink(FileHandler::pathChangelog());
            unlink($target);
        }
    }
}
