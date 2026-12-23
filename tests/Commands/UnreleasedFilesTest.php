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
use Lightszentip\LaravelReleaseChangelogGenerator\Util\ChangelogStorage;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;

class UnreleasedFilesTest extends TestCase
{
    private const string UNRELEASED = '{"unreleased":{"name":"tbd","date":"","release":false,"modules":[{"name":"Energy","fix":[{"message":"json"}]}]}}';

    public function testDefaultModeWritesToTheChangelog(): void
    {
        self::assertSame('single', Config::get('releasechangelog.unreleased_mode'));
        self::assertNull(Config::get('releasechangelog.allowed_types'));
        $this->add(['--type' => 'security', '--message' => 'x']);
        self::assertChangelog('{"unreleased":{"name":"tbd","date":"","release":false,"security":[{"message":"x"}]}}');
        self::assertDirectoryDoesNotExist(self::entryDirectory());
    }

    public function testInvalidModeChangesNothing(): void
    {
        Config::set('releasechangelog.unreleased_mode', 'file');
        [$exitCode, $output] = $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'x']);
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('single, files', $output);
        self::assertSame('', file_get_contents(FileHandler::pathChangelog()));
        self::assertSame([], self::entryFiles());
    }

    public function testFilesModeWritesOneFilePerEntry(): void
    {
        $this->useFiles();
        self::putChangelog(self::UNRELEASED);
        $output = $this->add(['--type' => 'fix', '--module' => 'Energy', '--issue' => '42', '--message' => 'Zähler / neu', '--json' => true]);

        $files = self::entryFiles();
        self::assertCount(1, $files);
        self::assertSame(['success' => true, 'type' => 'fix', 'message' => 'Zähler / neu', 'file' => $files[0]], json_decode($output, true));
        self::assertSame(
            "{\n  \"type\": \"fix\",\n  \"module\": \"Energy\",\n  \"message\": \"Zähler / neu\",\n  \"issue\": \"42\"\n}\n",
            file_get_contents(self::entryDirectory().'/'.$files[0])
        );
        self::assertSame(self::UNRELEASED, file_get_contents(FileHandler::pathChangelog()));

        $this->add(['--type' => 'fix', '--message' => 'second']);
        self::assertCount(2, self::entryFiles());
        self::assertContains($files[0], self::entryFiles());
        $second = array_values(array_diff(self::entryFiles(), $files))[0];
        self::assertSame(['type' => 'fix', 'message' => 'second'], json_decode(file_get_contents(self::entryDirectory().'/'.$second), true));
    }

    #[DataProvider('provideFileNamesCases')]
    public function testFileNames(string $module, string $expected): void
    {
        $this->useFiles();
        $this->add(['--type' => 'fix', '--message' => 'x', '--module' => $module]);
        $files = self::entryFiles();
        self::assertCount(1, $files);
        self::assertMatchesRegularExpression('/^\d{14}-'.preg_quote($expected, '/').'-[0-9a-f]{8}\.json$/', $files[0]);
        $time = \DateTimeImmutable::createFromFormat('YmdHis', substr($files[0], 0, 14), new \DateTimeZone('UTC'));
        self::assertEqualsWithDelta(time(), $time->getTimestamp(), 5);
        $entry = json_decode(file_get_contents(self::entryDirectory().'/'.$files[0]), true);
        self::assertSame($module, $entry['module'] ?? '');
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideFileNamesCases(): iterable
    {
        yield 'umlaut and slash' => ['Energy / Zählerverwaltung', 'energy-zaehlerverwaltung-fix'];

        yield 'no module' => ['', 'fix'];

        yield 'path characters' => ['../../etc', 'etc-fix'];

        yield 'nothing left' => ['///', 'fix'];

        yield 'upper case umlauts' => ['ÄÖÜß', 'aeoeuess-fix'];

        yield 'too long' => [str_repeat('a', 39).' bcd', str_repeat('a', 39).'-fix'];
    }

    public function testAllowedTypes(): void
    {
        Config::set('releasechangelog.allowed_types', ['feat', 'fix']);
        foreach (['single', 'files'] as $mode) {
            Config::set('releasechangelog.unreleased_mode', $mode);
            [$exitCode, $output] = $this->runCommand('changelog:add', ['--type' => 'faet', '--message' => 'x']);
            self::assertSame(1, $exitCode);
            self::assertStringContainsString('feat, fix', $output);
        }
        self::assertSame('', file_get_contents(FileHandler::pathChangelog()));
        self::assertSame([], self::entryFiles());

        self::putChangelog('{"unreleased":{"name":"tbd","date":"","release":false,"legacy":[{"message":"old"}]}}');
        self::assertSame(0, $this->runCommand('changelog:release', ['--releasename' => 'x'])[0]);
        self::assertSame([['message' => 'old']], self::changelog()['1.0.1']['legacy']);
    }

    public function testInvalidAllowedTypesConfiguration(): void
    {
        Config::set('releasechangelog.allowed_types', 'feat');
        [$exitCode, $output] = $this->runCommand('changelog:add', ['--type' => 'feat', '--message' => 'x']);
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('allowed_types', $output);
    }

    public function testReservedAndEmptyValuesAreRejected(): void
    {
        foreach (['single', 'files'] as $mode) {
            Config::set('releasechangelog.unreleased_mode', $mode);
            foreach (['name', 'date', 'release', 'modules', ' '] as $type) {
                self::assertSame(1, $this->runCommand('changelog:add', ['--type' => $type, '--message' => 'x'])[0], $type);
            }
            self::assertSame(1, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => ' '])[0]);
        }
        self::assertSame('', file_get_contents(FileHandler::pathChangelog()));
        self::assertSame([], self::entryFiles());
    }

    public function testReadingCombinesBothSourcesInEveryMode(): void
    {
        self::putChangelog(self::UNRELEASED);
        self::putEntryFile('2-energy-fix.json', ['type' => 'fix', 'module' => 'Energy', 'message' => 'second']);
        self::putEntryFile('1-other.json', ['type' => 'fix', 'module' => 'Energy', 'message' => 'first', 'issue' => '7']);
        self::putEntryFile('3-x.json', ['type' => 'breaking', 'message' => 'third']);
        self::putEntryFile('.gitkeep', '');

        foreach (['single', 'files'] as $mode) {
            Config::set('releasechangelog.unreleased_mode', $mode);
            $unreleased = json_decode($this->runCommand('changelog:show', ['--json' => true])[1], true);
            self::assertSame(
                [['name' => 'Energy', 'fix' => [['message' => 'json'], ['message' => 'first', 'issue' => '7'], ['message' => 'second']]]],
                $unreleased['modules']
            );
            self::assertSame([['message' => 'third']], $unreleased['breaking']);
            self::assertSame('major', json_decode($this->runCommand('changelog:suggest-release', ['--json' => true])[1], true)['type']);
            self::assertSame(0, $this->runCommand('changelog:generate-md')[0]);
            self::assertStringContainsString('third', file_get_contents(FileHandler::pathChangelogMd()));
        }
        self::assertSame(self::UNRELEASED, file_get_contents(FileHandler::pathChangelog()));
        self::assertCount(3, self::entryFiles());
    }

    public function testOnlyEntryFilesExist(): void
    {
        self::putEntryFile('1.json', ['type' => 'feat', 'message' => 'x']);
        foreach ([null, '', '{"0.9.0":{"name":"Old","date":"","release":true}}'] as $content) {
            null === $content ? unlink(FileHandler::pathChangelog()) : self::putChangelog($content);
            self::assertSame(
                ['name' => 'tbd', 'date' => '', 'release' => false, 'feat' => [['message' => 'x']]],
                json_decode($this->runCommand('changelog:show', ['--json' => true])[1], true)
            );
        }
        self::assertSame(0, $this->runCommand('changelog:release', ['--releasename' => 'x'])[0]);
        self::assertSame(['unreleased', '0.9.0', '1.0.1'], array_keys(self::changelog()));
    }

    /**
     * @param array<string, mixed>|string $content
     */
    #[DataProvider('provideInvalidEntryFilesStopTheCommandCases')]
    public function testInvalidEntryFilesStopTheCommand(array|string $content): void
    {
        Config::set('releasechangelog.allowed_types', ['feat', 'fix']);
        self::putChangelog(self::UNRELEASED);
        self::putEntryFile('1-valid.json', ['type' => 'fix', 'message' => 'x']);
        self::putEntryFile('2-broken.json', $content);
        $version = file_get_contents(FileHandler::pathVersion());

        foreach ([
            ['changelog:release', ['--releasename' => 'x']],
            ['changelog:set-release', ['--releasename' => 'x', '--versionnumber' => '2.0.0']],
            ['changelog:show', []],
            ['changelog:suggest-release', []],
            ['changelog:generate-md', []],
        ] as [$command, $arguments]) {
            [$exitCode, $output] = $this->runCommand($command, $arguments);
            self::assertSame(1, $exitCode, $command);
            self::assertStringContainsString('2-broken.json', $output);
        }
        self::assertSame(self::UNRELEASED, file_get_contents(FileHandler::pathChangelog()));
        self::assertSame($version, file_get_contents(FileHandler::pathVersion()));
        self::assertCount(2, self::entryFiles());
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>|string}>
     */
    public static function provideInvalidEntryFilesStopTheCommandCases(): iterable
    {
        yield 'no JSON' => ['<<<<<<< HEAD'];

        yield 'empty file' => [''];

        yield 'no object' => ['["fix"]'];

        yield 'type missing' => [['message' => 'x']];

        yield 'type empty' => [['type' => ' ', 'message' => 'x']];

        yield 'message missing' => [['type' => 'fix']];

        yield 'message empty' => [['type' => 'fix', 'message' => '']];

        yield 'no string' => [['type' => 'fix', 'message' => 'x', 'issue' => 42]];

        yield 'reserved type' => [['type' => 'modules', 'message' => 'x']];

        yield 'type not allowed' => [['type' => 'faet', 'message' => 'x']];

        yield 'unknown key' => [['type' => 'fix', 'message' => 'x', 'modul' => 'Energy']];
    }

    public function testInvalidEntryFileDoesNotCreateAChangelog(): void
    {
        unlink(FileHandler::pathChangelog());
        self::putEntryFile('1.json', '');
        self::assertSame(1, $this->runCommand('changelog:release', ['--releasename' => 'x'])[0]);
        self::assertFileDoesNotExist(FileHandler::pathChangelog());
    }

    public function testParallelBranchesMergeWithoutConflict(): void
    {
        $repository = sys_get_temp_dir().'/changelog-git-'.bin2hex(random_bytes(4));
        mkdir($repository.'/.changes', 0o777, true);
        $git = static fn (string ...$arguments) => (new Process(
            ['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false', ...$arguments],
            $repository,
            ['GIT_CONFIG_GLOBAL' => '/dev/null', 'GIT_CONFIG_SYSTEM' => '/dev/null']
        ))->mustRun();

        try {
            $this->useFiles();
            Config::set('releasechangelog.path', $repository);
            self::putChangelog(self::UNRELEASED);
            $git('init', '-b', 'main');
            $git('add', '.');
            $git('commit', '-m', 'init');
            foreach (['a', 'b'] as $branch) {
                $git('switch', '-c', $branch, 'main');
                $this->add(['--type' => 'fix', '--module' => 'Energy', '--message' => $branch]);
                $git('add', '.');
                $git('commit', '-m', $branch);
            }
            $git('switch', 'main');
            $git('merge', '--no-edit', 'a');
            $git('merge', '--no-edit', 'b');

            $entries = json_decode($this->runCommand('changelog:show', ['--json' => true])[1], true)['modules'][0]['fix'];
            self::assertEqualsCanonicalizing(['json', 'a', 'b'], array_column($entries, 'message'));
        } finally {
            (new Filesystem())->deleteDirectory($repository);
        }
    }

    public function testSpacesAroundTheTypeAreIgnored(): void
    {
        self::putEntryFile('1.json', ['type' => ' breaking ', 'message' => 'x']);
        self::assertSame('major', json_decode($this->runCommand('changelog:suggest-release', ['--json' => true])[1], true)['type']);
        (new ChangelogStorage(FileHandler::pathChangelog()))->add(' fix ', 'y');
        self::assertSame([['message' => 'y']], self::changelog()['unreleased']['fix']);

        self::putEntryFile('2.json', ['type' => 'modules ', 'message' => 'x']);
        [$exitCode, $output] = $this->runCommand('changelog:show');
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('2.json', $output);
    }

    private function useFiles(): void
    {
        Config::set('releasechangelog.unreleased_mode', 'files');
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function add(array $arguments): string
    {
        [$exitCode, $output] = $this->runCommand('changelog:add', $arguments);
        self::assertSame(0, $exitCode, $output);

        return $output;
    }
}
