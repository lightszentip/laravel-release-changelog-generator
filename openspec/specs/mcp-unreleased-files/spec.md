# mcp-unreleased-files Specification

## Purpose
Defines how the MCP server handles unreleased entries and releases, so that it behaves like the Artisan commands without a Laravel bootstrap.

## Requirements

### Requirement: MCP server supports the storage mode
The MCP server SHALL read the storage mode from the environment variable `CHANGELOG_UNRELEASED_MODE` with the values `single` (default) and `files`. The entry directory SHALL be `unreleased` next to the file given by `CHANGELOG_PATH`. The server MUST keep working without a Laravel bootstrap.

#### Scenario: add_entry in files mode
- **WHEN** the mode is `files` and a client calls `add_entry`
- **THEN** one new entry file is created and `changelog.json` is unchanged
- **AND** the response contains `success` and `file`

#### Scenario: add_entry without a configured mode
- **WHEN** `CHANGELOG_UNRELEASED_MODE` is not set and a client calls `add_entry`
- **THEN** the entry is added to `changelog.json`

#### Scenario: Invalid mode
- **WHEN** the variable has an unknown value and a client calls `add_entry`
- **THEN** the server returns an error that names the allowed values and changes no file

### Requirement: MCP server supports allowed types
The MCP server SHALL read allowed types from the environment variable `CHANGELOG_ALLOWED_TYPES` as a comma-separated list. If it is missing or empty, every type except the reserved names SHALL be allowed.

#### Scenario: Unknown type
- **WHEN** `CHANGELOG_ALLOWED_TYPES` is `feat,fix` and a client calls `add_entry` with the type `faet`
- **THEN** the server returns an error that names the allowed types and changes no file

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
- **THEN** the server returns an error and `version.yml` is unchanged

#### Scenario: Existing version
- **WHEN** the version to be created already exists in `changelog.json` and a client calls `create_release`
- **THEN** the server returns an error that names the version and changes no file

#### Scenario: get_unreleased with entry files
- **WHEN** entry files exist and a client calls `get_unreleased`
- **THEN** the response contains the entries from `changelog.json` and from the files

#### Scenario: Invalid changelog.json
- **WHEN** `changelog.json` contains conflict markers and a client calls `add_entry` in `single` mode
- **THEN** the server returns an error and `changelog.json` is byte-identical to before
