# changelog-storage Specification

## Purpose
Defines how `changelog.json` is read and written: a readable and stable format, atomic writing, and the handling of missing, empty and invalid files.

## Requirements

### Requirement: JSON files are written in a readable, stable format
All commands that write `changelog.json` or entry files SHALL use 2 spaces per indentation level, unescaped Unicode characters, unescaped slashes, LF line endings and exactly one trailing newline. The data structure of `changelog.json` MUST NOT change.

#### Scenario: Umlauts and slashes
- **WHEN** an entry with the message `Zählerstände für /energydata` is added
- **THEN** the written file contains exactly this text without `\u` sequences or `\/`

#### Scenario: Small diff
- **WHEN** `changelog.json` is already in the target format and an entry is added in `single` mode
- **THEN** all lines outside the `unreleased` section are unchanged

#### Scenario: Spaces inside messages
- **WHEN** a message contains several consecutive spaces or a line break
- **THEN** the message is identical after writing and reading

#### Scenario: All write paths
- **WHEN** `changelog:add`, `changelog:release` or `changelog:set-release` writes `changelog.json`
- **THEN** the result has the same format in each case

### Requirement: Invalid changelog files are never overwritten
If `changelog.json` is not empty and does not contain a valid JSON object, every command that reads or writes it SHALL fail with a message that names the file. The file MUST remain unchanged. A missing or empty file SHALL be treated as a changelog without entries.

#### Scenario: Conflict markers in the file
- **WHEN** `changelog.json` contains Git conflict markers and `changelog:add` is executed in `single` mode
- **THEN** the command exits with a non-zero exit code
- **AND** `changelog.json` is byte-identical to before

#### Scenario: Release with an invalid file
- **WHEN** `changelog.json` contains invalid JSON and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code
- **AND** `version.yml`, `changelog.json` and all entry files are unchanged

#### Scenario: Empty file
- **WHEN** `changelog.json` is empty and `changelog:add` is executed in `single` mode
- **THEN** the file is created with an `unreleased` section containing the entry

### Requirement: Reading commands accept a missing or empty changelog
If `changelog.json` is missing or empty and no entry files exist, reading commands SHALL exit with code 0 and MUST NOT create the file. `changelog:show` reports that there are no unreleased entries, `changelog:list` returns an empty list, `changelog:suggest-release` recommends `patch`, and `changelog:generate-md` writes only the header. An existing `CHANGELOG.md` is protected by the next requirement.

#### Scenario: Empty list
- **WHEN** `changelog.json` is empty and `changelog:list --json` is executed
- **THEN** the output is `[]` and the exit code is 0

#### Scenario: Missing file is not created by reading
- **WHEN** `changelog.json` is missing and `changelog:show`, `changelog:list`, `changelog:suggest-release` or `changelog:generate-md` is executed
- **THEN** the exit code is 0 and `changelog.json` still does not exist

#### Scenario: Unknown version
- **WHEN** `changelog.json` is missing and `changelog:show --ver=1.0.0` is executed
- **THEN** the command reports that the version does not exist and exits with a non-zero exit code

### Requirement: Existing Markdown files are not replaced without changelog data
If there are neither versions nor unreleased entries and `CHANGELOG.md` already has other content, `changelog:generate-md` MUST fail and leave it unchanged, because the history would be lost otherwise.

#### Scenario: Existing Markdown file without changelog data
- **WHEN** `CHANGELOG.md` contains releases, `changelog.json` is missing or empty and `changelog:generate-md` is executed
- **THEN** the command exits with a non-zero exit code, names the path of `changelog.json` and leaves `CHANGELOG.md` unchanged

### Requirement: Writing commands create a missing changelog
If `changelog.json` is missing, `changelog:release` and `changelog:set-release` SHALL create it with an empty `unreleased` section once all entry files are valid, even if the release is then rejected because there are no entries. `changelog:add` SHALL create it in `single` mode only. An existing file, even an empty one, MUST NOT be created again or replaced by an empty changelog.

#### Scenario: Release without a changelog file and without entries
- **WHEN** `changelog.json` is missing, no entry files exist and `changelog:release` is executed
- **THEN** `changelog.json` exists with an empty `unreleased` section
- **AND** the command exits with a non-zero exit code and `version.yml` is unchanged

#### Scenario: Rejected release with an existing file
- **WHEN** `changelog.json` exists, with or without content, no unreleased entries exist and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code and `changelog.json` is byte-identical to before

#### Scenario: Add in files mode
- **WHEN** `changelog.json` is missing and `changelog:add` is executed in `files` mode
- **THEN** the entry file is created and `changelog.json` still does not exist

### Requirement: changelog.json is replaced atomically
Commands SHALL write `changelog.json` completely to a temporary file in the same directory and then rename it. If encoding or writing fails, the previous file MUST remain intact and the command SHALL exit with a non-zero exit code. The owner, group and permissions of the file MUST be kept.

#### Scenario: Command executed by root
- **WHEN** `changelog.json` belongs to another user and root executes `changelog:add` in `single` mode
- **THEN** the file still belongs to the same user and group

#### Scenario: Encoding error
- **WHEN** the changelog cannot be encoded as JSON
- **THEN** `changelog.json` is unchanged and the command exits with a non-zero exit code

### Requirement: changelog.json is written directly if it cannot be replaced
Commands SHALL write directly to the existing `changelog.json` if its directory is not writable, the file cannot be replaced, or owner and group cannot be kept. It MUST NOT do so if writing the temporary file fails, for example because the disk is full.

#### Scenario: File mounted into a container
- **WHEN** only `changelog.json` itself is mounted into a container and `changelog:add` is executed in `single` mode
- **THEN** the entry is written to the mounted file

### Requirement: No empty type keys for module entries
When an entry with a module is added, the commands SHALL NOT create an empty type key next to `modules`. Existing empty keys may remain.

#### Scenario: First entry of a type with a module
- **WHEN** `unreleased` is empty and `changelog:add --type=feat --module=core --message="New"` is executed in `single` mode
- **THEN** `unreleased` contains the entry below `modules` and no key `feat`
