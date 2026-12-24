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

use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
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

            $view = $this->createView(['changelog' => $changelogData]);
            if (null === $view) {
                $msg = 'Markdown view file not found: '.Config::get('releasechangelog.markdown-view-path').\DIRECTORY_SEPARATOR.'changelog-md.blade.php';

                return $this->isJson() ? $this->errorJson($msg) : $this->failure($msg);
            }
            $markdown = $view->render();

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

    /**
     * Uses the view in the configured path. By default, this is the published view in resources/views
     * or, if it was not published, the view of the package.
     *
     * @param array<string, mixed> $data
     */
    private function createView(array $data): ?ViewContract
    {
        $path = rtrim((string) Config::get('releasechangelog.markdown-view-path'), '/\\');
        $isDefault = '' === $path || '.' === $path;

        $name = $isDefault ? 'changelog-md' : $path.'/changelog-md';
        if (View::exists($name)) {
            return View::make($name, $data);
        }

        $file = ($isDefault ? '.' : $path).\DIRECTORY_SEPARATOR.'changelog-md.blade.php';
        if (file_exists($file)) {
            return View::file($file, $data);
        }

        return $isDefault ? View::make('releasechangelog::changelog-md', $data) : null;
    }
}
