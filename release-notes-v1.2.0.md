# 1.2.0 One File per Changelog Entry

## What's Changed

- feat: Add `unreleased_mode` — with `files`, `changelog:add` creates one file per entry in `.changes/unreleased/`, which avoids merge conflicts between branches (default: `single`, as before)
- feat: Add `allowed_types` to restrict the types of new entries (default: every type is allowed)
- feat: Support entry files in the MCP server, with the variables `CHANGELOG_UNRELEASED_MODE` and `CHANGELOG_ALLOWED_TYPES`
- feat: Write `changelog.json` in a readable format with one value per line
- fix: Never overwrite an existing version or a `changelog.json` with invalid JSON
- fix: Keep an existing `CHANGELOG.md` if `changelog:generate-md` finds no changelog data
- fix: Restore `version.yml` if a release cannot write `changelog.json`
- fix: Include entries inside modules in `changelog:show`, `changelog:list` and `changelog:suggest-release`
- fix: Support `modules` as an object with the module name as the key
- fix: Make the config key `prerelease` work
- fix: Return valid MCP responses, so that strict clients such as the MCP Inspector can connect, and answer `ping`
- feat: Add a `Dockerfile` for the MCP server

## Upgrade Notes

- **One-time reformatting**: The first write access changes the format of the whole `changelog.json`. Merge open branches with changelog entries first, or commit the new format separately.
- **Published config**: The new keys are optional. Add `unreleased_mode` and `allowed_types` to `config/releasechangelog.php` to use them.
- **Published Blade view**: If you published `changelog-md.blade.php`, replace `{{ $moduleName }}` with `{{ $moduleData['name'] ?? $moduleName }}`, or overwrite your copy with `php artisan vendor:publish --tag=releasechangelog-views --force`. Otherwise `CHANGELOG.md` shows the index instead of the module name. Do not use `--force` with the tag `resources`: it also replaces `changelog.json` and `version.yml` with empty templates.
- **`changelog:suggest-release`**: Entries inside modules now count, so the command can suggest `minor` or `major` where it suggested `patch` before.
- **Rejected releases**: `changelog:release` and `changelog:set-release` now fail if there are no unreleased entries or if the version already exists. Check this if a pipeline creates releases automatically.
- **`prerelease: false`**: The setting had no effect before. Displayed versions no longer contain the "rc" part if it is set. Versions in `changelog.json` still do.
- **First release candidate**: The number now starts at 1 instead of 0 if `prereleasenumber` is `null`.
- **Reserved types**: `name`, `date`, `release` and `modules` are rejected as a type.

**Full Changelog**: https://github.com/lightszentip/laravel-release-changelog-generator/compare/1.1.0...1.2.0
