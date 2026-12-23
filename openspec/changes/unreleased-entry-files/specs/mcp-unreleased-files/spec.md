## ADDED Requirements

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
`get_unreleased`, `list_releases` and `create_release` SHALL follow the same rules as the Artisan commands for combining sources, validation, module counting, file format, release order and deletion of entry files.

#### Scenario: Same result as Artisan
- **WHEN** the same starting files are released once with `create_release` and once with `changelog:release` using the same name and type
- **THEN** both `changelog.json` files are identical except for the release date

#### Scenario: get_unreleased with entry files
- **WHEN** entry files exist and a client calls `get_unreleased`
- **THEN** the response contains the entries from `changelog.json` and from the files

#### Scenario: Invalid changelog.json
- **WHEN** `changelog.json` contains conflict markers and a client calls `add_entry` in `single` mode
- **THEN** the server returns an error and `changelog.json` is byte-identical to before
