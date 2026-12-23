## ADDED Requirements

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

### Requirement: changelog.json is replaced atomically
Commands SHALL write `changelog.json` completely to a temporary file in the same directory and then rename it. If encoding or writing fails, the previous file MUST remain intact and the command SHALL exit with a non-zero exit code.

#### Scenario: Encoding error
- **WHEN** the changelog cannot be encoded as JSON
- **THEN** `changelog.json` is unchanged and the command exits with a non-zero exit code

### Requirement: No empty type keys for module entries
When an entry with a module is added, the commands SHALL NOT create an empty type key next to `modules`. Existing empty keys may remain.

#### Scenario: First entry of a type with a module
- **WHEN** `unreleased` is empty and `changelog:add --type=feat --module=core --message="New"` is executed in `single` mode
- **THEN** `unreleased` contains the entry below `modules` and no key `feat`
