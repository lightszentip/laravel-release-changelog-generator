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

use Lightszentip\LaravelReleaseChangelogGenerator\Util\ChangelogEntries;

/** @psalm-api */
class ShowChangelog extends BaseCommand
{
    protected $signature = 'changelog:show {--ver= : Specific version to show} {--unreleased : Show unreleased items (default)}';

    protected $description = 'Show changelog entries for a version or unreleased';

    public function handle(): int
    {
        try {
            $version = $this->option('ver');
            if ($version && 'unreleased' !== $version) {
                return $this->showVersion($this->storage()->read(), (string) $version);
            }

            return $this->showUnreleased($this->storage()->readUnreleased());
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }

    /**
     * @param array<array-key, mixed> $changelog
     */
    private function showVersion(array $changelog, string $version): int
    {
        if (!\array_key_exists($version, $changelog)) {
            $msg = "Version {$version} not found in changelog";

            return $this->isJson() ? $this->errorJson($msg) : $this->failure($msg);
        }

        /** @var array<string, mixed> $data */
        $data = $changelog[$version];

        if ($this->isJson()) {
            return $this->outputJson($data);
        }

        $this->info("Version: {$version} — {$data['name']} ({$data['date']})");
        $this->renderEntries($data);

        return self::SUCCESS;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private function showUnreleased(array $data): int
    {
        if ($this->isJson()) {
            return $this->outputJson($data);
        }

        if (0 === ChangelogEntries::count($data)) {
            $this->info('No unreleased entries');

            return self::SUCCESS;
        }

        $this->info('Unreleased changes:');
        $this->renderEntries($data);

        return self::SUCCESS;
    }

    /** @param array<array-key, mixed> $data */
    private function renderEntries(array $data): void
    {
        $this->renderTypes(ChangelogEntries::byType($data));
        foreach (ChangelogEntries::modules($data) as $module) {
            $this->line("<comment>Module {$module['name']}:</comment>");
            $this->renderTypes($module['types'], '  ');
        }
    }

    /** @param array<array-key, array<array-key, mixed>> $types */
    private function renderTypes(array $types, string $indent = ''): void
    {
        foreach ($types as $type => $entries) {
            $this->line("{$indent}<comment>{$type}:</comment>");
            foreach ($entries as $entry) {
                if (\is_array($entry) && isset($entry['message'])) {
                    $issue = isset($entry['issue']) ? " (#{$entry['issue']})" : '';
                    $this->line("{$indent}  - {$entry['message']}{$issue}");
                }
            }
        }
    }
}
