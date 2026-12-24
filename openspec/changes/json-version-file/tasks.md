# Tasks

Write the tests for each task first, derived from the scenarios in the specs.

## 1. Version File (`version-storage`)

- [x] 1.1 Move JSON encoding, decoding and atomic writing from `ChangelogStorage` to a shared framework-free class; verify that the existing storage tests pass unchanged
- [x] 1.2 Create `VersionStorage` in `src/Util/` with file selection, reading, validation, writing and restoring for JSON and YAML; verify with unit tests for key order, invalid content, missing files and both formats
- [x] 1.3 Let `FileHandler::pathVersion()` return the file in use; verify with tests for all four cases in `design.md` and a custom `version_path`
- [x] 1.4 Switch `VersionHandling` to `VersionStorage` and keep its public methods; verify that the existing tests pass with `version.yml`

## 2. New Default and Publishing (`version-storage`)

- [x] 2.1 Replace `resources/.version/version.yml` with `version.json` and let `tests/TestCase.php` use it, with a helper for tests that need `version.yml`; verify that the complete test suite passes
- [x] 2.2 Offer `version.json` for publishing only if `version.yml` does not exist; verify with tests for a new and an existing project
- [x] 2.3 Write the notices to stderr in `changelog:release`, `changelog:set-release` and `changelog:update-version`; verify that stdout stays valid JSON with `--json`

## 3. Conversion (`version-storage`)

- [x] 3.1 Implement `changelog:convert-version` and register it; verify with tests for success, invalid YAML, failed deletion, already converted, both files and `--json`
- [x] 3.2 Document the command, `version.json`, the support for `version.yml` until 2.0 and the lost comments in `README.md`; verify that the command table and the example files match the implementation

## 4. MCP Server (`version-storage`)

- [x] 4.1 Use `VersionStorage` in `bin/changelog-mcp` and remove its own version file functions; verify with process tests for JSON, YAML, the default without `VERSION_PATH` and an outdated path
- [x] 4.2 Update `.mcp.json.example`, the MCP section in `README.md` and the description of `get_version`; verify that no text names `version.yml` as the default
- [x] 4.3 Build the Docker image and call `get_version`, once without a mounted project and once with a project that uses `version.yml`; verify that both return the expected version

## 5. Usage Without the Package (`runtime-without-package`)

- [x] 5.1 Create the example views for version and changelog as test fixtures; verify with a test case without the service provider, including sorting, both module formats, escaping and the published config
- [x] 5.2 Add the examples to `README.md`; verify with a test that compares them with the fixtures
- [x] 5.3 Change the installation in `README.md` to `--dev` and describe the move of existing applications, including `view:clear`, `bootstrap/cache/packages.php` and rollback; verify the steps in a new Laravel application with `composer install --no-dev`

## 6. Integration Checks

- [x] 6.1 Update architecture and data files in `AGENTS.md`; verify that `grep -rn "version.yml"` only finds texts about the old format
- [x] 6.2 Prepare the release notes for 1.3.0 with the deprecation, the conversion and the changed result of `pathVersion()`; verify that every point in the proposal under Impact that concerns users is covered
- [x] 6.3 Run `composer test`, `composer analyse`, Psalm and the code style check; verify that all pass
