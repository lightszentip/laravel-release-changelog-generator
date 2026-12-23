# unreleased-files Specification

## Purpose
Defines how unreleased entries are stored in one file per entry to avoid merge conflicts, and how a release collects them.

## Requirements

### Requirement: Storage mode for unreleased entries is configurable
The package SHALL provide the config key `releasechangelog.unreleased_mode` with the values `single` and `files`. The default SHALL be `single`. The mode SHALL only control where new entries are written.

#### Scenario: Default mode
- **WHEN** `unreleased_mode` is not configured and `changelog:add` is executed
- **THEN** the entry is added to the `unreleased` section of `changelog.json`
- **AND** no entry file is created

#### Scenario: Invalid mode
- **WHEN** `unreleased_mode` has a value other than `single` or `files` and `changelog:add` is executed
- **THEN** the command exits with a non-zero exit code and names the allowed values
- **AND** no file is changed

### Requirement: changelog:add writes one file per entry in files mode
In `files` mode, `changelog:add` SHALL create exactly one new JSON file in `.changes/unreleased/` below the configured `path` and MUST NOT change `changelog.json`. The directory SHALL be created if it is missing. The file contains `type` and `message`, plus `module` and `issue` if they were given.

#### Scenario: Entry with module and issue
- **WHEN** `changelog:add --type=fix --module=Energy --issue=42 --message="Fix"` is executed in `files` mode
- **THEN** one new file with `type`, `module`, `issue` and `message` exists in `.changes/unreleased/`
- **AND** `changelog.json` is byte-identical to before

#### Scenario: Entry without optional values
- **WHEN** an entry is added in `files` mode without module and issue
- **THEN** the file contains only `type` and `message`

#### Scenario: Several entries in quick succession
- **WHEN** `changelog:add` is executed twice in a row in `files` mode
- **THEN** two different files exist and the first one is unchanged

#### Scenario: JSON output
- **WHEN** `changelog:add` is executed in `files` mode with `--json`
- **THEN** the output contains `success`, `type`, `message` and `file` with the name of the created file

### Requirement: Entry file names are readable and unique
Entry files SHALL be named `YYYYMMDDHHMMSS-<module>-<type>-<8 hex characters>.json` with the creation time in UTC. The module part SHALL be omitted if no module was given. Module and type SHALL be converted to lowercase ASCII with hyphens and limited to 40 characters each. An existing file MUST NOT be overwritten. The file content SHALL be authoritative, not the name.

#### Scenario: Module with umlauts and slash
- **WHEN** a `fix` entry for the module `Energy / Zählerverwaltung` is added
- **THEN** the file name matches `<timestamp>-energy-zaehlerverwaltung-fix-<8 hex characters>.json`
- **AND** the file contains the module name unchanged

#### Scenario: No module
- **WHEN** a `fix` entry without a module is added
- **THEN** the file name matches `<timestamp>-fix-<8 hex characters>.json`

#### Scenario: Module contains path characters
- **WHEN** an entry for the module `../../etc` is added
- **THEN** the file is created directly in `.changes/unreleased/`

#### Scenario: Name and content differ
- **WHEN** the module inside an entry file was changed afterwards
- **THEN** the entry is assigned to the module from the file content

### Requirement: Allowed types can be restricted
The package SHALL provide the config key `releasechangelog.allowed_types` with a list of types. The default SHALL be `null`, which allows every type. If a list is set, it SHALL apply to `changelog:add` in both modes and to entry files. Entries already in `changelog.json` SHALL NOT be checked. The reserved names `name`, `date`, `release` and `modules` SHALL always be rejected as types.

#### Scenario: Unknown type with a list
- **WHEN** `allowed_types` is `['feat', 'fix']` and `changelog:add --type=faet --message="New"` is executed
- **THEN** the command exits with a non-zero exit code, names the allowed types and changes no file

#### Scenario: No list configured
- **WHEN** `allowed_types` is not configured and an entry with the type `security` is added
- **THEN** the entry is saved

#### Scenario: Old entries with a type that is not in the list
- **WHEN** `changelog.json` contains unreleased entries with a type that is not in the list and `changelog:release` is executed
- **THEN** the release succeeds and contains these entries

