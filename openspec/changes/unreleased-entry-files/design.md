## Context

`AddChangelog`, `ReleaseChangelog` and `SetReleaseChangelog` each read and write `changelog.json` with their own `json_decode`/`json_encode` calls. `bin/changelog-mcp` contains a second implementation of the same logic, because it runs without a Laravel bootstrap. Both must behave identically, otherwise entries get lost depending on the tool used.

The first consumer is an application with many parallel merge requests. It assigns almost every entry to a module, keeps `changelog.json` indented with 2 spaces, and currently repairs the format with its own listener after each `changelog:*` command.

## Goals / Non-Goals

**Goals:**
- Parallel branches can add entries without merge conflicts
- Readable diffs for `changelog.json`
- No loss of release history or unreleased entries on errors
- No behaviour change in where entries are stored, unless `files` is enabled

**Non-Goals:**
- No change to the data structure of `changelog.json`
- No separate command that moves entry files into `changelog.json` without a release; run on a feature branch, it would bring the conflicts back
- No command to edit or delete single entry files; they are edited as normal files
- No Git merge driver
- No conflict-free releases on parallel branches; a release still edits `changelog.json` and `version.yml`
- No configurable indentation

## Decisions

**One file per entry, not per branch**
A branch can add several entries, and several people can work on one branch. One file per entry needs no Git information and never edits an existing file. Alternative: a file named after the branch. Rejected because it requires Git at runtime and conflicts again on shared branches.

**File name: UTC timestamp, module, type and random suffix**
Format: `YYYYMMDDHHMMSS-<module>-<type>-<8 hex characters>.json`, for example `20261223194211-energy-zaehlerverwaltung-fix-9f3c1a7e.json`. Without a module, that part is omitted. Module and type are converted to lowercase ASCII: `ä`, `ö`, `ü`, `ß` become `ae`, `oe`, `ue`, `ss`, every other sequence of characters outside `a-z0-9` becomes one hyphen, and the result is limited to 40 characters each. If nothing remains, the part is omitted. Sorting by name gives a stable order by creation second; entries from the same second are ordered by the rest of the name. The random part prevents collisions between machines. The name is only for humans and sorting: the file content is authoritative, so a later module change does not require renaming. Alternatives: only timestamp and random part (not recognisable in a merge request), or a name chosen by the user (can collide). The file is created with mode `x`, so an existing file is never overwritten.

**Entry file format**
```json
{
  "type": "fix",
  "module": "Energy",
  "message": "Zählerstände …",
  "issue": "42"
}
```
`type` and `message` are required. `module` and `issue` are omitted if empty. Unknown keys are an error, so that a typo such as `modul` does not silently drop information.

**`unreleased_mode` only controls writing**
Reading and releasing always include existing entry files, in both modes. Entries still in `changelog.json` are included as well. This makes switching modes possible at any time without a migration, and nothing is lost if one environment has a different setting.

**Optional list of allowed types**
`allowed_types` is `null` by default, so existing projects with their own types are not affected. If set, it applies to new entries and to entry files. Entries already in `changelog.json` are not checked, so that old data never blocks a release. Alternative: a fixed list in the package. Rejected, because it would break projects that use types such as `added` or `security`.

**One release for features and corrections**
Everything ships as 1.2.0. Splitting off the corrections as 1.1.1 was considered and rejected in favour of a single update. Until then, conflicts in `changelog.json` must be resolved before the next `changelog:add`.

**Merge order**
Entries from `changelog.json` come first, followed by entry files in file name order. Entries with the same module name are merged into the existing module; new modules are appended.

**Shared framework-free storage class**
A class in `src/Util/` receives the path to `changelog.json` and the mode, and offers: read, read unreleased including files, add entry, release, write. It must not use Laravel facades or helpers, because `bin/changelog-mcp` uses it through the Composer autoloader. Alternative: extend both implementations separately. Rejected, because they have already diverged in formatting.

**Release order**
1. Read and validate `changelog.json` and all entry files
2. Calculate and write the new version
3. Write `changelog.json`
4. Delete exactly the entry files read in step 1

If step 1 fails, nothing has been changed. If step 3 fails, `version.yml` is restored to its previous content and the entry files remain. If step 4 fails for a file, the release is already complete; the command names the remaining files and exits with an error, because they would otherwise appear again in the next release.

**Safe writing**
The JSON is encoded first, written to a temporary file in the same directory and then renamed. An encoding error or a full disk therefore never leaves a truncated `changelog.json`.

**Fixed 2-space indentation**
`JSON_PRETTY_PRINT` always uses 4 spaces, so leading spaces are halved afterwards. This is safe because JSON encodes line breaks inside strings as `\n`, so a line never starts inside a string value. An option was rejected: the MCP server would need it as well, and different settings would produce full-file diffs again.

**ADDED instead of MODIFIED requirements**
`openspec/specs/` is empty, so MODIFIED deltas could not be archived. The requirements are therefore phrased as additions. If the archived specs are synced first, the overlapping ones can be converted.

## Risks / Trade-offs

- First write after the update changes every line of `changelog.json` → mention it in the release notes and recommend a separate formatting commit
- Published `changelog-md.blade.php` copies keep the old module heading → mention it in the release notes
- `suggest-release` may recommend `minor` or `major` where it used to recommend `patch` → intended correction, mention it in the release notes, because pipelines may use the result directly
- MCP mode and allowed types come from environment variables and can differ from the Laravel config → reading always includes both sources, so no entry is lost
- Git does not track empty directories → `changelog:add` creates `.changes/unreleased/` when needed, and a missing directory counts as empty

## Migration Plan

1. Release the package as 1.2.0; the default stays `single`
2. In the consuming project: update the package and commit the reformatted `changelog.json` separately
3. Set `unreleased_mode` to `files`, optionally set `allowed_types`, and set the matching environment variables if the MCP server is used
4. Open branches with entries in `changelog.json` can still conflict one last time
5. Rollback: set the mode back to `single`; existing entry files are still included in the next release

## Open Questions

- For a later major version, not part of this change: should `files` become the default, or the only mode?
