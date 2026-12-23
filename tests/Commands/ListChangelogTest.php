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

use Illuminate\Support\Facades\Artisan;
use Lightszentip\LaravelReleaseChangelogGenerator\Tests\TestCase;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;

class ListChangelogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents(FileHandler::pathChangelog(), json_encode([
            'unreleased' => ['name' => 'tbd', 'date' => '', 'release' => false, 'feat' => [['message' => 'upcoming']]],
            '1.0.0' => ['name' => 'First Release', 'date' => '2024-01-01', 'release' => true, 'feat' => [['message' => 'a'], ['message' => 'b']], 'fix' => [['message' => 'c']]],
            '1.1.0' => ['name' => 'Second Release', 'date' => '2024-06-01', 'release' => true, 'feat' => [['message' => 'd']]],
        ]));
    }

    public function testHandleCommandSuccessfull(): void
    {
        $this->artisan('changelog:list')->assertOk();
    }

    public function testHandleCommandExcludesUnreleased(): void
    {
        $this->withoutMockingConsoleOutput()->artisan('changelog:list', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertIsArray($output);
        foreach ($output as $item) {
            self::assertNotSame('unreleased', $item['version']);
        }
    }

    public function testHandleCommandJsonStructure(): void
    {
        $this->withoutMockingConsoleOutput()->artisan('changelog:list', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertIsArray($output);
        self::assertCount(2, $output);
        $first = $output[0];
        self::assertArrayHasKey('version', $first);
        self::assertArrayHasKey('name', $first);
        self::assertArrayHasKey('date', $first);
        self::assertArrayHasKey('count', $first);
    }

    public function testHandleCommandSortedDescending(): void
    {
        $this->withoutMockingConsoleOutput()->artisan('changelog:list', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('1.1.0', $output[0]['version']);
        self::assertSame('1.0.0', $output[1]['version']);
    }

    public function testHandleCommandEntryCount(): void
    {
        $this->withoutMockingConsoleOutput()->artisan('changelog:list', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        $v100 = array_values(array_filter($output, fn ($r) => '1.0.0' === $r['version']))[0];
        self::assertSame(3, $v100['count']);
    }

    public function testHandleCommandEmptyChangelog(): void
    {
        file_put_contents(FileHandler::pathChangelog(), json_encode(['unreleased' => ['name' => 'tbd', 'date' => '', 'release' => false]]));
        $this->withoutMockingConsoleOutput()->artisan('changelog:list', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertIsArray($output);
        self::assertCount(0, $output);
    }
}
