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
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Lightszentip\LaravelReleaseChangelogGenerator\Tests\TestCase;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;

class GenerateChangelogMdCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents(FileHandler::pathChangelog(), '{"unreleased":{"name":"tbd","date":"","release":false,"feat":[{"message":"first impl"}]}}');
    }

    public function testHandleCommand(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:generate-md')
        ;
        $result = Artisan::output();
        $result = str_replace("\r", '', $result);
        self::assertSame('', $result);
    }

    public function testHandleCommandSuccessfull(): void
    {
        $this->artisan('changelog:generate-md')->assertOk();
    }

    public function testHandleCommandWithJsonFlag(): void
    {
        $this->withoutMockingConsoleOutput()
            ->artisan('changelog:generate-md', ['--json' => true])
        ;
        $output = json_decode(trim(Artisan::output()), true);
        self::assertTrue($output['success']);
    }

    public function testHandleCommandWithCustomPath(): void
    {
        $old_path = Config::get('releasechangelog.markdown-path');
        $target_path = $old_path.\DIRECTORY_SEPARATOR.'public';
        Config::set('releasechangelog.markdown-path', $target_path);
        self::assertStringContainsString($target_path, FileHandler::pathChangelogMd());
        $this->artisan('changelog:generate-md')->assertOk();
        $result = File::get(FileHandler::pathChangelogMd());
        $result = str_replace("\r", '', $result);
        $this->compare_template($result);
    }

    public function testMissingCustomViewIsReported(): void
    {
        Config::set('releasechangelog.markdown-view-path', 'abc');
        [$exitCode, $output] = $this->runCommand('changelog:generate-md');
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('abc', $output);
    }

    public function testPublishedViewIsUsedByDefault(): void
    {
        File::put(resource_path('views/changelog-md.blade.php'), 'published');
        self::assertSame('published', $this->generate());
    }

    public function testViewOfThePackageIsUsedIfNoneIsPublished(): void
    {
        $published = $this->generate();
        File::delete(resource_path('views/changelog-md.blade.php'));
        File::delete(FileHandler::pathChangelogMd());
        self::assertSame($published, $this->generate());
    }

    public function testCustomViewPath(): void
    {
        File::ensureDirectoryExists(resource_path('templates'));
        File::put(resource_path('templates/changelog-md.blade.php'), 'custom');
        File::ensureDirectoryExists(resource_path('views/sub'));
        File::put(resource_path('views/sub/changelog-md.blade.php'), 'view name');

        try {
            Config::set('releasechangelog.markdown-view-path', resource_path('templates'));
            self::assertSame('custom', $this->generate());
            Config::set('releasechangelog.markdown-view-path', 'sub');
            self::assertSame('view name', $this->generate());
        } finally {
            File::deleteDirectory(resource_path('templates'));
            File::deleteDirectory(resource_path('views/sub'));
        }
    }

    public function testHandleCommandWithGenerateCorrectFile(): void
    {
        $this->artisan('changelog:generate-md')->assertOk();
        $result = File::get(FileHandler::pathChangelogMd());
        $result = str_replace("\r", '', $result);
        $this->compare_template($result);
    }

    public function testHandleCommandWithGenerateCorrectFileWithOrderedVersions(): void
    {
        file_put_contents(
            FileHandler::pathChangelog(),
            json_encode([
                '1.0.1' => [
                    'name' => 'Version 1.0.1',
                    'date' => '',
                    'release' => true,
                    'Added' => [
                        ['message' => 'Added something'],
                    ],
                ],
                '1.0.9' => [
                    'name' => 'Version 1.0.9',
                    'date' => '',
                    'release' => true,
                    'Added' => [
                        ['message' => 'Added something 9'],
                    ],
                ],
                '1.0.11' => [
                    'name' => 'Version 1.0.11',
                    'date' => '',
                    'release' => true,
                    'Added' => [
                        ['message' => 'Added something 11'],
                    ],
                ],
            ])
        );
        $this->artisan('changelog:generate-md')->assertOk();
        $result = File::get(FileHandler::pathChangelogMd());
        $result = str_replace("\r", '', $result);
        $this->compare_template_ordered($result);
    }

    public function testHandleCommandWithModules(): void
    {
        // Changelog mit globalen und Modul-Items
        $changelog = [
            'unreleased' => [
                'name' => 'tbd',
                'date' => '',
                'release' => false,
                'added' => [
                    ['message' => 'Globale Änderung 1'],
                    ['message' => 'Globale Änderung 2'],
                ],
                'modules' => [
                    'User' => [
                        'fixed' => [
                            ['message' => 'Fehler im User-Modul behoben'],
                            ['message' => 'Validierung verbessert'],
                        ],
                        'added' => [
                            ['message' => 'Neues Feld im User-Modul'],
                        ],
                    ],
                    'Payment' => [
                        'changed' => [
                            ['message' => 'Zahlungslogik angepasst'],
                        ],
                    ],
                ],
            ],
        ];
        file_put_contents(FileHandler::pathChangelog(), json_encode($changelog));
        $this->artisan('changelog:generate-md')->assertOk();
        $result = file_get_contents(FileHandler::pathChangelogMd());
        $result = str_replace("\r", '', $result);
        $expected = file_get_contents(__DIR__.'/changelog-md.blade.modules.expected');
        self::assertSame(trim($expected), trim($result));
    }

    private function generate(): string
    {
        [$exitCode, $output] = $this->runCommand('changelog:generate-md');
        self::assertSame(0, $exitCode, $output);

        return File::get(FileHandler::pathChangelogMd());
    }

    private function compare_template(string $result): void
    {
        $result = str_replace("\r", '', $result);
        $expected = file_get_contents(__DIR__.'/changelog-md.blade.php.expected');
        $expected = str_replace("\r", '', $expected);
        // Remove all blank lines and trim
        $result = preg_replace('/^\s*\n/m', '', $result);
        $expected = preg_replace('/^\s*\n/m', '', $expected);
        self::assertSame(trim($expected), trim($result));
    }

    private function compare_template_ordered(string $result): void
    {
        $result = str_replace("\r", '', $result);
        $expected = file_get_contents(__DIR__.'/changelog-md.blade.ordered.expected');
        $expected = str_replace("\r", '', $expected);
        $result = preg_replace('/^\s*\n/m', '', $result);
        $expected = preg_replace('/^\s*\n/m', '', $expected);
        self::assertSame(trim($expected), trim($result));
    }
}
