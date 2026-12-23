# prerelease-versions Specification

## Purpose
Defines how release candidates are numbered and when the prerelease part is contained in a version.

## Requirements

### Requirement: The first release candidate has number 1
When the version type `rc` is applied and `prereleasenumber` in `version.yml` is missing, `null` or `0`, the Artisan commands and the MCP server SHALL set it to 1. Otherwise they SHALL increase it by 1.

#### Scenario: Empty prerelease number
- **WHEN** the version is 1.1.0, `prereleasenumber` is `null` and `changelog:release --type=rc` is executed
- **THEN** the new version in `changelog.json` is `1.1.0.rc1` and not `1.1.0`

#### Scenario: Second release candidate
- **WHEN** the version is `1.1.0.rc1` and `changelog:release --type=rc` is executed
- **THEN** the new version in `changelog.json` is `1.1.0.rc2`

### Requirement: The prerelease option controls the displayed version
If the config key `releasechangelog.prerelease` is `false`, `changelog:show-version`, the Blade directive and `showVersion()` SHALL omit the prerelease part, in the same way as for the prerelease number 0. If it is `true`, the output SHALL remain unchanged. The version key in `changelog.json` and the check for existing versions SHALL always include the prerelease part, regardless of this option.

#### Scenario: Prerelease part is hidden
- **WHEN** `prerelease` is `false`, the version is `1.1.0.rc2` and the version is displayed in the format `changelogversion`
- **THEN** the output is `1.1.0`

#### Scenario: Prerelease part is shown
- **WHEN** `prerelease` is `true`, the version is `1.1.0.rc2` and the version is displayed in the format `changelogversion`
- **THEN** the output is `1.1.0.rc2`

#### Scenario: Release candidates stay separate in the changelog
- **WHEN** `prerelease` is `false` and `changelog:release --type=rc` is executed twice, each time with an unreleased entry
- **THEN** `changelog.json` contains two separate versions ending in `rc1` and `rc2`
