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

class SuggestReleaseTest extends TestCase
{
    public function testOnlyFixSuggestsPatch(): void
    {
        $this->setUnreleased(['fix' => ['bug fixed']]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('patch', $output['type']);
    }

    public function testFeatSuggestsMinor(): void
    {
        $this->setUnreleased(['feat' => ['new feature']]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('minor', $output['type']);
    }

    public function testFeatureSuggestsMinor(): void
    {
        $this->setUnreleased(['feature' => ['another feature']]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('minor', $output['type']);
    }

    public function testBreakingSuggestsMajor(): void
    {
        $this->setUnreleased(['breaking' => ['removed api']]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('major', $output['type']);
    }

    public function testBreakingWinsOverFeat(): void
    {
        $this->setUnreleased(['feat' => ['new feature'], 'breaking' => ['removed api']]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('major', $output['type']);
    }

    public function testEmptyUnreleasedSuggestsPatch(): void
    {
        $this->setUnreleased([]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('patch', $output['type']);
    }

    public function testChoreOnlySuggestsPatch(): void
    {
        $this->setUnreleased(['chore' => ['updated dependencies']]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertSame('patch', $output['type']);
    }

    public function testJsonOutputHasReason(): void
    {
        $this->setUnreleased(['fix' => ['bug']]);
        $this->withoutMockingConsoleOutput()->artisan('changelog:suggest-release', ['--json' => true]);
        $output = json_decode(trim(Artisan::output()), true);
        self::assertArrayHasKey('type', $output);
        self::assertArrayHasKey('reason', $output);
        self::assertNotEmpty($output['reason']);
    }

    public function testTextOutputSuccessfull(): void
    {
        $this->setUnreleased(['fix' => ['bug']]);
        $this->artisan('changelog:suggest-release')->assertOk();
    }

    private function setUnreleased(array $types): void
    {
        $unreleased = ['name' => 'tbd', 'date' => '', 'release' => false];
        foreach ($types as $type => $messages) {
            $unreleased[$type] = array_map(fn (string $m) => ['message' => $m], $messages);
        }
        file_put_contents(FileHandler::pathChangelog(), json_encode(['unreleased' => $unreleased]));
    }
}
