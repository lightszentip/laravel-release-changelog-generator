# Spec Delta

## MODIFIED Requirements

### Requirement: The first release candidate has number 1
When the version type `rc` is applied and `prereleasenumber` in the version file is missing, `null` or `0`, the Artisan commands and the MCP server SHALL set it to 1. Otherwise they SHALL increase it by 1.

#### Scenario: Empty prerelease number
- **WHEN** the version is 1.1.0, `prereleasenumber` is `null` and `changelog:release --type=rc` is executed
- **THEN** the new version in `changelog.json` is `1.1.0.rc1` and not `1.1.0`

#### Scenario: Second release candidate
- **WHEN** the version is `1.1.0.rc1` and `changelog:release --type=rc` is executed
- **THEN** the new version in `changelog.json` is `1.1.0.rc2`
