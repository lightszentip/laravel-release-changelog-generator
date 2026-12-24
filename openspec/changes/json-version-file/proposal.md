# Proposal

## Why

The package is only needed during development, but applications that show their version must install it as a production dependency: the version is stored in `version.yml`, and Laravel cannot read YAML without the package or `symfony/yaml`. `changelog.json` does not have this problem. If the version is stored as JSON as well, a page can read both files with Laravel alone and the package can move to `require-dev`.

## What Changes

- The version is stored in `resources/.version/version.json`, with the same keys as `version.yml`
- Existing projects keep working with `version.yml`; it is used as long as `version.json` does not exist
- New command `changelog:convert-version` converts `version.yml` to `version.json` and deletes the old file
- Commands that change the version show a deprecation notice if the project still uses `version.yml`
- `vendor:publish` creates `version.json` in new projects, but never next to an existing `version.yml`
- `version.json` is written atomically, and invalid content is never overwritten
- The MCP server supports both formats and rejects an outdated `VERSION_PATH`
- The README recommends `composer require --dev`, with tested examples for showing the version and the changelog without the package and steps for moving existing applications

No breaking change. Support for `version.yml` and the dependency `symfony/yaml` are removed in 2.0, which is not part of this change.

## Capabilities

### New Capabilities

- `version-storage`: location, format, reading, writing and conversion of the version file
- `runtime-without-package`: applications can show version and changelog if the package is not installed

### Modified Capabilities

The following requirements name `version.yml` and now apply to the version file in either format. Their behaviour does not change otherwise.

- `changelog-storage`: requirements that keep the version unchanged on errors
- `unreleased-files`: release order and rejected releases
- `prerelease-versions`: numbering of release candidates
- `mcp-unreleased-files`: rejected releases in the MCP server

## Impact

- `src/Util/`: new framework-free class for the version file; writing JSON files is shared with `ChangelogStorage`
- `src/Util/FileHandler.php`: `pathVersion()` returns the file in use, so its result can end in `.json`
- `src/Logic/VersionHandling.php`, `src/ServiceProvider.php`, `src/Commands/`: use the new class, new command
- `resources/.version/`: `version.json` replaces `version.yml`
- `bin/changelog-mcp`, `.mcp.json.example`, `Dockerfile`: new default file
- `tests/TestCase.php` and tests that copy `version.yml`
- `README.md`, `AGENTS.md`
- Scripts in projects that read `version.yml` themselves must be changed when the project converts the file
- `symfony/yaml` stays in `require` until 2.0
- Released as minor version 1.3.0
