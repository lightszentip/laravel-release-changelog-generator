# module-aware-reads Specification

## Purpose
Defines how entries inside modules are included when the changelog is shown, counted, evaluated and rendered, for both forms of `modules`.

## Requirements

### Requirement: Both module formats are supported
All commands and the MCP server SHALL support `modules` as a list of objects with `name` and as an associative array. If a module has no `name`, its key SHALL be used as the module name. New entries SHALL be added to the existing module with the same name. Commands MUST NOT convert existing modules from one format to the other. New modules SHALL be added as objects with `name`.

#### Scenario: Add to an associative module
- **WHEN** `modules` is `{"Energy": {"feat": [...]}}` and `changelog:add --type=fix --module=Energy --message="Fix"` is executed in `single` mode
- **THEN** the entry is stored below `modules.Energy.fix`
- **AND** `Energy` exists only once and still uses the key as its name

#### Scenario: Entry file for an associative module
- **WHEN** `unreleased` contains the associative module `Energy`, an entry file belongs to `Energy` and `changelog:release` is executed
- **THEN** the new version contains the module `Energy` once with both entries

#### Scenario: Associative modules are evaluated
- **WHEN** unreleased contains only a `feat` entry inside an associative module
- **THEN** `changelog:suggest-release` recommends `minor` and `changelog:show` displays the module name

### Requirement: suggest-release evaluates module entries
`changelog:suggest-release` SHALL evaluate the types of entries inside `modules` in the same way as entries without a module. The highest matching type wins. Types without entries SHALL be ignored.

#### Scenario: Feature only inside a module
- **WHEN** unreleased contains only one `feat` entry inside a module
- **THEN** the command recommends `minor`

#### Scenario: Breaking change inside a module
- **WHEN** unreleased contains a `feat` entry without a module and a `breaking` entry inside a module
- **THEN** the command recommends `major`

#### Scenario: Empty type key
- **WHEN** unreleased contains `"feat": []` and one `fix` entry inside a module
- **THEN** the command recommends `patch`

### Requirement: changelog:show displays module entries
The text output of `changelog:show` SHALL show module entries grouped by module name and type, for unreleased and for released versions. Types without entries SHALL NOT be shown. The structure of the `--json` output SHALL remain unchanged.

#### Scenario: Version with modules
- **WHEN** `changelog:show --ver=1.0.0` is executed and the version contains entries inside modules
- **THEN** the output contains the module names, their types and all messages

### Requirement: changelog:list counts module entries
The entry count in `changelog:list` SHALL include all entries with and without a module.

#### Scenario: Mixed entries
- **WHEN** a version contains one entry without a module and two entries inside modules
- **THEN** the count is 3

### Requirement: Markdown shows module names
`changelog:generate-md` SHALL use the `name` value of a module as its heading. For modules without `name`, the key SHALL be used.

#### Scenario: Module from changelog:add
- **WHEN** an entry was added with `--module=Energy` and `changelog:generate-md` is executed
- **THEN** the heading contains `Energy` and not the list index `0`

#### Scenario: Associative modules
- **WHEN** `modules` uses the module names as keys
- **THEN** the heading contains the key
