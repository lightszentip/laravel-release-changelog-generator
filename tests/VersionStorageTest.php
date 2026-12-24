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

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Lightszentip\LaravelReleaseChangelogGenerator\ServiceProvider;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\Constants;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\VersionStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\ConsoleSectionOutput;
use Symfony\Component\Console\Output\OutputInterface;

class VersionStorageTest extends TestCase
{
    private const string UNRELEASED = '{"unreleased":{"name":"tbd","date":"","release":false,"fix":[{"message":"x"}]}}';

    public function testVersionFileInUse(): void
    {
        $directory = FileHandler::versionDirectory();
        self::assertSame($directory.'/version.json', FileHandler::pathVersion());
        $yaml = self::putYamlVersion();
        self::assertSame($yaml, FileHandler::pathVersion());
        file_put_contents($directory.'/version.json', '{}');
        self::assertSame($directory.'/version.json', FileHandler::pathVersion());
        array_map('unlink', [$yaml, $directory.'/version.json']);
        self::assertSame($directory.'/version.json', FileHandler::pathVersion());
    }

    public function testWritingKeepsUnknownKeysAndTheirOrder(): void
    {
        file_put_contents(FileHandler::pathVersion(), '{"url":"https://example.org/ü","patch":3,"major":1,"minor":1}');
        self::assertSame(0, $this->runCommand('changelog:update-version', ['--type' => 'minor'])[0]);

        $content = file_get_contents(FileHandler::pathVersion());
        self::assertStringStartsWith("{\n  \"url\": \"https://example.org/ü\",\n  \"patch\": 0,\n  \"major\": 1,\n  \"minor\": 2,\n", $content);
        self::assertStringEndsWith("}\n", $content);
    }

    public function testWritingKeepsPermissionsAndLeavesNoTemporaryFile(): void
    {
        chmod(FileHandler::pathVersion(), 0o640);
        self::assertSame(0, $this->runCommand('changelog:update-version', ['--type' => 'patch'])[0]);
        clearstatcache();
        self::assertSame(0o640, fileperms(FileHandler::pathVersion()) & 0o777);
        self::assertSame(['.', '..', 'version.json'], scandir(FileHandler::versionDirectory()));
    }

    public function testWritingWithoutAccessToTheDirectory(): void
    {
        chmod(FileHandler::versionDirectory(), 0o555);

        try {
            [$exitCode, $output] = $this->runCommand('changelog:update-version', ['--type' => 'patch']);
        } finally {
            chmod(FileHandler::versionDirectory(), 0o755);
        }
        self::assertSame(0, $exitCode, $output);
        self::assertSame(1, (new VersionStorage(FileHandler::pathVersion()))->read()['patch']);
    }

    public function testYamlFileKeepsWorking(): void
    {
        $yaml = self::putYamlVersion('1.4.0');
        self::putChangelog(self::UNRELEASED);
        self::assertSame('1.4.0', trim(Blade::render("@releasechangelog('version')")));

        [$exitCode, $output] = $this->runCommand('changelog:release', ['--releasename' => 'x', '--type' => 'minor']);
        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString("major: 1\nminor: 5\npatch: 0\n", file_get_contents($yaml));
        self::assertFileDoesNotExist(FileHandler::versionDirectory().'/version.json');
        self::assertArrayHasKey('1.5.0', self::changelog());
    }

    public function testYamlFileAcceptsQuotedNumbers(): void
    {
        file_put_contents(self::putYamlVersion(), "major: '1'\nminor: \"2\"\npatch: 3\n");
        self::assertSame([0, '1.2.3'], $this->runCommand('changelog:show-version', ['--format' => 'version']));
    }

    public function testYamlFileKeepsLeadingZeros(): void
    {
        $yaml = self::putYamlVersion();
        $content = "major: 2024\nminor: 08\npatch: 01\nprereleasenumber: 0\n";
        file_put_contents($yaml, $content);
        self::assertSame([0, '2024.08.01'], $this->runCommand('changelog:show-version', ['--format' => 'version']));

        [$exitCode, $output] = $this->runCommand('changelog:convert-version');
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('leading zeros', $output);
        self::assertSame($content, file_get_contents($yaml));
        self::assertSame(['.', '..', 'version.yml'], scandir(FileHandler::versionDirectory()));

        self::putChangelog(self::UNRELEASED);
        self::assertSame(0, $this->runCommand('changelog:release', ['--releasename' => 'x', '--type' => 'timestamp'])[0]);
        self::assertArrayHasKey('2024.08.01', self::changelog());
        self::assertSame('08', (new VersionStorage($yaml))->read()['minor']);

        self::assertSame(0, $this->runCommand('changelog:update-version', ['--type' => 'patch'])[0]);
        self::assertSame([0, '2024.08.2'], $this->runCommand('changelog:show-version', ['--format' => 'version']));
    }

