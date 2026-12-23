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

class AddChangelogTest extends TestCase
{
    #[Test]
    public function testHandleCommand(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:add', ['--type' => 'feat', '--message' => 'first impl'])
        ;
        // capture the text output from the command
        $result = Artisan::output();
        // use standard text assertions
        self::assertSame('', $result);

        self::assertSame(
            file_get_contents(FileHandler::pathChangelog()),
            '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[{"message":"first impl"}]}}'
        );
    }

    #[Test]
    public function testHandleCommandSuccessfull(): void
    {
        $this->artisan('changelog:add  --type="feat" --message="My First impl"')
            ->assertOk()
        ;
    }

    #[Test]
    public function testHandleCommandWithQuestionCheck(): void
    {
        $this->artisan('changelog:add')
            ->expectsQuestion('What is type ?', 'feat')
            ->expectsQuestion('What is message ?', 'My fist impl')
            ->assertOk()
        ;

        self::assertSame(
            file_get_contents(FileHandler::pathChangelog()),
            '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[{"message":"My fist impl"}]}}'
        );
    }

    #[Test]
    public function testHandleCommandWihtouArgs(): void
    {
        $this->artisan('changelog:add')
            ->expectsQuestion('What is type ?', null)
            ->assertFailed()
        ;

        self::assertSame(
            file_get_contents(FileHandler::pathChangelog()),
            ''
        );
    }

    #[Test]
    public function testHandleCommandWithModule(): void
    {
        $this->artisan('changelog:add --type="feat" --message="module feature" --module="modA"')
            ->assertOk()
        ;
        $expected = '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[],"modules":[{"name":"modA","feat":[{"message":"module feature"}]}]}}';
        self::assertSame(
            file_get_contents(FileHandler::pathChangelog()),
            $expected
        );
    }

    #[Test]
    public function testHandleCommandWithModuleAndExistingType(): void
    {
        $this->artisan('changelog:add --type="feat" --message="feature 1" --module="modA"')->assertOk();
        $this->artisan('changelog:add --type="feat" --message="feature 2" --module="modB"')->assertOk();
        $expected = '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[],"modules":[{"name":"modA","feat":[{"message":"feature 1"}]},{"name":"modB","feat":[{"message":"feature 2"}]}]}}';
        self::assertSame(
            file_get_contents(FileHandler::pathChangelog()),
            $expected
        );
    }

    #[Test]
    public function testHandleCommandWithModuleAndWithoutModule(): void
    {
        $this->artisan('changelog:add --type="feat" --message="feature without module"')->assertOk();
        $this->artisan('changelog:add --type="feat" --message="feature with module" --module="modA"')->assertOk();
        $actual = file_get_contents(FileHandler::pathChangelog());
        $actual = str_replace("\r", '', $actual);
        $expected = '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[{"message":"feature without module"}],"modules":[{"name":"modA","feat":[{"message":"feature with module"}]}]}}';
        self::assertSame($expected, $actual);
    }

    #[Test]
    public function testHandleCommandWithSameModuleMultipleItems(): void
    {
        $this->artisan('changelog:add --type="feat" --message="first" --module="modA"')->assertOk();
        $this->artisan('changelog:add --type="feat" --message="second" --module="modA"')->assertOk();
        $expected = '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[],"modules":[{"name":"modA","feat":[{"message":"first"},{"message":"second"}]}]}}';
        self::assertSame(
            file_get_contents(FileHandler::pathChangelog()),
            $expected
        );
    }

    #[Test]
    public function testHandleCommandWithJsonFlag(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:add', ['--type' => 'feat', '--message' => 'json test', '--json' => true])
        ;
        $output = json_decode(trim(Artisan::output()), true);
        self::assertTrue($output['success']);
        self::assertSame('feat', $output['type']);
        self::assertSame('json test', $output['message']);
    }
}
