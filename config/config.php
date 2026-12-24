<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

return [
    // Path where the changelog file exists or should create
    'path' => resource_path(),
    'version_path' => resource_path(),

    // Type of version mode change
    // 'version_mode' => 'increment', # or 'increment',

    // Version default format
    'version_format_default' => 'version {major}.{minor}.{patch}.{prerelease}{prereleasenumber} [{buildmetadata}] (timestamp {timestamp})',

    'version_formats' => [
        'full' => '{major}.{minor}.{patch} [{buildmetadata}] {timestamp}',
        'changelogversion' => '{major}.{minor}.{patch}.{prerelease}{prereleasenumber}',
        'min' => '{major}.{minor}.{patch}[{prerelease}{prereleasenumber}]',
        'version' => '{major}.{minor}.{patch}',
        'minor' => '{minor}',
        'major' => '{major}',
        'patch' => '{patch}',
        'buildmetadata' => '{buildmetadata}',
        'commit' => '{commit}',
        'prerelease' => '{prerelease}{prereleasenumber}',
    ],

    // Where changelog:add writes new entries: 'single' (changelog.json) or 'files' (one file per entry in .changes/unreleased)
    'unreleased_mode' => 'single',

    // List of allowed types for new entries and entry files, null allows every type
    'allowed_types' => null,

    // Show the prerelease part in displayed versions, the version in changelog.json always contains it
    'prerelease' => true,

    'blade-directive' => 'releasechangelog',

    'markdown-path' => base_path(),

    // Directory with a custom changelog-md.blade.php, '.' uses the published view in resources/views or the view of the package
    'markdown-view-path' => '.'.DIRECTORY_SEPARATOR,
];
