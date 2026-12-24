# Release Notes 1.3.0 (Draft)

The package can now be installed with `composer require --dev`. Applications can show the version and the changelog in production without it.

## Added

- The version is stored in `resources/.version/version.json`, which Laravel can read without the package
- `changelog:convert-version` converts an existing `version.yml`
- The README contains tested examples for showing the version and the changelog, and steps for moving an existing application to `--dev`

## Changed

- `vendor:publish --tag=resources` creates `version.json` in new projects, but not next to an existing `version.yml`
- The version file is written atomically and keeps its owner, group and permissions
- Missing or invalid version files are reported with their path and never overwritten
- `FileHandler::pathVersion()` returns the file in use, so the path can end in `version.json`
- The MCP server uses `version.json` by default, or `version.yml` if only this file exists

## Deprecated

- `version.yml` still works, but will not be supported in 2.0. `symfony/yaml` will then no longer be a dependency. Commands that change the version show a notice on stderr

## Update

Nothing has to be changed for the update. To convert the version file:

1. Run `php artisan changelog:convert-version`. Comments in `version.yml` are lost. Versions with leading zeros, for example `2024.08.01`, are not converted, because `version.json` only supports integers; they keep working in `version.yml`
2. Change `VERSION_PATH` in `.mcp.json`; the MCP server reports an outdated path as an error
3. Change your own scripts that read `version.yml`, and commit both files

To go back to an older version of the package, restore `version.yml` from Git and set the current version in it.
