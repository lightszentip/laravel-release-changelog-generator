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

class UpdateVersionTest extends TestCase
{
    public function testHandleCommand(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:update-version', ['--type' => 'patch'])
        ;
        // capture the text output from the command
        $result = Artisan::output();
        // use standard text assertions
        $result = str_replace("\r", '', $result);
        if (windows_os()) {
            self::assertSame('Current Version: 1.0.1 [] '.time()."\n", $result);
        } else {
            self::assertSame('Current Version: 1.0.1 [] '.time()."\n", $result);
        }
    }

    public function testHandleCommandWihtouArgs(): void
    {
        $this->artisan('changelog:update-version')
            ->expectsQuestion('What is type ?', null)
            ->assertFailed()
        ;
    }

    public function testHandleCommandSuccessfull(): void
    {
        $this->artisan('changelog:update-version  --type="rc"')
            ->assertOk()
        ;

        $expected = "{\n  \"label\": \"v\",\n  \"major\": 1,\n  \"minor\": 0,\n  \"patch\": 0,\n  \"prerelease\": \"rc\",\n  \"prereleasenumber\": 1,\n  \"buildmetadata\": null,\n"
            ."  \"timestamp\": {\n    \"date\": \"".date('Y-m-d H:i')."\",\n    \"timestamp\": ".time()."\n  }\n}\n";
        self::assertSame($expected, file_get_contents(FileHandler::pathVersion()));
    }

    public function testHandleCommandWithJsonFlag(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:update-version', ['--type' => 'patch', '--json' => true])
        ;
        $output = json_decode(trim(Artisan::output()), true);
        self::assertArrayHasKey('version', $output);
        self::assertNotEmpty($output['version']);
    }
}
