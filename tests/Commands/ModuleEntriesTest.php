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

use Lightszentip\LaravelReleaseChangelogGenerator\Tests\TestCase;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use PHPUnit\Framework\Attributes\DataProvider;

class ModuleEntriesTest extends TestCase
{
    /**
     * @param array<string, mixed> $unreleased
     */
    #[DataProvider('provideSuggestReleaseEvaluatesModulesCases')]
    public function testSuggestReleaseEvaluatesModules(array $unreleased, string $expected): void
    {
        self::putChangelog(['unreleased' => $unreleased]);
        self::assertSame($expected, json_decode($this->runCommand('changelog:suggest-release', ['--json' => true])[1], true)['type']);
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function provideSuggestReleaseEvaluatesModulesCases(): iterable
    {
        $entry = [['message' => 'x']];

        yield 'feature in module' => [['modules' => [['name' => 'Energy', 'feat' => $entry]]], 'minor'];

        yield 'feature in associative module' => [['modules' => ['Energy' => ['feat' => $entry]]], 'minor'];

        yield 'breaking in module' => [['feat' => $entry, 'modules' => [['name' => 'Energy', 'breaking' => $entry]]], 'major'];

        yield 'empty type' => [['feat' => [], 'modules' => [['name' => 'Energy', 'fix' => $entry, 'breaking' => []]]], 'patch'];
    }

    public function testShowListAndMarkdownIncludeModules(): void
    {
        $version = [
            'name' => 'First',
            'date' => '2024-01-01 00:00:00',
            'release' => true,
            'feat' => [['message' => 'global']],
            'chore' => [],
            'modules' => [
                ['name' => 'Energy', 'fix' => [['message' => 'energy fix', 'issue' => '7']], 'docs' => []],
                'Water' => ['feat' => [['message' => 'water feature']]],
            ],
        ];
        self::putChangelog(['unreleased' => $version, '1.0.0' => $version]);

        foreach ([[], ['--ver' => '1.0.0']] as $arguments) {
            [$exitCode, $output] = $this->runCommand('changelog:show', $arguments);
            self::assertSame(0, $exitCode);
            foreach (['global', 'Energy', 'energy fix (#7)', 'Water', 'water feature'] as $text) {
                self::assertStringContainsString($text, $output);
            }
            self::assertStringNotContainsString('chore', $output);
            self::assertStringNotContainsString('docs', $output);
        }
        self::assertSame($version, json_decode($this->runCommand('changelog:show', ['--ver' => '1.0.0', '--json' => true])[1], true));
        self::assertSame(3, json_decode($this->runCommand('changelog:list', ['--json' => true])[1], true)[0]['count']);

        self::assertSame(0, $this->runCommand('changelog:generate-md')[0]);
        $markdown = file_get_contents(FileHandler::pathChangelogMd());
        self::assertStringContainsString('Modul: Energy', $markdown);
        self::assertStringContainsString('Modul: Water', $markdown);
        self::assertStringNotContainsString('Modul: 0', $markdown);
    }

    public function testAssociativeModulesAreNotConverted(): void
    {
        self::putChangelog('{"unreleased":{"name":"tbd","date":"","release":false,"modules":{"Energy":{"feat":[{"message":"a"}]}}}}');
        self::assertSame(0, $this->runCommand('changelog:add', ['--type' => 'fix', '--message' => 'b', '--module' => 'Energy'])[0]);
        self::assertChangelog('{"unreleased":{"name":"tbd","date":"","release":false,"modules":{"Energy":{"feat":[{"message":"a"}],"fix":[{"message":"b"}]}}}}');

        self::putEntryFile('1.json', ['type' => 'fix', 'module' => 'Energy', 'message' => 'c']);
        self::putEntryFile('2.json', ['type' => 'fix', 'module' => 'Water', 'message' => 'd']);
        self::assertSame(0, $this->runCommand('changelog:release', ['--releasename' => 'x'])[0]);
        self::assertSame(
            ['Energy' => ['feat' => [['message' => 'a']], 'fix' => [['message' => 'b'], ['message' => 'c']]], 0 => ['name' => 'Water', 'fix' => [['message' => 'd']]]],
            self::changelog()['1.0.1']['modules']
        );
    }
}
