<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Logic;

use Illuminate\Support\Facades\Config;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\Constants;

/** @psalm-api */
class Version
{
    public const array REPLACE_VALUE = ['{major}', '{minor}', '{patch}', '{prerelease}', '{prereleasenumber}', '{buildmetadata}', '{date}', '{timestamp}'];

    /**
     * Generates a formatted version string based on the specified format type.
     *
     * This method retrieves version information and applies formatting rules to create
     * a version string according to predefined format templates. It handles prerelease
     * versions by conditionally removing prerelease components when the prerelease
     * number is zero or when prerelease mode is disabled in configuration.
     *
     * @param string $type The format type key used to lookup the version format template
     *                     from the 'releasechangelog.version_formats' configuration
     *
     * @return string The formatted version string based on the specified type, or
     *                'not defined' if the format type doesn't exist in configuration
     */
    public function showVersion(string $type): string
    {
        return $this->format($type, app(Constants::APP_VERSION_HANDLING)->getContent(), (bool) Config::get('releasechangelog.prerelease', true));
    }

    /**
     * Version key in changelog.json. It always contains the prerelease part, otherwise
     * a release candidate and the final version would have the same key.
     *
     * @param array<string, mixed> $version content of the version file
     */
    public function changelogKey(array $version, string $format = 'changelogversion'): string
    {
        return $this->format($format, $version, true);
    }

    /**
     * @param array<string, mixed> $version
     */
    private function format(string $type, array $version, bool $showPrerelease): string
    {
        $format = Config::get('releasechangelog.version_formats')[$type] ?? null;
        if (null === $format) {
            return 'not defined';
        }

        $prereleaseNumber = $version['prereleasenumber'] ?? null;
        if (0 === $prereleaseNumber || !$showPrerelease) {
            $format = str_replace(['[{prerelease}{prereleasenumber}]', '.{prerelease}{prereleasenumber}', '-{prerelease}{prereleasenumber}'], '', $format);
        }

        return str_replace(self::REPLACE_VALUE, [
            $version['major'],
            $version['minor'],
            $version['patch'],
            $version['prerelease'] ?? '',
            $prereleaseNumber ?? '',
            $version['buildmetadata'] ?? '',
            $version['timestamp']['date'] ?? '',
            $version['timestamp']['timestamp'] ?? '',
        ], $format);
    }
}
