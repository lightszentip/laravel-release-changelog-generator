<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Commands;

use Illuminate\Support\Facades\Artisan;
use Lightszentip\LaravelReleaseChangelogGenerator\Tests\TestCase;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;

class SetReleaseChangelogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents(FileHandler::pathChangelog(), '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[{"message":"first impl"}]}}');
    }

    public function testHandleCommand(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:set-release', ['--releasename' => 'FooBar 1', '--versionnumber' => '1.3.2'])
        ;
        // capture the text output from the command
        $result = Artisan::output();
        // use standard text assertions
        self::assertSame('', $result);

        self::assertSame(
            '1.3.2',
            app('releasechangelog.version')->showVersion('min')
        );
    }

    public function testHandleCommandSuccessfull(): void
    {
        $this->artisan('changelog:set-release  --releasename="FooBar 1" --versionnumber="1.3.2"')->assertOk();
    }

    public function testHandleCommandWithQuestionCheck(): void
    {
        $this->artisan('changelog:set-release')
            ->expectsQuestion('What is releasename ?', 'fooBar 1')
            ->expectsQuestion('What is versionnumber ?', '2.4.1')
            ->assertOk()
        ;

        self::assertSame(
            preg_replace('/\"date\"\:\".*?\"\,/s', '"date":"",', file_get_contents(FileHandler::pathChangelog())),
            '{"unreleased":{"name":"tbd","date":"","release":false},"2.4.1":{"name":"fooBar 1","date":"","release":true,"feat":[{"message":"first impl"}]}}'
        );
    }

    public function testHandleCommandWihtouArgs(): void
    {
        $this->artisan('changelog:set-release')
            ->expectsQuestion('What is releasename ?', null)
            ->assertFailed()
        ;

        $this->artisan('changelog:set-release', ['--releasename' => 'FooBar 1'])
            ->expectsQuestion('What is versionnumber ?', null)
            ->assertFailed()
        ;

        self::assertSame(
            'label: v
major: 1
minor: 0
patch: 0
prerelease: rc
prereleasenumber: 0
buildmetadata:
timestamp:
  date:
  timestamp:
',
            file_get_contents(FileHandler::pathVersion())
        );
    }

    public function testHandleCommandWithJsonFlag(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:set-release', ['--releasename' => 'FooBar JSON', '--versionnumber' => '2.1.0', '--json' => true])
        ;
        $output = json_decode(trim(Artisan::output()), true);
        self::assertTrue($output['success']);
        self::assertArrayHasKey('version', $output);
    }
}
