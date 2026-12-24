# Spec Delta

## Purpose
Defines where the current version of a project is stored, how the file is read, written and converted, and how the old YAML format is supported.

## ADDED Requirements

### Requirement: The version is stored as JSON
The version SHALL be stored in `.version/version.json` below the directory given by `version_path`, as an object with the same keys as `version.yml`. The file SHALL use the format of `changelog.json`: 2-space indentation, unescaped Unicode and slashes, trailing newline. Unknown keys and the order of keys MUST be kept when the file is written.

#### Scenario: Version is increased
- **WHEN** `version.json` contains version 1.1.0 and the additional key `label`, and `changelog:update-version --type=minor` is executed
- **THEN** `version.json` contains version 1.2.0 with numbers as integers
- **AND** `label` is unchanged and the order of keys is the same

#### Scenario: Custom directory
- **WHEN** `version_path` is set to another directory that contains `.version/version.json`
- **THEN** all commands read and write this file

### Requirement: Existing YAML files keep working
If `version.json` does not exist and `version.yml` exists, all commands, the Blade directive and `showVersion()` SHALL use `version.yml` and keep its format. They MUST NOT convert it. Leading zeros of `major`, `minor` and `patch` SHALL be kept until the number is changed.

#### Scenario: Release with a YAML file
- **WHEN** only `version.yml` exists and `changelog:release` is executed with unreleased entries
- **THEN** the new version is stored in `version.yml`
- **AND** `version.json` does not exist

#### Scenario: Version with leading zeros
- **WHEN** `version.yml` contains major 2024, minor 08 and patch 01 and `changelog:show-version --format=version` is executed
- **THEN** the output is `2024.08.01`

### Requirement: version.json takes precedence
If both files exist, `version.json` SHALL be used and `version.yml` MUST NOT be changed.

#### Scenario: Both files with different versions
- **WHEN** `version.json` contains 1.2.0, `version.yml` contains 1.1.0 and `changelog:show-version --format=version` is executed
- **THEN** the output is `1.2.0`

### Requirement: Commands report an outdated version file
`changelog:release`, `changelog:set-release` and `changelog:update-version` SHALL write a notice to stderr if `version.yml` is used or if both files exist. The notice SHALL name the file and, if only `version.yml` exists, `changelog:convert-version`. Standard output and the exit code MUST NOT change.

#### Scenario: YAML file is used
- **WHEN** only `version.yml` exists and `changelog:update-version --type=patch --json` is executed
- **THEN** stderr contains a deprecation notice that names `changelog:convert-version`
- **AND** stdout contains only valid JSON and the exit code is 0

#### Scenario: Both files exist
- **WHEN** both files exist and `changelog:update-version --type=patch` is executed
- **THEN** stderr contains a warning that `version.yml` is ignored

### Requirement: Invalid version files are not overwritten
If the version file is missing, cannot be parsed, or does not contain `major`, `minor` and `patch` as non-negative integers, commands that need the version SHALL fail with a message that names the file. They MUST NOT change any file.

#### Scenario: Conflict markers
- **WHEN** `version.json` contains conflict markers and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code and names the file
- **AND** `version.json` and `changelog.json` are byte-identical to before

#### Scenario: No version file
- **WHEN** neither file exists and `changelog:show-version` is executed
- **THEN** the command exits with a non-zero exit code and names the path of `version.json`

### Requirement: version.json is written safely
`version.json` SHALL be written by the same rules as `changelog.json`: atomically, keeping owner, group and permissions, and directly only if the file cannot be replaced. If writing fails, the previous content MUST remain intact.

#### Scenario: File mounted into a container
- **WHEN** only `version.json` itself is mounted into a container and the version is increased
- **THEN** the new version is written to the mounted file

### Requirement: YAML files can be converted
`changelog:convert-version` SHALL write the content of `version.yml` to `version.json` in the same directory and delete `version.yml` only after the new file was read back with equal content. It SHALL support `--json` and tell the user to check `VERSION_PATH` in `.mcp.json`.

#### Scenario: Successful conversion
- **WHEN** only `version.yml` exists and `changelog:convert-version` is executed
- **THEN** `version.json` contains the same keys and values and `version.yml` does not exist
- **AND** `changelog:show-version` displays the same version as before

#### Scenario: Leading zeros
- **WHEN** `version.yml` contains minor 08 and `changelog:convert-version` is executed
- **THEN** the command exits with a non-zero exit code and names the leading zeros
- **AND** `version.yml` is unchanged and `version.json` does not exist

#### Scenario: Invalid YAML file
- **WHEN** `version.yml` cannot be parsed or has no valid `major` and `changelog:convert-version` is executed
- **THEN** the command exits with a non-zero exit code, `version.yml` is unchanged and `version.json` does not exist

#### Scenario: YAML file cannot be deleted
- **WHEN** `version.json` was written but `version.yml` cannot be deleted
- **THEN** the command exits with a non-zero exit code and asks to delete `version.yml` manually

### Requirement: Conversion never replaces version.json
If `version.json` already exists, `changelog:convert-version` MUST NOT change any file. It SHALL succeed if `version.yml` does not exist, and fail with a message that names both files otherwise.

#### Scenario: Already converted
- **WHEN** only `version.json` exists and `changelog:convert-version` is executed
- **THEN** the command reports that nothing has to be converted and exits with exit code 0

#### Scenario: Both files exist
- **WHEN** both files exist and `changelog:convert-version` is executed
- **THEN** the command exits with a non-zero exit code and both files are unchanged

### Requirement: Publishing does not reset the version
`vendor:publish` with the tag `resources` SHALL create `version.json` in projects without a version file. If `version.yml` exists, it MUST NOT create `version.json`.

#### Scenario: New project
- **WHEN** no version file exists and `vendor:publish --tag=resources` is executed
- **THEN** `version.json` exists with version 1.0.0

#### Scenario: Existing project
- **WHEN** `version.yml` contains version 1.4.0 and `vendor:publish --tag=resources` is executed
- **THEN** `version.json` does not exist and `changelog:show-version --format=version` displays `1.4.0`

### Requirement: MCP server uses the same version file
Without `VERSION_PATH`, the MCP server SHALL select the version file by the same rules as the Artisan commands, in `resources/.version`. With `VERSION_PATH`, it SHALL use exactly this file and treat it as YAML if the extension is `.yml` or `.yaml`, otherwise as JSON.

#### Scenario: Default with a converted project
- **WHEN** `VERSION_PATH` is not set, `version.json` exists and a client calls `create_release`
- **THEN** the new version is stored in `version.json`

#### Scenario: Existing configuration with a YAML file
- **WHEN** `VERSION_PATH` names `version.yml`, `version.json` does not exist and a client calls `create_release`
- **THEN** the new version is stored in `version.yml`

### Requirement: MCP server rejects an outdated path
If `VERSION_PATH` names a YAML file and `version.json` exists in the same directory, tools that need the version SHALL return an error that names the path of `version.json`. They MUST NOT change any file.

#### Scenario: Path was not adjusted after the conversion
- **WHEN** `VERSION_PATH` names `version.yml`, the project was converted and a client calls `get_version`
- **THEN** the server returns an error that names `version.json`
