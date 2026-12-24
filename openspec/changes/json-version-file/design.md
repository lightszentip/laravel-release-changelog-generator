# Design

## Context

See `proposal.md` for the motivation. `symfony/yaml` is used in two places only: `VersionHandling` and `bin/changelog-mcp`. Both read and write the version file with their own code, and neither writes it atomically. `ChangelogStorage` already has safe reading and writing of JSON, but as private methods. Classes used by the MCP server must not depend on Laravel.

## Goals / Non-Goals

**Goals:**
- One implementation for the version file, used by Artisan and the MCP server
- Updating to 1.3.0 changes nothing for a project until it converts its file
- No situation in which a command silently continues with an outdated version

**Non-Goals:**
- Removing YAML support and `symfony/yaml` (2.0)
- A ready-made changelog page; the README contains an example instead
- Resolving custom `version_formats` without the package
- Changing `@releasechangelog` or `showVersion()`; both keep working if the package is installed
- Aligning the timestamp: `create_release` in the MCP server does not update it, unlike the Artisan commands. This difference already exists and stays

## Decisions

### 1. JSON instead of a PHP config file

A PHP file in `config/` would be available through `config()`, but commands could read an outdated value from the config cache, `version_path` would lose its meaning, and formatted versions would have to be stored in it and could become outdated. JSON has none of these problems and matches `changelog.json`.

Taking the version from the last key in `changelog.json` was also considered. It is wrong after `changelog:update-version`, which changes the version without a release.

### 2. New class `VersionStorage`, shared JSON writer

`VersionStorage` in `src/Util/` receives a path and reads, validates, writes and restores the file. The format depends on the extension: `.yml` and `.yaml` are YAML, everything else is JSON. The encoding and atomic writing in `ChangelogStorage` move to a shared class, so both files follow the same rules. `VersionHandling` keeps its public methods and delegates to `VersionStorage`.

### 3. Which file is used

| `version.json` | `version.yml` | File used |
|---|---|---|
| yes | no | `version.json` |
| no | yes | `version.yml`, deprecation notice in commands that change the version |
| yes | yes | `version.json`, warning in the same commands |
| no | no | error that names the path of `version.json` |

Notices go to stderr, so `--json` output on stdout stays valid and exit codes do not change. The Blade directive never prints a notice.

If both files exist, failing was considered. It would also break pages that show the version, so a warning is enough.

### 4. Explicit command instead of automatic conversion

Converting on the first write would leave `VERSION_PATH` in `.mcp.json` and scripts in the project pointing to a file that no longer exists, without anyone noticing. `changelog:convert-version` writes `version.json`, reads it again, compares it with the YAML content and only then deletes `version.yml`. It ends with a hint about `VERSION_PATH`.

### 5. `VERSION_PATH` in the MCP server

Without the variable, the table above applies. With the variable, exactly this file is used. The exception is a YAML path with a `version.json` in the same directory: the project was converted, so the server returns an error that names the new path. Switching silently was rejected, because the configuration would stay wrong.

### 6. Publishing must not reset the version

`vendor:publish --tag=resources` only skips files that already exist. In a project with `version.yml` it would create a `version.json` with version 1.0.0, which would then take precedence. The service provider therefore only offers `version.json` for publishing if `version.yml` does not exist in the configured directory.

### 7. README examples are tested

The examples are stored as Blade views in the test fixtures. One test renders them in an application without the service provider, another one checks that the README contains the same code. Otherwise a dependency on the package could return unnoticed.

## Risks / Trade-offs

- [`vendor:publish --force` replaces `version.json` with 1.0.0] → Already the case for `version.yml` today; the README warns about it
- [Code outside the package relies on `pathVersion()` returning a `.yml` path] → Only changes after the conversion; mentioned in the release notes
- [Comments in `version.yml` are lost] → JSON has no comments; mentioned in the README
- [A branch still changes `version.yml` after the conversion] → Git reports a conflict; if the file returns anyway, commands show the warning for both files
- [`bootstrap/cache/packages.php` from a development installation is deployed] → The service provider would be missing in production; the README explains to run `composer install --no-dev` as part of the build and not to copy the cache file
- [Old compiled views still call the package] → The README includes `php artisan view:clear`

## Migration Plan

1. Update to 1.3.0, nothing else changes
2. Run `php artisan changelog:convert-version`, adjust `VERSION_PATH` in `.mcp.json` and commit both files
3. Replace `@releasechangelog` and `app('releasechangelog.version')` in the application with the README example
4. Move the package to `require-dev`

Rollback: before step 2, install the previous version. After it, also restore `version.yml` from Git and set the current version in it, because older package versions cannot read `version.json`.
