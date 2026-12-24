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

use Illuminate\Filesystem\Filesystem;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;

class McpServerTest extends TestCase
{
    private const string CHANGELOG = '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[],"modules":{"Energy":{"fix":[{"message":"json"}]}}},"0.9.0":{"name":"Old","date":"2020-01-01 00:00:00","release":true,"modules":[{"name":"A","fix":[{"message":"a"},{"message":"b"}]}]}}';

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/changelog-mcp-'.bin2hex(random_bytes(4));
        mkdir($this->directory);
        copy(FileHandler::pathVersion(), $this->directory.'/version.json');
        file_put_contents($this->directory.'/changelog.json', self::CHANGELOG);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function testProtocolUsesObjectsForEmptyValues(): void
    {
        $requests = '';
        foreach (['initialize', 'tools/list', 'ping'] as $id => $method) {
            $requests .= json_encode(['jsonrpc' => '2.0', 'id' => $id, 'method' => $method])."\n";
        }
        $process = new Process([PHP_BINARY, \dirname(__DIR__).'/bin/changelog-mcp'], $this->directory, null, $requests);
        $process->mustRun();
        [$initialize, $tools, $ping] = array_map(static fn (string $line) => json_decode($line)->result ?? null, explode("\n", trim($process->getOutput())));

        self::assertSame('{}', json_encode($initialize->capabilities->tools));
        self::assertCount(5, $tools->tools);
        foreach ($tools->tools as $tool) {
            self::assertIsObject($tool->inputSchema->properties, $tool->name);
        }
        self::assertSame('{}', json_encode($ping));
    }

    public function testAddEntryInFilesMode(): void
    {
        $result = self::callMcp($this->directory, 'add_entry', ['type' => 'fix', 'message' => 'Zähler', 'module' => 'Energy'], ['CHANGELOG_UNRELEASED_MODE' => 'files']);
        $files = self::entryFiles($this->directory.'/unreleased');
        self::assertCount(1, $files);
        self::assertSame(['success' => true, 'file' => $files[0]], $result);
        self::assertSame(self::CHANGELOG, $this->content());

        $unreleased = self::callMcp($this->directory, 'get_unreleased');
        self::assertSame(['Energy' => ['fix' => [['message' => 'json'], ['message' => 'Zähler']]]], $unreleased['modules']);
    }

    public function testAddEntryWithoutConfiguredMode(): void
    {
        self::assertSame(['success' => true], self::callMcp($this->directory, 'add_entry', ['type' => 'fix', 'message' => 'x', 'module' => 'Energy']));
        self::assertDirectoryDoesNotExist($this->directory.'/unreleased');
        self::assertSame(['Energy' => ['fix' => [['message' => 'json'], ['message' => 'x']]]], json_decode($this->content(), true)['unreleased']['modules']);
        self::assertStringStartsWith("{\n  \"unreleased\": {\n", $this->content());
    }

    /**
     * @param array<string, string> $environment
     */
    #[DataProvider('provideInvalidSettingsChangeNothingCases')]
    public function testInvalidSettingsChangeNothing(array $environment, string $type, string $message): void
    {
        $result = self::callMcp($this->directory, 'add_entry', ['type' => $type, 'message' => 'x'], $environment);
        self::assertStringContainsString($message, $result['error']);
        self::assertSame(self::CHANGELOG, $this->content());
        self::assertDirectoryDoesNotExist($this->directory.'/unreleased');
    }

    /**
     * @return iterable<string, array{0: array<string, string>, 1: string, 2: string}>
     */
    public static function provideInvalidSettingsChangeNothingCases(): iterable
    {
        yield 'mode' => [['CHANGELOG_UNRELEASED_MODE' => 'file'], 'fix', 'single, files'];

        yield 'type' => [['CHANGELOG_ALLOWED_TYPES' => 'feat, fix'], 'faet', 'feat, fix'];

        yield 'reserved type' => [['CHANGELOG_ALLOWED_TYPES' => ''], 'modules', 'reserved'];
    }

    public function testInvalidChangelogIsNotOverwritten(): void
    {
        file_put_contents($this->directory.'/changelog.json', '<<<<<<< HEAD');
        self::assertStringContainsString('changelog.json', self::callMcp($this->directory, 'add_entry', ['type' => 'fix', 'message' => 'x'])['error']);
        self::assertSame('<<<<<<< HEAD', $this->content());
    }

    public function testListReleasesCountsModuleEntries(): void
    {
        self::assertSame([['version' => '0.9.0', 'name' => 'Old', 'date' => '2020-01-01 00:00:00', 'count' => 2]], self::callMcp($this->directory, 'list_releases'));
    }

