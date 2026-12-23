## ADDED Requirements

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
`changelog:generate-md` SHALL use the `name` value of a module as its heading. If `modules` is an associative array without `name`, the key SHALL be used as before.

#### Scenario: Module from changelog:add
- **WHEN** an entry was added with `--module=Energy` and `changelog:generate-md` is executed
- **THEN** the heading contains `Energy` and not the list index `0`

#### Scenario: Associative modules
- **WHEN** `modules` uses the module names as keys
- **THEN** the heading contains the key
