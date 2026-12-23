Write the tests for each group first, derived from the scenarios in the specs.

## 1. Test Setup

- [x] 1.1 Extend the cleanup in `tests/TestCase.php` to handle `.changes/unreleased/`
- [x] 1.2 Add test helpers for creating entry files and for running `bin/changelog-mcp` with temporary paths

## 2. Storage Class (`changelog-storage`)

- [x] 2.1 Write tests for format, invalid JSON, empty file, encoding errors and atomic writing
- [x] 2.2 Create the framework-free storage class in `src/Util/` with reading, validation and writing
- [x] 2.3 Switch `AddChangelog`, `ReleaseChangelog` and `SetReleaseChangelog` to the storage class
- [x] 2.4 Make all reading commands fail on invalid JSON with a message that names the file
- [x] 2.5 Stop creating empty type keys for module entries
- [x] 2.6 Update existing tests that expect minified JSON or empty type keys
- [x] 2.7 Write tests for a missing and an empty `changelog.json` in all commands
- [x] 2.8 Accept a missing or empty file in reading commands and create a missing file only in writing commands

## 3. Entry Files (`unreleased-files`)

- [x] 3.1 Write tests for mode, file content, file name, order, merging, allowed types and validation
- [x] 3.2 Add `unreleased_mode` and `allowed_types` to `config/config.php` and validate the values
- [x] 3.3 Implement creating, reading and validating entry files in the storage class
- [x] 3.4 Write entry files from `changelog:add` in `files` mode, including `file` in the `--json` output
- [x] 3.5 Include entry files in `changelog:show`, `changelog:suggest-release` and `changelog:generate-md`
- [x] 3.6 Generate file names from timestamp, module, type and random part without Laravel helpers
- [x] 3.7 Check types in `changelog:add` and in entry files, but not for entries already in `changelog.json`
- [x] 3.8 Add a test that merges two Git branches with one entry each without a conflict

## 4. Release (`unreleased-files`)

- [x] 4.1 Write tests for success, invalid entry file, existing version, no entries, failed write (also with a custom `version_path`) and failed deletion
- [x] 4.2 Implement the release order from `design.md` for `changelog:release` and `changelog:set-release`
- [x] 4.3 Make `FileHandler::pathVersion()` respect `version_path` and use it in `VersionHandling`
- [x] 4.4 Restore `version.yml` and the content in memory through `VersionHandling` if writing `changelog.json` fails
- [x] 4.5 Calculate the version before writing and reject existing versions
- [x] 4.6 Reject releases without entries and update existing tests that release an empty section

## 5. Module Entries (`module-aware-reads`)

- [x] 5.1 Write tests for `suggest-release`, `show`, `list` and `generate-md` with module entries
- [x] 5.2 Move collecting and counting entries to one shared place and use it in all three commands
- [x] 5.3 Show modules in the text output of `changelog:show`
- [x] 5.4 Print the module name in both copies of `changelog-md.blade.php` (package root and `resources/views/`)
- [x] 5.5 Support associative modules when adding, merging, counting, showing and evaluating, without converting them

## 6. Prerelease Versions (`prerelease-versions`)

- [x] 6.1 Write tests for `rc` with an empty number and for both values of `prerelease`
- [x] 6.2 Start at 1 in `VersionCalculator::incrementPreRelease()` if the number is missing or `null`
- [x] 6.3 Create the version key independently of `prerelease` and omit the prerelease part only in displayed versions

## 7. MCP Server (`mcp-unreleased-files`)

- [x] 7.1 Write tests that start the script as a process, including the comparison with `changelog:release`, `rc` with an empty number, existing versions and releases without entries
- [x] 7.2 Replace the changelog functions in `bin/changelog-mcp` with the storage class
- [x] 7.3 Read `CHANGELOG_UNRELEASED_MODE` and `CHANGELOG_ALLOWED_TYPES` and add them to `.mcp.json.example`
- [x] 7.4 Update the tool descriptions of `add_entry`, `get_unreleased` and `create_release`

## 8. Documentation and Checks

- [x] 8.1 Document `unreleased_mode`, `allowed_types`, the entry file format, the MCP variables, the effect of `prerelease` and the MCP limitation for custom version formats in `README.md`
- [x] 8.2 Update workflow and data files in `AGENTS.md`
- [x] 8.3 Prepare release notes: one-time reformatting, published Blade view, changed `suggest-release` results, rejected releases (existing version, no entries), effect of `prerelease: false`
- [x] 8.4 Run `composer test`, `composer analyse`, Psalm and the code style check
