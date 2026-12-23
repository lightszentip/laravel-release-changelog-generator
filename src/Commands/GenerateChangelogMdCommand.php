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

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\ChangelogEntries;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;

/** @psalm-api */
class GenerateChangelogMdCommand extends BaseCommand
{
    protected $signature = 'changelog:generate-md';

    protected $description = 'Update CHANGELOG.md file';

    public function handle(): int
    {
        try {
            $changelogData = $this->storage()->readWithEntryFiles();
            uksort($changelogData, 'version_compare');
            $changelogData = array_reverse($changelogData, true);

            if (!file_exists(FileHandler::pathChangelogMd())) {
                File::put(FileHandler::pathChangelogMd(), '');
            }

            $viewPath = Config::get('releasechangelog.markdown-view-path').\DIRECTORY_SEPARATOR.'changelog-md.blade.php';
            if (!file_exists($viewPath)) {
                $msg = 'Markdown view file not found: '.$viewPath;

                return $this->isJson() ? $this->errorJson($msg) : $this->failure($msg);
            }

            $markdown = view(
                Config::get('releasechangelog.markdown-view-path').\DIRECTORY_SEPARATOR.'changelog-md',
                ['changelog' => $changelogData]
            )->render();

            // Without data, e.g. because of a wrong path, the existing history would be lost
            $current = File::get(FileHandler::pathChangelogMd());
            if (ChangelogEntries::isEmpty($changelogData) && '' !== trim($current) && $markdown !== $current) {
                $msg = 'No changelog data found in '.FileHandler::pathChangelog().', the existing file '.FileHandler::pathChangelogMd().' was not changed';

                return $this->isJson() ? $this->errorJson($msg) : $this->failure($msg);
            }

            File::put(FileHandler::pathChangelogMd(), $markdown);

            if ($this->isJson()) {
                return $this->outputJson(['success' => true]);
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }
}
