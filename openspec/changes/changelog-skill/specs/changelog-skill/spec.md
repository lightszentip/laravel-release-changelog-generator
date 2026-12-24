# Spec Delta

## Purpose
Defines the skill that tells AI agents how to maintain the changelog and create releases with this package, and how it is installed with Laravel Boost.

## ADDED Requirements

### Requirement: The package contains a skill
The package SHALL contain the skill `changelog-management` as `resources/boost/skills/changelog-management/SKILL.md`. The front matter SHALL contain exactly `name` and `description` as single-line text. `name` MUST be identical to the name of the directory. The installed Composer package MUST contain the file.

#### Scenario: Valid front matter
- **WHEN** the front matter of the file is parsed as YAML
- **THEN** it contains only `name` with the value `changelog-management` and a non-empty `description`

#### Scenario: Installed package
- **WHEN** the package archive is created with `git archive`
- **THEN** it contains the skill

### Requirement: The skill explains how to add entries
The skill SHALL describe when an entry is useful, how to choose the type, module and issue, and that messages are written for users of the application in the language of the existing entries. It SHALL tell the agent to respect the allowed types.

#### Scenario: Change without effect for users
- **WHEN** an agent with the skill finishes a refactoring that users cannot notice
- **THEN** the skill tells it not to add an entry

### Requirement: The skill protects releases
The skill SHALL tell the agent to show the unreleased entries and the suggested version type before a release, and to create the release only after the user has confirmed it.

#### Scenario: Release is requested
- **WHEN** a user asks an agent with the skill to prepare a release
- **THEN** the instructions require a summary and a confirmation before `changelog:release` or `create_release` is called

### Requirement: The skill forbids manual changes
The skill SHALL tell the agent to use only the commands or MCP tools and not to edit `changelog.json`, the version file or the generated `CHANGELOG.md` directly.

#### Scenario: Entry has to be added
- **WHEN** an agent with the skill has to add an entry
- **THEN** the instructions name `add_entry` and `changelog:add` as the only ways

### Requirement: The skill names only existing commands and tools
Every Artisan command, option, MCP tool and version type in the skill MUST exist in the same version of the package. The skill SHALL work with either the MCP server or Artisan alone.

#### Scenario: Command is renamed
- **WHEN** the skill names a command or an MCP tool that does not exist
- **THEN** the test suite fails

### Requirement: Laravel Boost can install the skill
Laravel Boost SHALL offer the skill if the package is a direct dependency in `require` or `require-dev`. Laravel Boost MUST NOT become a dependency of the package.

#### Scenario: Development dependency
- **WHEN** the package is in `require-dev` and `php artisan boost:install` is executed
- **THEN** the package is offered with its skill
- **AND** the installed skill has the same content as the file in the package