    public function testJsonTakesPrecedence(): void
    {
        $yaml = self::putYamlVersion('1.1.0');
        $before = file_get_contents($yaml);
        file_put_contents(FileHandler::versionDirectory().'/version.json', '{"major":1,"minor":2,"patch":0}');

        self::assertSame([0, '1.2.0'], $this->runCommand('changelog:show-version', ['--format' => 'version']));
        self::assertSame(0, $this->runCommand('changelog:update-version', ['--type' => 'patch'])[0]);
        self::assertSame($before, file_get_contents($yaml));
    }

    /**
     * @param array<string, mixed> $arguments
     */
    #[DataProvider('provideOutdatedFileIsReportedOnStderrCases')]
    public function testOutdatedFileIsReportedOnStderr(string $command, array $arguments): void
    {
        self::putChangelog(self::UNRELEASED);
        self::assertSame('', $this->callWithStderr($command, $arguments)[1]);

        self::putChangelog(self::UNRELEASED);
        $yaml = self::putYamlVersion('4.0.0');
        [$stdout, $stderr] = $this->callWithStderr($command, $arguments);
        self::assertIsArray(json_decode($stdout, true), $stdout);
        self::assertStringContainsString($yaml, $stderr);
        self::assertStringContainsString('changelog:convert-version', $stderr);

        self::putChangelog(self::UNRELEASED);
        file_put_contents(FileHandler::versionDirectory().'/version.json', '{"major":5,"minor":0,"patch":0}');
        app()->forgetInstance(Constants::APP_VERSION_HANDLING);
        [$stdout, $stderr] = $this->callWithStderr($command, $arguments);
        self::assertIsArray(json_decode($stdout, true), $stdout);
        self::assertStringContainsString("{$yaml} is ignored", $stderr);
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function provideOutdatedFileIsReportedOnStderrCases(): iterable
    {
        yield 'release' => ['changelog:release', ['--releasename' => 'x', '--type' => 'patch', '--json' => true]];

        yield 'set-release' => ['changelog:set-release', ['--releasename' => 'x', '--versionnumber' => '9.0.0', '--json' => true]];

        yield 'update-version' => ['changelog:update-version', ['--type' => 'patch', '--json' => true]];
    }

    public function testInvalidFilesAreNotOverwritten(): void
    {
        self::putChangelog(self::UNRELEASED);
        foreach (['<<<<<<< HEAD', '', '[]', '{}', '{"major":1,"minor":0}', '{"major":"1","minor":0,"patch":0}', '{"major":-1,"minor":0,"patch":0}'] as $content) {
            file_put_contents(FileHandler::pathVersion(), $content);
            foreach ([
                ['changelog:release', ['--releasename' => 'x']],
                ['changelog:set-release', ['--releasename' => 'x', '--versionnumber' => '3.0.0']],
                ['changelog:update-version', ['--type' => 'patch']],
                ['changelog:show-version', []],
            ] as [$command, $arguments]) {
                [$exitCode, $output] = $this->runCommand($command, $arguments);
                self::assertSame(1, $exitCode, $command.$content);
                self::assertStringContainsString('version.json', $output);
                self::assertSame($content, file_get_contents(FileHandler::pathVersion()));
                self::assertSame(self::UNRELEASED, file_get_contents(FileHandler::pathChangelog()));
            }
        }
    }

    public function testMissingFileIsReported(): void
    {
        unlink(FileHandler::pathVersion());
        [$exitCode, $output] = $this->runCommand('changelog:show-version');
        self::assertSame(1, $exitCode);
        self::assertStringContainsString(FileHandler::versionDirectory().'/version.json', $output);
    }

    public function testConversion(): void
    {
        $yaml = self::putYamlVersion('1.4.2');
        self::assertSame([0, '1.4.2 []'], $this->runCommand('changelog:show-version'));

        [$exitCode, $output] = $this->runCommand('changelog:convert-version');
        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('VERSION_PATH', $output);
        self::assertFileDoesNotExist($yaml);
        self::assertSame(
            ['label' => 'v', 'major' => 1, 'minor' => 4, 'patch' => 2, 'prerelease' => 'rc', 'prereleasenumber' => 0, 'buildmetadata' => null, 'timestamp' => ['date' => null, 'timestamp' => null]],
            json_decode(file_get_contents(FileHandler::pathVersion()), true)
        );
        self::assertSame([0, '1.4.2 []'], $this->runCommand('changelog:show-version'));

        $before = file_get_contents(FileHandler::pathVersion());
        [$exitCode, $output] = $this->runCommand('changelog:convert-version');
        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Nothing to convert', $output);
        self::assertSame($before, file_get_contents(FileHandler::pathVersion()));
    }

    public function testConversionWithJsonFlagAndCustomPath(): void
    {
        $directory = sys_get_temp_dir().'/changelog-convert-'.bin2hex(random_bytes(4));
        mkdir($directory.'/.version', 0o777, true);
        Config::set('releasechangelog.version_path', $directory);
        self::putYamlVersion();

        try {
            foreach ([true, false] as $converted) {
                [$exitCode, $output] = $this->runCommand('changelog:convert-version', ['--json' => true]);
                self::assertSame(0, $exitCode);
                self::assertSame(['success' => true, 'converted' => $converted, 'path' => $directory.'/.version/version.json'], json_decode($output, true));
            }
        } finally {
            (new Filesystem())->deleteDirectory($directory);
        }
    }

    public function testFailedConversionChangesNothing(): void
    {
        $yaml = self::putYamlVersion();
        foreach (['major: [', 'text', "major: x\nminor: 0\npatch: 0\n", "major: 1\nminor: 0\npatch: 0\nlabel: \xB1\n"] as $content) {
            file_put_contents($yaml, $content);
            [$exitCode, $output] = $this->runCommand('changelog:convert-version');
            self::assertSame(1, $exitCode, $output);
            self::assertSame($content, file_get_contents($yaml));
            self::assertSame(['.', '..', 'version.yml'], scandir(FileHandler::versionDirectory()));
        }

        file_put_contents(FileHandler::versionDirectory().'/version.json', '{"major":2,"minor":0,"patch":0}');
        [$exitCode, $output] = $this->runCommand('changelog:convert-version', ['--json' => true]);
        self::assertSame(1, $exitCode);
        self::assertStringContainsString('version.yml', json_decode($output, true)['error']);
        self::assertStringContainsString('version.json', json_decode($output, true)['error']);
        self::assertSame($content, file_get_contents($yaml));
        self::assertSame('{"major":2,"minor":0,"patch":0}', file_get_contents(FileHandler::pathVersion()));

        array_map('unlink', [$yaml, FileHandler::pathVersion()]);
        self::assertSame(1, $this->runCommand('changelog:convert-version')[0]);
    }

    public function testPublishingCreatesTheVersionInNewProjects(): void
    {
        unlink(FileHandler::pathVersion());
        $this->publishResources();
        self::assertFileEquals(\dirname(__DIR__).'/resources/.version/version.json', FileHandler::pathVersion());
    }

    public function testPublishingDoesNotResetTheVersion(): void
    {
        self::putYamlVersion('1.4.0');
        $this->publishResources();
        self::assertSame(['.', '..', 'version.yml'], scandir(FileHandler::versionDirectory()));
        self::assertSame([0, '1.4.0'], $this->runCommand('changelog:show-version', ['--format' => 'version']));
    }

    private function publishResources(): void
    {
        ServiceProvider::$publishes = [];
        ServiceProvider::$publishGroups = [];
        (new ServiceProvider($this->app))->boot();
        self::assertSame(0, $this->runCommand('vendor:publish', ['--tag' => 'resources'])[0]);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array{0: string, 1: string} stdout and stderr
     */
    private function callWithStderr(string $command, array $arguments): array
    {
        $output = new class extends BufferedOutput implements ConsoleOutputInterface {
            private OutputInterface $error;

            public function getErrorOutput(): OutputInterface
            {
                return $this->error ??= new BufferedOutput();
            }

            public function setErrorOutput(OutputInterface $error): void
            {
                $this->error = $error;
            }

            public function section(): ConsoleSectionOutput
            {
                throw new \LogicException('Not supported');
            }
        };
        $this->withoutMockingConsoleOutput();
        self::assertSame(0, $this->app->make(Kernel::class)->call($command, $arguments, $output));

        return [$output->fetch(), $output->getErrorOutput()->fetch()];
    }
}
