<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Util;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

/**
 * Util class for File Configs and handling.
 *
 * @since 0.1.0
 */
class FileHandler
{
    /**
     * Get path to changelog file.
     *
     * @param bool $checkFileExistsAndCreate default false
     */
    public static function pathChangelog(bool $checkFileExistsAndCreate = false): string
    {
        $path = Config::get('releasechangelog.path').\DIRECTORY_SEPARATOR.'.changes'.\DIRECTORY_SEPARATOR.'changelog.json';
        if ($checkFileExistsAndCreate && !file_exists($path)) {
            File::put($path, '');
        }

        return $path;
    }

    /**
     * Get path to the version file in use: version.json, or version.yml if only this file exists.
     *
     * @psalm-api
     */
    public static function pathVersion(): string
    {
        return VersionStorage::resolve(self::versionDirectory());
    }

    public static function versionDirectory(): string
    {
        return Config::get('releasechangelog.version_path').\DIRECTORY_SEPARATOR.'.version';
    }

    /**
     * Get path to markdown changelog file.
     *
     * Constructs the full file path to the CHANGELOG.md file by combining
     * the configured markdown path with the changelog filename.
     *
     * @return string The complete file path to the CHANGELOG.md file
     */
    public static function pathChangelogMd(): string
    {
        return Config::get('releasechangelog.markdown-path').\DIRECTORY_SEPARATOR.'CHANGELOG.md';
    }
}