    #[DataProvider('provideCreateReleaseMatchesArtisanCases')]
    public function testCreateReleaseMatchesArtisan(string $type, string $number, string $expected): void
    {
        $version = '{"major":1,"minor":0,"patch":0,"prerelease":"rc","prereleasenumber":'.$number.',"buildmetadata":null}';
        $entry = ['type' => 'fix', 'module' => 'Water', 'message' => 'file'];
        file_put_contents($this->directory.'/version.json', $version);
        self::putEntryFile('1.json', $entry, $this->directory.'/unreleased');
        file_put_contents(FileHandler::pathVersion(), $version);
        self::putEntryFile('1.json', $entry);
        self::putChangelog(self::CHANGELOG);

        self::assertSame(['success' => true, 'version' => $expected], self::callMcp($this->directory, 'create_release', ['name' => 'Test', 'type' => $type]));
        self::assertSame(0, $this->runCommand('changelog:release', ['--releasename' => 'Test', '--type' => $type])[0]);

        $withoutDate = static fn (string $content) => preg_replace('/"date": "[^"]*"/', '"date": ""', $content);
        self::assertSame($withoutDate($this->content()), $withoutDate(file_get_contents(FileHandler::pathChangelog())));
        self::assertArrayHasKey($expected, self::changelog());
        self::assertSame([], self::entryFiles($this->directory.'/unreleased'));
        self::assertSame([], self::entryFiles());
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string}>
     */
    public static function provideCreateReleaseMatchesArtisanCases(): iterable
    {
        yield 'patch' => ['patch', '0', '1.0.1'];

        yield 'minor' => ['minor', '3', '1.1.0'];

        yield 'major' => ['major', '0', '2.0.0'];

        yield 'rc' => ['rc', '1', '1.0.0.rc2'];

        yield 'rc with empty number' => ['rc', 'null', '1.0.0.rc1'];
    }

    public function testRejectedReleasesChangeNothing(): void
    {
        $version = file_get_contents($this->directory.'/version.json');
        foreach ([
            '1.0.1' => '{"unreleased":{"fix":[{"message":"x"}]},"1.0.1":{"name":"Old","date":"","release":true}}',
            'No unreleased entries' => '{"unreleased":{"name":"tbd","date":"","release":false}}',
        ] as $message => $content) {
            file_put_contents($this->directory.'/changelog.json', $content);
            $result = self::callMcp($this->directory, 'create_release', ['name' => 'x', 'type' => 'patch']);
            self::assertStringContainsString($message, $result['error']);
            self::assertSame($content, $this->content());
            self::assertSame($version, file_get_contents($this->directory.'/version.json'));
        }
    }

    public function testYamlFileKeepsItsFormat(): void
    {
        unlink($this->directory.'/version.json');
        file_put_contents($this->directory.'/version.yml', "major: 1\nminor: 0\npatch: 0\n");
        $environment = ['VERSION_PATH' => $this->directory.'/version.yml'];

        self::assertSame(['success' => true, 'version' => '1.1.0'], self::callMcp($this->directory, 'create_release', ['name' => 'x', 'type' => 'minor'], $environment));
        self::assertSame("major: 1\nminor: 1\npatch: 0\nprereleasenumber: 0\n", file_get_contents($this->directory.'/version.yml'));
        self::assertFileDoesNotExist($this->directory.'/version.json');
    }

    public function testDefaultPathSelectsTheVersionFile(): void
    {
        $directory = $this->directory.'/resources/.version';
        mkdir($directory, 0o777, true);
        $environment = ['VERSION_PATH' => false];

        self::assertStringContainsString('version.json', self::callMcp($this->directory, 'get_version', [], $environment)['error']);
        file_put_contents($directory.'/version.yml', "major: 1\nminor: 4\npatch: 0\n");
        self::assertSame(['version' => '1.4.0'], self::callMcp($this->directory, 'get_version', [], $environment));
        file_put_contents($directory.'/version.json', '{"major":2,"minor":0,"patch":0}');
        self::assertSame(['version' => '2.0.0'], self::callMcp($this->directory, 'get_version', [], $environment));
        self::assertSame(['success' => true, 'version' => '2.0.1'], self::callMcp($this->directory, 'create_release', ['name' => 'x', 'type' => 'patch'], $environment));
        self::assertSame("{\n  \"major\": 2,\n  \"minor\": 0,\n  \"patch\": 1,\n  \"prereleasenumber\": 0\n}\n", file_get_contents($directory.'/version.json'));
        self::assertSame("major: 1\nminor: 4\npatch: 0\n", file_get_contents($directory.'/version.yml'));
    }

    public function testOutdatedVersionPathIsRejected(): void
    {
        $version = file_get_contents($this->directory.'/version.json');
        foreach (['missing', 'existing'] as $state) {
            if ('existing' === $state) {
                file_put_contents($this->directory.'/version.yml', "major: 0\nminor: 0\npatch: 0\n");
            }
            foreach (['get_version' => [], 'create_release' => ['name' => 'x', 'type' => 'patch']] as $tool => $arguments) {
                $result = self::callMcp($this->directory, $tool, $arguments, ['VERSION_PATH' => $this->directory.'/version.yml']);
                self::assertStringContainsString($this->directory.'/version.json', $result['error']);
            }
        }
        self::assertSame($version, file_get_contents($this->directory.'/version.json'));
        self::assertSame(self::CHANGELOG, $this->content());
    }

    private function content(): string
    {
        return file_get_contents($this->directory.'/changelog.json');
    }
}
