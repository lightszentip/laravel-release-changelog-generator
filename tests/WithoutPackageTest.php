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
use Illuminate\Support\Facades\Blade;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Shows version and changelog like an application in production, if the package is only a development dependency.
 */
class WithoutPackageTest extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
        self::assertFalse($this->app->bound('releasechangelog.version'));
        $this->deleteDataFiles();
        mkdir(resource_path('.version'));
        mkdir(resource_path('.changes'));
    }

    protected function tearDown(): void
    {
        $this->deleteDataFiles();
        parent::tearDown();
    }

    public function testVersion(): void
    {
        copy(\dirname(__DIR__).'/resources/.version/version.json', resource_path('.version/version.json'));
        self::assertSame('1.0.0', $this->render('version'));

        file_put_contents(resource_path('.version/version.json'), '{"major":1,"minor":2,"patch":0}');
        self::assertSame('1.2.0', $this->render('version'));
    }

    public function testChangelog(): void
    {
        file_put_contents(resource_path('.changes/changelog.json'), json_encode([
            'unreleased' => ['name' => 'tbd', 'date' => '', 'release' => false, 'feat' => [['message' => 'Secret']]],
            '1.9.0' => ['name' => 'Old', 'date' => '2026-01-01 00:00:00', 'release' => true, 'modules' => ['Energy' => ['fix' => [['message' => 'Object form']]]]],
            '1.10.0' => [
                'name' => 'New', 'date' => '2026-02-01 00:00:00', 'release' => true,
                'feat' => [['message' => '<script>alert(1)</script>']], 'fix' => [],
                'modules' => [['name' => 'Water', 'fix' => [['message' => 'List form', 'issue' => '42']]]],
            ],
        ]));
        $html = $this->render('changelog');

        self::assertStringNotContainsString('Secret', $html);
        self::assertStringNotContainsString('<script>', $html);
        preg_match_all('~<(h\d|li)>(.*?)</~', $html, $matches);
        self::assertSame([
            '1.10.0 – New', 'Feat', '&lt;script&gt;alert(1)&lt;/script&gt;', 'Water', 'Fix', 'List form',
            '1.9.0 – Old', 'Energy', 'Fix', 'Object form',
        ], $matches[2]);
    }

    public function testBothExamplesOnOnePage(): void
    {
        file_put_contents(resource_path('.version/version.json'), '{"major":1,"minor":2,"patch":0}');
        file_put_contents(resource_path('.changes/changelog.json'), '{"1.2.0":{"name":"New","date":"","release":true,"fix":[{"message":"Fixed"}]}}');
        $html = $this->render('version', 'changelog');
        self::assertStringStartsWith('1.2.0', $html);
        self::assertStringContainsString('<li>Fixed</li>', $html);
    }

    public function testChangelogWithoutReleases(): void
    {
        copy(\dirname(__DIR__).'/resources/.changes/changelog.json', resource_path('.changes/changelog.json'));
        self::assertSame('', $this->render('changelog'));
    }

    public function testPublishedConfigDoesNotNeedThePackage(): void
    {
        $path = \dirname(__DIR__).'/config/config.php';
        self::assertStringNotContainsString('Lightszentip', file_get_contents($path));
        self::assertSame(resource_path(), (require $path)['version_path']);
    }

    public function testReadmeContainsTheTestedExamples(): void
    {
        $readme = file_get_contents(\dirname(__DIR__).'/README.md');
        foreach (['version', 'changelog'] as $example) {
            self::assertStringContainsString("```blade\n".file_get_contents(__DIR__."/Fixtures/{$example}.blade.php").'```', $readme);
        }
    }

    protected function getPackageProviders($app): array
    {
        return [];
    }

    private function render(string ...$examples): string
    {
        return trim(Blade::render(implode('', array_map(static fn (string $example) => file_get_contents(__DIR__."/Fixtures/{$example}.blade.php"), $examples))));
    }

    private function deleteDataFiles(): void
    {
        $filesystem = new Filesystem();
        $filesystem->deleteDirectory(resource_path('.version'));
        $filesystem->deleteDirectory(resource_path('.changes'));
    }
}
