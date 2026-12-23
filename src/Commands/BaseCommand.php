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
use Symfony\Component\Console\Input\InputOption;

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
