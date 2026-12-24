# AGENTS.md

This file provides guidance to AI coding agents when working with code in this repository.

## Commands

```bash
composer test              # Run Pest tests
composer test-coverage     # Run tests with coverage report
composer analyse           # PHPStan analysis (Level 4)
composer format            # Fix code style with PHP-CS-Fixer
```

Run a single test:
```bash
vendor/bin/pest tests/Commands/AddChangelogTest.php
vendor/bin/pest --filter="test name"
```

## Architecture

This is a **Laravel Package** (not an application) — tested via Orchestra Testbench.

### Core Workflow

1. `changelog:add` → writes to `resources/.changes/changelog.json` (unreleased section), or to a new file in `resources/.changes/unreleased/` if `unreleased_mode` is `files`
2. `changelog:release` → increments version in `resources/.version/version.json`, moves unreleased (section and entry files) → versioned entry in changelog.json, deletes the entry files
3. `changelog:generate-md` → renders `CHANGELOG.md` via Blade template

### Key Components

**`src/Logic/`** — Core logic:
- `VersionHandling` — holds the current version and increments it, uses `VersionStorage`; registered as singleton
- `VersionCalculator` — static methods for semver calculations (major/minor/patch/prerelease)
- `Version` — formats version strings using configurable templates; registered as singleton under `releasechangelog.version`

**`src/Commands/`** — Artisan commands (all under the `changelog:*` namespace)

**`src/Util/`**:
- `ChangelogStorage` — the only class that reads and writes `changelog.json` and entry files, also runs the release
- `ChangelogEntries` — adds, counts and evaluates entries including modules
- `VersionStorage` — the only class that reads and writes the version file (`version.json`, deprecated: `version.yml`) and converts it
- `DataFile` — JSON format and atomic writing for both storage classes
- These classes are also used by `bin/changelog-mcp` without a Laravel bootstrap, so they must not use Laravel classes or helpers
- `FileHandler` — central path management for all file operations
- `VersionUtil` — version update logic by type (patch/minor/major/rc/timestamp)
- `Constants` — app-wide constants

**`src/Dto/ChangelogItem.php`** — DTO for individual changelog entries

**`src/ServiceProvider.php`** — registers commands, singletons, Blade directive (`@releasechangelog`), publishes assets

### Data Files

`resources/.version/version.json` — version state:
```json
{ "major": 1, "minor": 0, "patch": 1, "prerelease": "rc", "prereleasenumber": 0, "buildmetadata": null, "timestamp": {...} }
```

`version.yml` is used if `version.json` does not exist. It is deprecated and will be removed in 2.0 together with `symfony/yaml`.

Applications read both files without the package (see README), so their structure must stay compatible. The examples in the README are tested in `tests/WithoutPackageTest.php`.

`resources/.changes/changelog.json` — changelog data:
```json
{
  "unreleased": { "name": "tbd", "release": false, "feat": [...], "modules": [...] },
  "1.0.1.rc0":  { "name": "My First Release", "date": "...", "release": true, "feat": [...] }
}
```

`resources/.changes/unreleased/*.json` — one unreleased entry per file, always read regardless of `unreleased_mode`:
```json
{ "type": "feat", "module": "core", "message": "...", "issue": "42" }
```

`resources/views/changelog-md.blade.php` — Blade template for CHANGELOG.md generation (keep the copy in the package root identical)

### Configuration (`config/config.php`, key: `releasechangelog`)

- `version_formats` — named templates with placeholders like `{major}`, `{minor}`, `{patch}`, `{prerelease}`, `{timestamp}`, etc.
- `unreleased_mode` — `single` or `files`, where `changelog:add` writes
- `allowed_types` — list of allowed types, `null` allows every type
- `prerelease` — whether displayed versions contain the prerelease part; keys in `changelog.json` always do
- `blade-directive` — name of the Blade directive (default: `releasechangelog`)
- `markdown-path` — output path for CHANGELOG.md

### Module Support

Changelog entries can be assigned to modules (`--module=core`). In `changelog.json` these are stored under `modules[].{type}[]` instead of directly under the release entry. `modules` can also be an object with the module name as the key. Read both forms, never convert one into the other.

### Testing

Tests run with Pest v4 + Orchestra Testbench. `tests/TestCase.php` copies `version.json`, `changelog.json` and views into a temporary directory before each test and cleans up afterwards — tests never write to `resources/`.
