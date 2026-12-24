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
use Illuminate\Support\Facades\Artisan;
use Lightszentip\LaravelReleaseChangelogGenerator\ServiceProvider;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\Constants;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use Orchestra\Testbench\TestCase as Orchestra;
use Symfony\Component\Process\Process;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
        // Written by changelog:generate-md in other tests
        (new Filesystem())->delete(FileHandler::pathChangelogMd());
        // Laravel does not recompile a view that was changed in the same second
        $this->artisan('view:clear');
    }

    public function getEnvironmentSetUp($app): void {}

    protected static function entryDirectory(): string
    {
        return \dirname(FileHandler::pathChangelog()).\DIRECTORY_SEPARATOR.'unreleased';
    }

    /**
     * @param array<string, mixed>|string $content
     */
    protected static function putEntryFile(string $name, array|string $content, ?string $directory = null): string
    {
        $directory ??= self::entryDirectory();
        if (!is_dir($directory)) {
            mkdir($directory, 0o777, true);
        }
        $path = $directory.\DIRECTORY_SEPARATOR.$name;
        file_put_contents($path, \is_string($content) ? $content : json_encode($content));

        return $path;
    }

    /**
     * @return list<string>
     */
    protected static function entryFiles(?string $directory = null): array
    {
        $files = glob(($directory ?? self::entryDirectory()).\DIRECTORY_SEPARATOR.'*.json');

        return array_map('basename', false === $files ? [] : $files);
    }

    /**
     * @param array<string, mixed>|string $content
     */
    protected static function putChangelog(array|string $content): void
    {
        file_put_contents(FileHandler::pathChangelog(), \is_string($content) ? $content : json_encode($content));
    }

    /**
     * Replaces version.json with the deprecated version.yml.
     */
    protected static function putYamlVersion(string $version = '1.0.0'): string
    {
        [$major, $minor, $patch] = explode('.', $version);
        $directory = FileHandler::versionDirectory();
        (new Filesystem())->delete($directory.'/version.json');
        file_put_contents($directory.'/version.yml', "# Comment\nlabel: v\nmajor: {$major}\nminor: {$minor}\npatch: {$patch}\nprerelease: rc\nprereleasenumber: 0\nbuildmetadata:\ntimestamp:\n  date:\n  timestamp:\n");
        app()->forgetInstance(Constants::APP_VERSION_HANDLING);

        return $directory.'/version.yml';
    }

    /**
     * @return array<string, mixed>
     */
    protected static function changelog(): array
    {
        return json_decode(file_get_contents(FileHandler::pathChangelog()), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Compares the changelog data and ignores release dates.
     */
    protected static function assertChangelog(string $expectedJson): void
    {
        self::assertSame(
            json_decode($expectedJson, true, 512, JSON_THROW_ON_ERROR),
            array_map(static fn (array $version) => array_replace($version, ['date' => '']), self::changelog())
        );
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array{0: int, 1: string} exit code and output
     */
    protected function runCommand(string $command, array $arguments = []): array
    {
        $exitCode = $this->withoutMockingConsoleOutput()->artisan($command, $arguments);

        return [$exitCode, trim(Artisan::output())];
    }

    /**
     * Calls a tool of bin/changelog-mcp in a separate process.
     *
     * @param array<string, mixed>  $arguments
     * @param array<string, string> $environment
     *
     * @return array<string, mixed> tool result, or ['error' => message]
     */
    protected static function callMcp(string $directory, string $tool, array $arguments = [], array $environment = []): array
    {
        $process = new Process(
            [PHP_BINARY, \dirname(__DIR__).'/bin/changelog-mcp'],
            $directory,
            $environment + [
                'CHANGELOG_PATH' => $directory.'/changelog.json',
                'VERSION_PATH' => $directory.'/version.json',
                'CHANGELOG_UNRELEASED_MODE' => false,
                'CHANGELOG_ALLOWED_TYPES' => false,
            ],
            json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => $arguments]])."\n"
        );
        $process->mustRun();
        $response = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);

        return isset($response['error'])
            ? ['error' => $response['error']['message']]
            : json_decode($response['result']['content'][0]['text'], true, 512, JSON_THROW_ON_ERROR);
    }

    protected function getPackageProviders($app): array
    {
        // changelog.json
        if (file_exists(resource_path('.changes'))) {
            (new Filesystem())->deleteDirectory(resource_path('.changes'));
        }
        if (file_exists(resource_path('views'))) {
            array_map('unlink', glob(resource_path('views').\DIRECTORY_SEPARATOR.'*.*'));
            array_map('unlink', glob(resource_path('views').\DIRECTORY_SEPARATOR.'errors'.\DIRECTORY_SEPARATOR.'*.*'));
            if (file_exists(resource_path('views').\DIRECTORY_SEPARATOR.'errors')) {
                rmdir(resource_path('views').\DIRECTORY_SEPARATOR.'errors');
            }
            rmdir(resource_path('views'));
        }
        mkdir(resource_path('.changes'));
        mkdir(resource_path('views'));

        $res_path = __DIR__.\DIRECTORY_SEPARATOR.'..'.\DIRECTORY_SEPARATOR.'resources'.\DIRECTORY_SEPARATOR;
        copy(
            $res_path.'.changes'.\DIRECTORY_SEPARATOR.'changelog.json',
            resource_path('.changes'.\DIRECTORY_SEPARATOR.'changelog.json')
        );
        copy(
            $res_path.'views'.\DIRECTORY_SEPARATOR.'changelog-md.blade.php',
            resource_path('views'.\DIRECTORY_SEPARATOR.'changelog-md.blade.php')
        );

        // version.json
        if (file_exists(resource_path('.version'))) {
            array_map('unlink', glob(resource_path('.version').\DIRECTORY_SEPARATOR.'*.*'));
            rmdir(resource_path('.version'));
        }
        mkdir(resource_path('.version'));

        copy(
            __DIR__.''.\DIRECTORY_SEPARATOR.'..'.\DIRECTORY_SEPARATOR.'resources'.\DIRECTORY_SEPARATOR.'.version'.\DIRECTORY_SEPARATOR.'version.json',
            resource_path('.version'.\DIRECTORY_SEPARATOR.'version.json')
        );

        return [
            ServiceProvider::class,
        ];
    }
}
