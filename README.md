# Laravel Release Changelog Generator

[![Latest Version on Packagist](https://img.shields.io/packagist/v/lightszentip/laravel-release-changelog-generator.svg?style=flat-square)](https://packagist.org/packages/lightszentip/laravel-release-changelog-generator)
[![Total Downloads](https://img.shields.io/packagist/dt/lightszentip/laravel-release-changelog-generator.svg?style=flat-square)](https://packagist.org/packages/lightszentip/laravel-release-changelog-generator)
[![PHP-CS-Fixer](https://github.com/lightszentip/laravel-release-changelog-generator/actions/workflows/quality-check.yml/badge.svg?branch=main)](https://github.com/lightszentip/laravel-release-changelog-generator/actions/workflows/quality-check.yml)
[![Update Changelog GIT](https://github.com/lightszentip/laravel-release-changelog-generator/actions/workflows/update-changelog-main.yml/badge.svg)](https://github.com/lightszentip/laravel-release-changelog-generator/actions/workflows/update-changelog-main.yml)

**A deterministic changelog for Laravel, ready for AI agents.**

You and your AI agents add the entries. Plain PHP code turns them into versions, releases and a `CHANGELOG.md`. No LLM
writes or changes your changelog during a release, and nothing is guessed from commit messages: the same entries always
give the same result.

Use this package if you want to:

- manage your changelog and your version number in one place, with Artisan commands
- let AI agents add entries and create releases through fixed commands instead of editing files freely
- show your customers a changelog in your application, from a simple JSON file

```shell
php artisan changelog:add --type=feat --message="Export invoices as PDF"
php artisan changelog:release --releasename="Spring Release" --type=minor
php artisan changelog:generate-md
```

![Two entries are added, released as version 1.1.0 and written to CHANGELOG.md](https://raw.githubusercontent.com/lightszentip/laravel-release-changelog-generator/main/art/demo.gif)

## Features

- **Deterministic releases**: a release moves exactly the collected entries to a new version. Existing versions are never overwritten.
- **Version management**: semantic versioning with major, minor, patch and release candidates in `version.json`.
- **Ready for AI agents**: an [MCP server](#mcp-server) for Claude Code, Cursor and other tools.
- **Ready for pipelines**: every command supports [`--json`](#json-output), and `changelog:suggest-release` suggests the next version type.
- **Single file or one file per entry**: keep all entries in one `changelog.json`, or store [each entry in its own file](#one-file-per-entry) to avoid merge conflicts.
- **Modules**: group entries by the modules of your application.
- **Use it anywhere**: JSON for your application, `CHANGELOG.md` for your repository and a [Blade directive](#show-version-and-changelog-in-your-application) for the current version.

## Commands

| Command | Description |
|---------|-------------|
| [`changelog:add`](#changelogadd) | Add an unreleased entry |
| [`changelog:show`](#changelogshow) | Show the unreleased entries or a specific version |
| [`changelog:list`](#changeloglist) | List all released versions |
| [`changelog:suggest-release`](#changelogsuggest-release) | Suggest the next version type based on the unreleased entries |
| [`changelog:release`](#changelogrelease) | Create a release and increase the version |
| [`changelog:set-release`](#changelogset-release) | Create a release with a specific version |
| [`changelog:generate-md`](#changeloggenerate-md) | Update `CHANGELOG.md` |
| [`changelog:show-version`](#changelogshow-version) | Show the current version |
| [`changelog:update-version`](#changelogupdate-version) | Change the version without a release |
| [`changelog:convert-version`](#changelogconvert-version) | Convert the old `version.yml` to `version.json` |

## Installation

You can install the package via Composer:

```bash
composer require --dev lightszentip/laravel-release-changelog-generator
```

The package is only needed during development. Your application can [show the version and the changelog](#show-version-and-changelog-in-your-application)
in production without it. Install it without `--dev` only if you use `@releasechangelog` or `showVersion()` in your application,
or if you run the commands in production.

Please publish the necessary files with:

```bash
php artisan vendor:publish --provider="Lightszentip\LaravelReleaseChangelogGenerator\ServiceProvider"
php artisan vendor:publish --tag=resources
```

Do not use `--force` with the tag `resources` in an existing project, because it replaces your changelog and your version.

## Version Compatibility

 Release Changelog Generator | PHP   | Laravel             | 
:----------------------------|:------|:--------------------
 0.1.x                       | >=8.0 | 9                   
 0.2.0                       | >=8.0 | 9                   
 0.2.1                       | >=8.0 | 9 / 10 (not tested) 
 0.3.x                       | >=8.1 | 9 / 10              
 0.4.x                       | >=8.2 | 11              
 1.0.x                       | >=8.3 | 11, 12              
 1.1.x                       | >=8.4 | 12, 13              
 1.2.x                       | >=8.4 | 12, 13

## Command Details

If you leave out a required option, the command asks for it.

### `changelog:add`

```shell
php artisan changelog:add --type="feat" --message="Implement the whole function for magic"
php artisan changelog:add --type="fix" --message="Fix the magic" --issue="42"
php artisan changelog:add --type="feat" --message="Module feature" --module="core"
```

Options: `--type`, `--message`, `--issue` (optional issue reference), `--module` (optional module name).

Where the entry is stored depends on `unreleased_mode` in `config/releasechangelog.php`:

| Mode | Result |
|------|--------|
| `single` (default) | All entries in `resources/.changes/changelog.json` |
| `files` | One file per entry in `resources/.changes/unreleased/`, which avoids merge conflicts between branches |

See [One File per Entry](#one-file-per-entry) for details.

### `changelog:show`

```shell
# Show unreleased entries (default) or a specific version
php artisan changelog:show
php artisan changelog:show --ver=1.0.0
```

### `changelog:list`

```shell
php artisan changelog:list
```

Shows the version, name, date and number of entries of each release.

### `changelog:suggest-release`

```shell
php artisan changelog:suggest-release
```

A `breaking` entry suggests `major`, a `feat` or `feature` entry suggests `minor`, and everything else suggests `patch`. The same
entries always give the same suggestion. Entries inside modules count as well.

### `changelog:release`

```shell
php artisan changelog:release --releasename="My First Release" --type=patch
```

This increases the version in `version.json` and moves all unreleased entries to a new release in `changelog.json`.

Types: `patch` (default), `minor`, `major`, `rc`, `timestamp` (keeps the version number)

A release is rejected without changes to the version if there are no unreleased entries or if the version already exists in
the changelog. This also applies to `changelog:set-release`.

### `changelog:set-release`

```shell
php artisan changelog:set-release --releasename="My Release" --versionnumber="2.1.0"
```

### `changelog:generate-md`

This updates the `CHANGELOG.md` file in the root of your project.

```shell
php artisan changelog:generate-md
```

To change the layout, edit the published view `resources/views/changelog-md.blade.php`. If you did not publish it, the command
uses the view of the package. To use a `changelog-md.blade.php` in another directory, set `markdown-view-path` in
`config/releasechangelog.php`, for example to `resource_path('templates')`.

### `changelog:show-version`

```shell
php artisan changelog:show-version
php artisan changelog:show-version --format=full
```

### `changelog:update-version`

```shell
php artisan changelog:update-version --type=patch
```

Types: `patch`, `minor`, `major`, `rc`, `timestamp`

### `changelog:convert-version`

```shell
php artisan changelog:convert-version
```

Until version 1.2, the version was stored in `version.yml`. This command writes its content to `version.json` and deletes
`version.yml`. Comments in the file are lost. Versions with leading zeros, for example `2024.08.01`, are not converted, because
`version.json` only supports integers. Remove the zeros first.

`version.yml` still works, but it is deprecated and will not be supported in version 2.0. Nothing is converted automatically.
After the conversion:

- change `VERSION_PATH` in `.mcp.json`, if you use the MCP server
- change your own scripts that read `version.yml`
- commit both files

If both files exist, `version.json` is used.

## AI Agents and Pipelines

### JSON Output

Every command supports `--json` for machine-readable output:

```shell
php artisan changelog:show-version --json
# {"version":"1.0.0"}

php artisan changelog:suggest-release --json
# {"type":"minor","reason":"Feature type 'feat' found in unreleased entries"}
```

This creates a release with the suggested type, for example in a pipeline:

```shell
TYPE=$(php artisan changelog:suggest-release --json | jq -r '.type')
php artisan changelog:release --releasename="My Release" --type="$TYPE"
```

### MCP Server

The package ships a standalone MCP server that AI tools (Claude, Cursor, etc.) can use to read and write the changelog without a full Laravel bootstrap.

**Setup:**

1. Copy the example config to your project root:
   ```shell
   cp vendor/lightszentip/laravel-release-changelog-generator/.mcp.json.example .mcp.json
   ```

2. Adjust paths in `.mcp.json` if your project uses non-default locations:
   ```json
   {
     "mcpServers": {
       "changelog": {
         "command": "vendor/bin/changelog-mcp",
         "env": {
           "CHANGELOG_PATH": "resources/.changes/changelog.json",
           "VERSION_PATH":   "resources/.version/version.json",
           "CHANGELOG_UNRELEASED_MODE": "single",
           "CHANGELOG_ALLOWED_TYPES": ""
         }
       }
     }
   }
   ```

Without `VERSION_PATH`, the server uses `resources/.version/version.json`, or `version.yml` if only this file exists.

The server does not read the Laravel config. If you change `unreleased_mode` or `allowed_types`, set the same values here:

| Variable | Description |
|----------|-------------|
| `CHANGELOG_UNRELEASED_MODE` | `single` (default) or `files` |
| `CHANGELOG_ALLOWED_TYPES` | Comma-separated list, for example `feat,fix`. Empty allows every type |

*Limitation*: The server always uses the default `version_formats` and shows the "rc" part even if `prerelease` is `false`.
If you changed the format `changelogversion`, create releases with `php artisan changelog:release` instead of
`create_release`, otherwise the versions in `changelog.json` have different formats.

**Available MCP Tools:**

| Tool | Description |
|------|-------------|
| `add_entry` | Add an unreleased entry (`type`, `message`, optional `module`/`issue`). Returns the file name in `files` mode |
| `get_unreleased` | Return all unreleased entries, including entry files |
| `get_version` | Return the current version (optional `format` parameter) |
| `list_releases` | List all released versions |
| `create_release` | Bump version and create a new release from all unreleased entries (`name`, `type`: patch/minor/major/rc) |

#### Docker

The MCP server also runs in a container, for example if PHP is not installed on your computer. Build the image in a clone
of this repository:

```shell
docker build -t changelog-mcp .
```

Mount your Laravel project to `/project` in `.mcp.json`:

```json
{
  "mcpServers": {
    "changelog": {
      "command": "docker",
      "args": ["run", "-i", "--rm", "--network", "none", "-v", "/path/to/your/project:/project", "changelog-mcp"]
    }
  }
}
```

The container uses the user ID 1000. If your user has another ID, add `"--user", "<uid>:<gid>"` before the image name. To set
a variable from the table above, add for example `"-e", "CHANGELOG_UNRELEASED_MODE=files"`.

## Configuration

The options are in `config/releasechangelog.php`.

### One File per Entry

If several branches add entries to `changelog.json`, Git often reports merge conflicts. With the following setting in
`config/releasechangelog.php`, `changelog:add` creates a separate file for each entry instead:

```php
'unreleased_mode' => 'files', // default: 'single'
```

The files are stored next to `changelog.json`, for example
`resources/.changes/unreleased/20261223101500-core-feat-1a2b3c4d.json`. Commit them with your change. You can also create
them by hand, any name with the extension `.json` works:

```json
{
  "type": "feat",
  "module": "core",
  "message": "Module feature",
  "issue": "42"
}
```

`type` and `message` are required, `module` and `issue` are optional. All values must be strings, and other keys are not
allowed.

- The setting only controls where `changelog:add` writes. `changelog:show`, `changelog:suggest-release`,
  `changelog:generate-md` and the release commands always use the entries from both places.
- A release moves all entries to the new version in `changelog.json` and deletes the entry files.
- An invalid entry file stops the command with an error that names the file. Nothing is changed in this case.
- If your application reads `changelog.json` directly, it does not see entry files before the release.

### Restrict the Types

By default, every type is allowed. To detect typing errors, list the allowed types:

```php
'allowed_types' => ['breaking', 'feat', 'fix', 'docs'],
```

This applies to `changelog:add` and to entry files, but not to entries that are already in `changelog.json`. The names
`name`, `date`, `release` and `modules` are reserved and can never be used as a type.

### Prerelease

Set `prerelease` to `false` to remove the "rc" part from displayed versions: the Blade directive, `showVersion()` and
`changelog:show-version`. The version in `changelog.json` always contains it, otherwise a release candidate and the final
version would have the same key.

To use another pre-release name than `rc`, change `prerelease` directly in `version.json`.

## Show Version and Changelog in Your Application

### Without the Package in Production

`version.json` and `changelog.json` belong to your application, and Laravel can read both without this package. Version:

```blade
@php
    $version = \Illuminate\Support\Facades\File::json(resource_path('.version/version.json'));
@endphp

{{ $version['major'] }}.{{ $version['minor'] }}.{{ $version['patch'] }}
```

Changelog with all releases, newest first:

```blade
@php
    $releases = \Illuminate\Support\Facades\File::json(resource_path('.changes/changelog.json')) ?? [];
    unset($releases['unreleased']);
    uksort($releases, fn ($a, $b) => version_compare($b, $a));
@endphp

@foreach ($releases as $version => $release)
    <h2>{{ $version }} – {{ $release['name'] }}</h2>
    <p>{{ $release['date'] }}</p>

    {{-- Entries without a module first, then the entries of each module --}}
    @foreach ([$release, ...array_map(fn ($name, $module) => ['name' => $name, ...$module], array_keys($release['modules'] ?? []), $release['modules'] ?? [])] as $group)
        @unless ($loop->first)
            <h3>{{ $group['name'] }}</h3>
        @endunless

        @foreach ($group as $type => $entries)
            @if (is_array($entries) && $type !== 'modules' && $entries !== [])
                <h4>{{ ucfirst($type) }}</h4>
                <ul>
                    @foreach ($entries as $entry)
                        <li>{{ $entry['message'] }}</li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    @endforeach
@endforeach
```

Both examples read the default directory `resources`. If you changed `path` or `version_path`, change the paths as well.

### Move an Existing Application to `--dev`

1. Run `php artisan changelog:convert-version` if the project still uses `version.yml`.
2. Replace `@releasechangelog` and `app('releasechangelog.version')` with the example above. Without the package, Blade
   shows `@releasechangelog` as text, and `app('releasechangelog.version')` fails.
3. Move the package to the development dependencies:
   ```shell
   composer remove lightszentip/laravel-release-changelog-generator
   composer require --dev lightszentip/laravel-release-changelog-generator
   ```
4. Run `composer install --no-dev` when you build the application for production. Do not copy `bootstrap/cache/packages.php`
   from your computer, because it can still contain the service provider of the package.
5. Run `php artisan view:clear` after the deployment, so that no old compiled view uses the package.

A published `config/releasechangelog.php` can stay in the application.

To go back to a version of the package before 1.3, restore `version.yml` from Git and set the current version in it.

### With the Package

The following ways need the package in production, so install it without `--dev`.

```php
@releasechangelog
```

To get a special format for the version, add or change an entry of `version_formats` in `config/releasechangelog.php`:

```php
@releasechangelog('full')
```

In PHP code:

```php
app('releasechangelog.version')->showVersion($format)
```

## Example Files

### version.json

```json
{
  "label": "v",
  "major": 1,
  "minor": 0,
  "patch": 0,
  "prerelease": "rc",
  "prereleasenumber": 0,
  "buildmetadata": null,
  "timestamp": {
    "date": null,
    "timestamp": null
  }
}
```

### changelog.json

```json
{
  "unreleased": {
    "name": "tbd",
    "date": "",
    "release": false
  },
  "1.0.1": {
    "name": "My First Release",
    "date": "2022-12-22 23:56:34",
    "release": true,
    "feat": [
      {
        "message": "My first feature"
      },
      {
        "message": "Implement the whole function for magic"
      }
    ],
    "modules": [
      {
        "name": "core",
        "fix": [
          {
            "message": "Fix the magic",
            "issue": "42"
          }
        ]
      }
    ]
  }
}
```

See [ROADMAP](ROADMAP.md) for planned functions.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Lightszentip](https://github.com/lightszentip)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
