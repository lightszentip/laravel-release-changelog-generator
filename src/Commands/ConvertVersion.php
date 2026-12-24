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

use Lightszentip\LaravelReleaseChangelogGenerator\Util\Constants;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\VersionStorage;

/** @psalm-api */
class ConvertVersion extends BaseCommand
{
    protected $signature = 'changelog:convert-version';

    protected $description = 'Convert the deprecated version.yml to version.json';

    public function handle(): int
    {
        try {
            $converted = VersionStorage::convert(FileHandler::versionDirectory());
            // The instance could still use the deleted file
            app()->forgetInstance(Constants::APP_VERSION_HANDLING);

            if ($this->isJson()) {
                return $this->outputJson(['success' => true, 'converted' => $converted, 'path' => FileHandler::pathVersion()]);
            }
            if (!$converted) {
                $this->info('Nothing to convert, the project already uses '.FileHandler::pathVersion());

                return self::SUCCESS;
            }

            $this->info('Created '.FileHandler::pathVersion().' and deleted version.yml');
            $this->line('If you use the MCP server, check VERSION_PATH in .mcp.json. Scripts that read version.yml must be changed as well.');

            return self::SUCCESS;
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }
}
