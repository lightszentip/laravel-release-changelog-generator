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

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Lightszentip\LaravelReleaseChangelogGenerator\Logic\VersionHandling;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\ChangelogStorage;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\Constants;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\VersionStorage;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;

abstract class BaseCommand extends Command
{
    public function __construct()
    {
        parent::__construct();
    }

    /** @psalm-suppress CliOnlyCall Symfony's Command::configure() is not marked CLI-only, Artisan commands are */
    #[\Override]
    protected function configure(): void
    {
        parent::configure();
        $this->addOption('json', null, InputOption::VALUE_NONE, 'Output as JSON');
    }

    protected function getArgument(string $key, bool $optional = false): string
    {
        $result = $this->option($key);

        if (!$optional && null === $result) {
            $result = $this->ask('What is '.$key.' ?');
        }

        if (null === $result && $optional) {
            return '';
        }

        if (null === $result) {
            $this->error("No input for key: {$key}");

            throw new \InvalidArgumentException($key);
        }

        return $result;
    }

    protected function storage(): ChangelogStorage
    {
        $mode = Config::get('releasechangelog.unreleased_mode') ?? ChangelogStorage::MODE_SINGLE;
        $allowedTypes = Config::get('releasechangelog.allowed_types');
        if (null !== $allowedTypes && (!\is_array($allowedTypes) || $allowedTypes !== array_filter($allowedTypes, 'is_string'))) {
            throw new \InvalidArgumentException('The config key releasechangelog.allowed_types must be null or a list of strings');
        }

        return new ChangelogStorage(
            FileHandler::pathChangelog(),
            \is_string($mode) ? $mode : get_debug_type($mode),
            null === $allowedTypes ? null : array_values($allowedTypes)
        );
    }

    /**
     * @param array<string, mixed> $versionContent new content of the version file
     */
    protected function createRelease(string $name, array $versionContent): int
    {
        $this->reportOutdatedVersionFile();
        $versionHandling = app(Constants::APP_VERSION_HANDLING);
        $version = app(Constants::APP_VERSION);
        // The version key can contain the timestamp, so it must be set before the key is calculated
        $versionContent = VersionHandling::withCurrentTimestamp($versionContent);

        $this->storage()->release(
            $name,
            $version->changelogKey($versionContent),
            static fn () => $versionHandling->save($versionContent),
            static fn () => $versionHandling->restore()
        );

        if ($this->isJson()) {
            return $this->outputJson(['success' => true, 'version' => $version->showVersion(Constants::DEFAULT_FORMAT)]);
        }

        return self::SUCCESS;
    }

    /**
     * Writes a notice to stderr if the project still contains version.yml. Without a separate
     * error output, e.g. with Artisan::call(), nothing is written, because stdout can be JSON.
     */
    protected function reportOutdatedVersionFile(): void
    {
        $output = $this->output->getOutput();
        $yaml = FileHandler::versionDirectory().\DIRECTORY_SEPARATOR.VersionStorage::YAML_FILE;
        if (!$output instanceof ConsoleOutputInterface || !file_exists($yaml)) {
            return;
        }

        $output->getErrorOutput()->writeln(
            VersionStorage::isYaml(FileHandler::pathVersion())
                ? "Deprecated: {$yaml} will not be supported in version 2.0, run \"php artisan changelog:convert-version\""
                : "Warning: {$yaml} is ignored, because version.json exists. Delete the file"
        );
    }

    /** @param array<string, mixed> $data */
    protected function outputJson(array $data): int
    {
        $this->line(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }

    protected function errorJson(string $message): int
    {
        $this->line(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE));

        return self::FAILURE;
    }

    protected function isJson(): bool
    {
        return (bool) $this->option('json');
    }

    protected function failure(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
