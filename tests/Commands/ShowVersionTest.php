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

class ShowVersionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents(FileHandler::pathChangelog(), '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[{"message":"first impl"}]}}');
    }

    public function testHandleCommand(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:show-version')
        ;
        // capture the text output from the command
        $result = Artisan::output();
        // use standard text assertions
        $result = str_replace("\r", '', $result);
        self::assertSame("1.0.0 [] \n", $result);
    }

    public function testHandleCommandSuccessfull(): void
    {
        $this->artisan('changelog:show-version')->expectsOutput('1.0.0 [] ')
            ->assertOk()
        ;
    }

    public function testHandleCommandWithArgsSuccessfull(): void
    {
        $this->artisan('changelog:show-version --format="version"')->expectsOutput('1.0.0')
            ->assertOk()
        ;
    }

    public function testHandleCommandWithArgsZeroPrereleasenumber(): void
    {
        $this->artisan('changelog:release --releasename="fooBar 2" --type="rc"')
            ->assertOk()
        ;

        $this->artisan('changelog:show-version --format="min"')->expectsOutput('1.0.0[rc1]')
            ->assertOk()
        ;
    }

    public function testHandleCommandWithJsonFlag(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:show-version', ['--json' => true])
        ;
        $output = json_decode(trim(Artisan::output()), true);
        self::assertArrayHasKey('version', $output);
        self::assertNotEmpty($output['version']);
    }

    public function testHandleCommandWithFormatAndJsonFlag(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:show-version', ['--format' => 'version', '--json' => true])
        ;
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('1.0.0', $output['version']);
    }
}
