# Spec Delta

## MODIFIED Requirements

### Requirement: MCP tools use the same rules as the Artisan commands
`get_unreleased`, `list_releases` and `create_release` SHALL follow the same rules as the Artisan commands for combining sources, validation, module formats and counting, file format, missing files, existing versions, releases without entries, release order and deletion of entry files. The version key is only guaranteed to be identical if the Laravel config uses the default `changelogversion` format, because the server does not read the Laravel config.

#### Scenario: Same result as Artisan
- **WHEN** the same starting files are released once with `create_release` and once with `changelog:release` using the same name and type and the default version format
- **THEN** both `changelog.json` files are identical except for the release date

#### Scenario: Same release candidate number
- **WHEN** `prereleasenumber` is `null` and the same starting files are released with the type `rc`, once with `create_release` and once with `changelog:release`
- **THEN** both changelogs contain the same version ending in `rc1`

#### Scenario: Release without entries
- **WHEN** no unreleased entries exist and a client calls `create_release`
- **THEN** the server returns an error and the version file is unchanged

#### Scenario: Existing version
- **WHEN** the version to be created already exists in `changelog.json` and a client calls `create_release`
- **THEN** the server returns an error that names the version and changes no file

#### Scenario: get_unreleased with entry files
- **WHEN** entry files exist and a client calls `get_unreleased`
- **THEN** the response contains the entries from `changelog.json` and from the files

#### Scenario: Invalid changelog.json
- **WHEN** `changelog.json` contains conflict markers and a client calls `add_entry` in `single` mode
- **THEN** the server returns an error and `changelog.json` is byte-identical to before
