# Spec Delta

## MODIFIED Requirements

### Requirement: Release collects and removes entry files
`changelog:release` and `changelog:set-release` SHALL move all unreleased entries from both sources into the new version. Entry files SHALL only be deleted after `changelog.json` was written successfully, and only those included in the release.

#### Scenario: Successful release
- **WHEN** entry files exist and `changelog:release --type=minor --releasename="Test"` is executed
- **THEN** the new version in `changelog.json` contains all entries
- **AND** the included entry files are deleted and `unreleased` is empty

#### Scenario: Release with a fixed version
- **WHEN** entry files exist and `changelog:set-release --releasename="Test" --versionnumber="2.1.0"` is executed
- **THEN** the new version contains all entries and the included entry files are deleted

#### Scenario: Writing changelog.json fails
- **WHEN** `changelog.json` cannot be written during a release
- **THEN** the command exits with a non-zero exit code
- **AND** all entry files still exist and the version file has its previous content

#### Scenario: An entry file cannot be deleted
- **WHEN** `changelog.json` was written but an included entry file cannot be deleted
- **THEN** the command exits with a non-zero exit code and names the file and the version already created

#### Scenario: Custom version path
- **WHEN** `version_path` differs from the default and `changelog.json` cannot be written during a release
- **THEN** the version file in the configured path has its previous content
- **AND** the version reported in the same process is the previous one

### Requirement: Existing versions are never overwritten
If the version to be created already exists in `changelog.json`, `changelog:release` and `changelog:set-release` SHALL fail with a message that names the version. `changelog.json`, the version file and all entry files MUST remain unchanged.

#### Scenario: set-release with an existing version
- **WHEN** `changelog.json` contains version 1.0.0 and `changelog:set-release --releasename="Test" --versionnumber="1.0.0"` is executed
- **THEN** the command exits with a non-zero exit code and names the version 1.0.0
- **AND** `changelog.json`, the version file and all entry files are unchanged

#### Scenario: Timestamp release of an existing version
- **WHEN** the current version already exists in `changelog.json` and `changelog:release --type=timestamp` is executed
- **THEN** the command exits with a non-zero exit code and changes no file

#### Scenario: Timestamp release of a new version
- **WHEN** the current version does not exist in `changelog.json`, unreleased contains entries and `changelog:release --type=timestamp` is executed
- **THEN** the release succeeds with the current version number

### Requirement: Releases without entries are rejected
If neither `changelog.json` nor the entry files contain unreleased entries, `changelog:release` and `changelog:set-release` SHALL fail with a message that there are no entries. The version file MUST remain unchanged. Types and modules without entries do not count as entries.

#### Scenario: Empty unreleased section
- **WHEN** `unreleased` contains no entries, no entry files exist and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code
- **AND** `changelog.json` and the version file are unchanged

#### Scenario: Only empty types
- **WHEN** `unreleased` contains only `"feat": []` and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code

### Requirement: Invalid entry files stop the command
An entry file SHALL be invalid if it is not a JSON object, if `type` or `message` is missing or empty, if a value is not a string, if `type` is a reserved name or not in a configured `allowed_types` list, or if it contains unknown keys. Commands that read unreleased entries SHALL fail and name the file. Only files ending in `.json` are considered.

#### Scenario: Release with an invalid entry file
- **WHEN** an entry file is invalid and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code and names the file
- **AND** the version file, `changelog.json` and all entry files are unchanged

#### Scenario: Other files in the directory
- **WHEN** `.changes/unreleased/` contains a `.gitkeep`
- **THEN** the file is ignored and not deleted on release