#### Scenario: Reserved name as type
- **WHEN** `changelog:add --type=modules --message="New"` is executed
- **THEN** the command exits with a non-zero exit code and changes no file

### Requirement: Parallel branches do not conflict
Entries that were added in `files` mode on different branches SHALL be mergeable with Git without a conflict.

#### Scenario: Two branches with one entry each
- **WHEN** two branches from the same commit each add an entry for the same module and are merged one after the other
- **THEN** both merges succeed without a conflict
- **AND** unreleased contains both entries

### Requirement: Unreleased combines both sources
Commands that read unreleased entries SHALL combine the `unreleased` section of `changelog.json` with all entry files, regardless of the configured mode. Entries from `changelog.json` come first, followed by entry files in ascending file name order. Entries with the same module name SHALL be merged into one module, regardless of the module format. Reading MUST NOT change any file.

#### Scenario: Entries in both sources
- **WHEN** `changelog.json` contains an entry for module `Energy`, an entry file contains another one for `Energy`, and `changelog:show --json` is executed
- **THEN** the output contains the module `Energy` once with both entries, the one from `changelog.json` first

#### Scenario: Entry files exist in single mode
- **WHEN** the mode is `single` and entry files exist
- **THEN** `changelog:show`, `changelog:suggest-release` and `changelog:generate-md` include them

#### Scenario: Only entry files exist
- **WHEN** `changelog.json` is missing, empty or has no `unreleased` section, and entry files exist
- **THEN** unreleased consists of the entries from the files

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
- **AND** all entry files still exist and `version.yml` has its previous content

#### Scenario: An entry file cannot be deleted
- **WHEN** `changelog.json` was written but an included entry file cannot be deleted
- **THEN** the command exits with a non-zero exit code and names the file and the version already created

#### Scenario: Custom version path
- **WHEN** `version_path` differs from the default and `changelog.json` cannot be written during a release
- **THEN** `version.yml` in the configured path has its previous content
- **AND** the version reported in the same process is the previous one

### Requirement: Existing versions are never overwritten
If the version to be created already exists in `changelog.json`, `changelog:release` and `changelog:set-release` SHALL fail with a message that names the version. `changelog.json`, `version.yml` and all entry files MUST remain unchanged.

#### Scenario: set-release with an existing version
- **WHEN** `changelog.json` contains version 1.0.0 and `changelog:set-release --releasename="Test" --versionnumber="1.0.0"` is executed
- **THEN** the command exits with a non-zero exit code and names the version 1.0.0
- **AND** `changelog.json`, `version.yml` and all entry files are unchanged

#### Scenario: Timestamp release of an existing version
- **WHEN** the current version already exists in `changelog.json` and `changelog:release --type=timestamp` is executed
- **THEN** the command exits with a non-zero exit code and changes no file

#### Scenario: Timestamp release of a new version
- **WHEN** the current version does not exist in `changelog.json`, unreleased contains entries and `changelog:release --type=timestamp` is executed
- **THEN** the release succeeds with the current version number

### Requirement: Releases without entries are rejected
If neither `changelog.json` nor the entry files contain unreleased entries, `changelog:release` and `changelog:set-release` SHALL fail with a message that there are no entries. `version.yml` MUST remain unchanged. Types and modules without entries do not count as entries.

#### Scenario: Empty unreleased section
- **WHEN** `unreleased` contains no entries, no entry files exist and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code
- **AND** `changelog.json` and `version.yml` are unchanged

#### Scenario: Only empty types
- **WHEN** `unreleased` contains only `"feat": []` and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code

### Requirement: Invalid entry files stop the command
An entry file SHALL be invalid if it is not a JSON object, if `type` or `message` is missing or empty, if a value is not a string, if `type` is a reserved name or not in a configured `allowed_types` list, or if it contains unknown keys. Commands that read unreleased entries SHALL fail and name the file. Only files ending in `.json` are considered.

#### Scenario: Release with an invalid entry file
- **WHEN** an entry file is invalid and `changelog:release` is executed
- **THEN** the command exits with a non-zero exit code and names the file
- **AND** `version.yml`, `changelog.json` and all entry files are unchanged

#### Scenario: Other files in the directory
- **WHEN** `.changes/unreleased/` contains a `.gitkeep`
- **THEN** the file is ignored and not deleted on release
