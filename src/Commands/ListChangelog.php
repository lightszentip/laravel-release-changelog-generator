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
class ListChangelog extends BaseCommand
{
    protected $signature = 'changelog:list';

    protected $description = 'List all released versions';

    public function handle(): int
    {
        try {
            $releases = ChangelogEntries::releases($this->storage()->read());

            if ($this->isJson()) {
                return $this->outputJson($releases);
            }

            $this->table(
                ['Version', 'Name', 'Date', 'Entries'],
                array_map(fn (array $r) => [$r['version'], $r['name'], $r['date'], $r['count']], $releases)
            );

            return self::SUCCESS;
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }
}
