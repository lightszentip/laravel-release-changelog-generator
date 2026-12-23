## Why

Every feature branch that runs `changelog:add` edits the same `unreleased` block in `changelog.json`. Two merge requests that are open at the same time therefore conflict regularly, although their entries do not contradict each other. In addition, all write paths store the file as a single minified line, and the Artisan commands also escape umlauts. This makes every diff unreadable and lets every conflict span the whole file.

If `changelog.json` contains invalid JSON, for example leftover conflict markers, adding an entry replaces the whole file and destroys the release history. This was reproduced with both `changelog:add` and the MCP server tool `add_entry`.

A release also silently replaces an existing version with the same number. This was reproduced with `changelog:release --type=timestamp` and with `changelog:set-release`.

## What Changes

- New config option `unreleased_mode`: `single` (default, current behaviour) or `files`
- In `files` mode, `changelog:add` writes one new file per entry to `.changes/unreleased/` and does not touch `changelog.json`
- New optional config list `allowed_types`; without it, every type stays allowed
- `changelog:release` and `changelog:set-release` collect the entry files into the new version and then delete them
- `changelog:show`, `changelog:suggest-release` and `changelog:generate-md` include the entry files in unreleased
- `changelog.json` is written in a readable, stable format: 2-space indentation, unescaped Unicode and slashes, trailing newline
- Invalid JSON in `changelog.json` is never overwritten; the command fails instead
- `changelog:list`, `changelog:show` and `changelog:suggest-release` take entries inside `modules` into account
- `changelog:generate-md` prints the module name instead of the list index
- A release fails if the version already exists or if there are no entries; until now, it replaced the version or created an empty one
- A missing or empty `changelog.json` counts as a changelog without entries; `changelog:release` and `changelog:set-release` create a missing file
- Modules stored as an associative array are recognised by all commands, not only by `changelog:generate-md`
- The type `rc` starts at 1 if `prereleasenumber` is empty; until now, the first release candidate got the same version as the final release
- The config option `prerelease` works as documented: `false` hides the prerelease part in displayed versions; until now, it had no effect
- The MCP server supports the same modes, storage rules and module handling

## Capabilities

### New Capabilities

- `unreleased-files`: one file per unreleased entry, collected on release
- `changelog-storage`: readable format and safe writing of `changelog.json`
- `module-aware-reads`: module entries are shown, counted and evaluated
- `prerelease-versions`: numbering of release candidates and effect of the `prerelease` option
- `mcp-unreleased-files`: the MCP server follows the same rules as the Artisan commands

### Modified Capabilities

None. The specs of the archived change `2026-04-24-changelog-ai-tooling` were never synced to `openspec/specs/`, so there is no base spec to modify.

## Impact

- `config/config.php`: new keys `unreleased_mode` and `allowed_types`
- `src/Util/`: new framework-free storage class, used by the commands and by `bin/changelog-mcp`
- `src/Commands/`: `AddChangelog`, `ReleaseChangelog`, `SetReleaseChangelog`, `ShowChangelog`, `ListChangelog`, `SuggestRelease`, `GenerateChangelogMdCommand`
- `src/Logic/`: `Version`, `VersionCalculator` and `VersionHandling` for prerelease handling and restoring `version.yml`
- `src/Util/FileHandler.php`: `pathVersion()` respects `version_path`
- `bin/changelog-mcp`, `.mcp.json.example`: new variables `CHANGELOG_UNRELEASED_MODE` and `CHANGELOG_ALLOWED_TYPES`
- `resources/views/changelog-md.blade.php`: module name; projects with a published copy must update it themselves
- `tests/TestCase.php`: cleanup must handle the `unreleased` subdirectory
- Existing tests that compare minified JSON need new expected values
- No change to the data structure of `changelog.json`, so existing consumers keep working
- Released as one minor version, 1.2.0, including the corrections
- Pipelines that release without entries or repeat an existing version now fail
- Projects that already set `prerelease` to `false` see the effect for the first time
- The first write after the update reformats the whole `changelog.json` once
