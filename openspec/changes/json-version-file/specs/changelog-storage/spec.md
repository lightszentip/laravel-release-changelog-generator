# Spec Delta

## MODIFIED Requirements

### Requirement: Invalid changelog files are never overwritten
If `changelog.json` is not empty and does not contain a valid JSON object, every command that reads or writes it SHALL fail with a message that names the file. The file MUST remain unchanged. A missing or empty file SHALL be treated as a changelog without entries.

#### Scenario: Conflict markers in the file
- **WHEN** `changelog.json` contains Git conflict markers and `changelog:add` is executed in `single` mode
- **THEN** the command exits with a non-zero exit code
- **AND** `changelog.json` is byte-identical to before

#### Scenario: Release with an invalid file
- **WHEN** `changelog.json` contains invalid JSON and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code
- **AND** the version file, `changelog.json` and all entry files are unchanged

#### Scenario: Empty file
- **WHEN** `changelog.json` is empty and `changelog:add` is executed in `single` mode
- **THEN** the file is created with an `unreleased` section containing the entry

### Requirement: Writing commands create a missing changelog
If `changelog.json` is missing, `changelog:release` and `changelog:set-release` SHALL create it with an empty `unreleased` section once all entry files are valid, even if the release is then rejected because there are no entries. `changelog:add` SHALL create it in `single` mode only. An existing file, even an empty one, MUST NOT be created again or replaced by an empty changelog.

#### Scenario: Release without a changelog file and without entries
- **WHEN** `changelog.json` is missing, no entry files exist and `changelog:release` is executed
- **THEN** `changelog.json` exists with an empty `unreleased` section
- **AND** the command exits with a non-zero exit code and the version file is unchanged

#### Scenario: Rejected release with an existing file
- **WHEN** `changelog.json` exists, with or without content, no unreleased entries exist and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code and `changelog.json` is byte-identical to before

#### Scenario: Add in files mode
- **WHEN** `changelog.json` is missing and `changelog:add` is executed in `files` mode
- **THEN** the entry file is created and `changelog.json` still does not exist
