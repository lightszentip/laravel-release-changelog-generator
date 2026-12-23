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

class ShowChangelogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents(FileHandler::pathChangelog(), json_encode([
            'unreleased' => ['name' => 'tbd', 'date' => '', 'release' => false, 'feat' => [['message' => 'upcoming feature']]],
            '1.0.0' => ['name' => 'First Release', 'date' => '2024-01-01', 'release' => true, 'fix' => [['message' => 'bug fix']]],
        ]));
    }

    public function testHandleCommandUnreleasedDefault(): void
    {
        $this->artisan('changelog:show')->assertOk();
    }

    public function testHandleCommandUnreleasedFlag(): void
    {
        $this->artisan('changelog:show --unreleased')->assertOk();
    }

    public function testHandleCommandSpecificVersion(): void
    {
        $this->artisan('changelog:show --ver=1.0.0')->assertOk();
    }

    public function testHandleCommandVersionNotFound(): void
    {
        $this->artisan('changelog:show --ver=9.9.9')->assertFailed();
    }

    public function testHandleCommandUnreleasedJson(): void
    {
        $this->withoutMockingConsoleOutput()->artisan('changelog:show', ['--unreleased' => true, '--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertIsArray($output);
        self::assertArrayHasKey('feat', $output);
        self::assertSame('upcoming feature', $output['feat'][0]['message']);
    }

    public function testHandleCommandVersionJson(): void
    {
        $this->withoutMockingConsoleOutput()->artisan('changelog:show', ['--ver' => '1.0.0', '--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertIsArray($output);
        self::assertSame('First Release', $output['name']);
        self::assertArrayHasKey('fix', $output);
    }

    public function testHandleCommandVersionNotFoundJson(): void
    {
        $this->withoutMockingConsoleOutput()->artisan('changelog:show', ['--ver' => '9.9.9', '--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertArrayHasKey('error', $output);
    }
}
