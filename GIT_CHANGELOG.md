# Changelog
## [unreleased]

### Ci

- Restrict quality-check token and avoid shell expansion in release (#295)

## [1.2.1] - 2026-12-24

### Bug Fixes

- Find the Markdown view in new projects (#293)

### Miscellaneous Tasks

- Remove release notes file for 1.2.0 (#292)

## [1.2.0] - 2026-12-23

### Bug Fixes

- Stop vimeo/psalm dev-master from crashing on PHP 8.4
- Suppress false-positive UnusedParam/PurityAnnotation findings
- Align test matrix with pest v5 and fix Laravel 13 tests (#284)

### Documentation

- Propose one file per unreleased entry; track composer.lock (#286)
- Restructure README, add Dockerfile and fix MCP responses (#290)
- Explain single and files mode for changelog:add (#291)

### Features

- Store unreleased entries in separate files (#289)

### Miscellaneous Tasks

- Update dev dependencies (psalm/plugin-phpunit, pest v5)
- Update psalm plugin, release-drafter v8 and symfony/yaml (#285)
- Remove workarounds for the unstable Psalm 7 builds (#288)

### Styling

- Enforce PHP-CS-Fixer in CI and apply the code style (#287)

## [1.1.0] - 2026-04-24

### Miscellaneous Tasks

- Update stefanzweifel/git-auto-commit-action action to v7 (#265)
- Update release-drafter/release-drafter action to v7 (#269)

## [1.0.0] - 2025-09-02

### Features

- Modules (#262)

### Miscellaneous Tasks

- Update devdependencies (major) (#256)
- Update actions/checkout action to v5 (#259)

## [0.4.1] - 2025-06-19

### Bug Fixes

- Tests (#249)
- For migration to new version of psalm

### Miscellaneous Tasks

- Update dependabot/fetch-metadata action to v2.2.0 (#250)
- Update orhun/git-cliff-action action to v4 (#251)
- Update dependabot/fetch-metadata action to v2.4.0 (#254)
- Update stefanzweifel/git-auto-commit-action action to v6 (#255)
- Migrate config renovate.json (#257)

## [0.4.0] - 2024-06-01

### Update

- New yaml version (#248)

## [0.3.5] - 2024-06-01

### Miscellaneous Tasks

- Lock file maintenance
- Update dependabot/fetch-metadata action to v1.4.0
- Lock file maintenance
- Lock file maintenance
- Update dependabot/fetch-metadata action to v1.5.1
- Lock file maintenance
- Lock file maintenance
- Update dependabot/fetch-metadata action to v1.6.0
- Lock file maintenance
- Lock file maintenance
- Lock file maintenance
- Lock file maintenance
- Lock file maintenance
- Lock file maintenance
- Lock file maintenance
- Update actions/checkout action to v4
- Lock file maintenance
- Lock file maintenance
- Update stefanzweifel/git-auto-commit-action action to v5
- Lock file maintenance
- Lock file maintenance
- Lock file maintenance
- Update github/codeql-action action to v3
- Lock file maintenance
- Lock file maintenance
- Lock file maintenance
- Update release-drafter/release-drafter action to v6
- Update orhun/git-cliff-action action to v3
- Update softprops/action-gh-release action to v2
- Update dependabot/fetch-metadata action to v1.7.0
- Update dependabot/fetch-metadata action to v2

### Styling

- Small optimize

### Build

- Bump pestphp/pest from 2.2.3 to 2.4.0
- Bump friendsofphp/php-cs-fixer from 3.15.1 to 3.16.0
- Bump orchestra/testbench from 8.1.0 to 8.2.1
- Bump vimeo/psalm from 5.8.0 to 5.9.0
- Bump orchestra/testbench from 8.2.1 to 8.3.0
- Bump orchestra/testbench from 8.3.0 to 8.3.1
- Bump pestphp/pest from 2.4.0 to 2.5.0
- Bump guzzlehttp/psr7 from 2.4.4 to 2.5.0
- Bump phpstan/extension-installer from 1.2.0 to 1.3.0
- Bump orchestra/testbench from 8.3.1 to 8.5.0
- Bump pestphp/pest from 2.5.0 to 2.5.3
- Bump orchestra/testbench from 8.5.0 to 8.5.1
- Bump symfony/yaml from 6.2.7 to 6.2.10
- Bump pestphp/pest from 2.5.3 to 2.6.0
- Bump vimeo/psalm from 5.9.0 to 5.11.0
- Bump orchestra/testbench from 8.5.1 to 8.5.2
- Bump pestphp/pest from 2.6.0 to 2.6.1
- Bump orchestra/testbench from 8.5.2 to 8.5.3
- Bump friendsofphp/php-cs-fixer from 3.16.0 to 3.17.0
- Bump vimeo/psalm from 5.11.0 to 5.12.0
- Bump orchestra/testbench from 8.5.3 to 8.5.4
- Bump phpstan/extension-installer from 1.3.0 to 1.3.1
- Bump phpstan/phpstan-phpunit from 1.3.11 to 1.3.13
- Bump pestphp/pest from 2.6.1 to 2.6.2
- Bump symfony/yaml from 6.2.10 to 6.3.0
- Bump orchestra/testbench from 8.5.4 to 8.5.5
- Bump orchestra/testbench from 8.5.5 to 8.5.6
- Bump pestphp/pest from 2.6.2 to 2.6.3
- Bump orchestra/testbench from 8.5.6 to 8.5.8
- Bump pestphp/pest from 2.6.3 to 2.7.0
- Bump friendsofphp/php-cs-fixer from 3.17.0 to 3.18.0
- Bump friendsofphp/php-cs-fixer from 3.18.0 to 3.19.2
- Bump pestphp/pest from 2.7.0 to 2.8.1
- Bump vimeo/psalm from 5.12.0 to 5.13.1
- Bump orchestra/testbench from 8.5.8 to 8.5.9
- Bump friendsofphp/php-cs-fixer from 3.19.2 to 3.20.0
- Bump pestphp/pest from 2.8.1 to 2.8.2
- Bump friendsofphp/php-cs-fixer from 3.20.0 to 3.21.1
- Bump vimeo/psalm from 5.13.1 to 5.14.0
- Bump pestphp/pest from 2.9.4 to 2.10.0
- Bump orchestra/testbench from 8.5.10 to 8.5.11
- Bump pestphp/pest from 2.10.1 to 2.12.1
- Bump vimeo/psalm from 5.14.0 to 5.14.1
- Bump orchestra/testbench from 8.5.11 to 8.5.12
- Bump phpstan/phpstan-deprecation-rules
- Bump pestphp/pest from 2.12.2 to 2.13.0
- Bump orchestra/testbench from 8.5.12 to 8.7.0
- Bump vimeo/psalm from 5.14.1 to 5.15.0
- Bump orchestra/testbench from 8.7.0 to 8.9.0
- Bump pestphp/pest from 2.14.0 to 2.15.0
- Bump friendsofphp/php-cs-fixer from 3.22.0 to 3.23.0
- Bump phpstan/phpstan-phpunit from 1.3.13 to 1.3.14
- Bump pestphp/pest from 2.15.0 to 2.16.0
- Bump orchestra/testbench from 8.9.0 to 8.9.1
- Bump friendsofphp/php-cs-fixer from 3.23.0 to 3.25.1
- Bump orchestra/testbench from 8.9.1 to 8.10.0
- Bump pestphp/pest from 2.16.0 to 2.16.1
- Bump pestphp/pest from 2.16.1 to 2.17.0
- Bump pestphp/pest from 2.17.0 to 2.18.0
- Bump orchestra/testbench from 8.10.0 to 8.10.1
- Bump friendsofphp/php-cs-fixer from 3.25.1 to 3.26.1
- Bump orchestra/testbench from 8.10.1 to 8.10.2
- Bump friendsofphp/php-cs-fixer from 3.26.1 to 3.27.0
- Bump pestphp/pest from 2.18.1 to 2.18.2
- Bump pestphp/pest from 2.18.2 to 2.19.2
- Bump friendsofphp/php-cs-fixer from 3.27.0 to 3.28.0
- Bump orchestra/testbench from 8.10.2 to 8.11.1
- Bump phpstan/phpstan-phpunit from 1.3.14 to 1.3.15
- Bump orchestra/testbench from 8.12.3 to 8.13.0
- Bump pestphp/pest from 2.21.0 to 2.23.2
- Bump friendsofphp/php-cs-fixer from 3.34.1 to 3.35.1
- Bump pestphp/pest from 2.23.2 to 2.24.0
- Bump symfony/yaml from 6.3.3 to 6.3.7
- Bump pestphp/pest from 2.24.0 to 2.24.1
- Bump orchestra/testbench from 8.13.0 to 8.14.0
- Bump friendsofphp/php-cs-fixer from 3.35.1 to 3.37.1
- Bump pestphp/pest from 2.24.1 to 2.24.2
- Bump symfony/yaml from 6.3.7 to 6.3.8
- Bump orchestra/testbench from 8.14.0 to 8.15.0
- Bump pestphp/pest from 2.24.2 to 2.24.3
- Bump friendsofphp/php-cs-fixer from 3.37.1 to 3.38.0
- Bump friendsofphp/php-cs-fixer from 3.38.0 to 3.40.0
- Bump vimeo/psalm from 5.15.0 to 5.16.0
- Bump pestphp/pest from 2.24.3 to 2.25.0
- Bump pestphp/pest from 2.25.0 to 2.26.0
- Bump friendsofphp/php-cs-fixer from 3.40.0 to 3.40.2
- Bump symfony/yaml from 6.3.8 to 6.4.0
- Bump friendsofphp/php-cs-fixer from 3.40.2 to 3.41.1
- Bump orchestra/testbench from 8.16.0 to 8.17.0
- Bump vimeo/psalm from 5.16.0 to 5.17.0
- Bump pestphp/pest from 2.26.0 to 2.28.1
- Bump vimeo/psalm from 5.17.0 to 5.18.0
- Bump friendsofphp/php-cs-fixer from 3.41.1 to 3.42.0
- Bump orchestra/testbench from 8.18.0 to 8.19.0
- Bump friendsofphp/php-cs-fixer from 3.42.0 to 3.45.0
- Bump pestphp/pest from 2.28.1 to 2.30.0
- Bump pestphp/pest from 2.30.0 to 2.31.0
- Bump vimeo/psalm from 5.18.0 to 5.19.0
- Bump orchestra/testbench from 8.19.0 to 8.20.0
- Bump vimeo/psalm from 5.19.0 to 5.20.0
- Bump pestphp/pest from 2.31.0 to 2.32.0
- Bump orchestra/testbench from 8.20.0 to 8.21.1
- Bump friendsofphp/php-cs-fixer from 3.46.0 to 3.48.0
- Bump pestphp/pest from 2.32.0 to 2.33.0
- Bump friendsofphp/php-cs-fixer from 3.48.0 to 3.49.0
- Bump symfony/yaml from 6.4.0 to 6.4.3
- Bump pestphp/pest from 2.33.0 to 2.33.4
- Bump vimeo/psalm from 5.20.0 to 5.21.1
- Bump pestphp/pest from 2.33.4 to 2.34.0
- Bump pestphp/pest-plugin-laravel from 2.2.0 to 2.3.0
- Bump vimeo/psalm from 5.21.1 to 5.22.1
- Bump friendsofphp/php-cs-fixer from 3.49.0 to 3.50.0
- Bump vimeo/psalm from 5.22.1 to 5.22.2
- Bump phpstan/phpstan-phpunit from 1.3.15 to 1.3.16
- Bump friendsofphp/php-cs-fixer from 3.50.0 to 3.51.0
- Bump pestphp/pest from 2.34.0 to 2.34.1
- Bump vimeo/psalm from 5.22.2 to 5.23.0
- Bump psalm/plugin-laravel from 2.8.0 to 2.10.1
- Bump vimeo/psalm from 5.23.0 to 5.23.1
- Bump orchestra/testbench from 8.21.1 to 8.22.0
- Bump pestphp/pest from 2.34.1 to 2.34.4
- Bump orchestra/testbench from 8.22.0 to 8.22.1
- Bump friendsofphp/php-cs-fixer from 3.51.0 to 3.52.1
- Bump pestphp/pest from 2.34.4 to 2.34.5
- Bump orchestra/testbench from 8.22.1 to 8.22.2
- Bump pestphp/pest from 2.34.5 to 2.34.6
- Bump psalm/plugin-laravel from 2.10.1 to 2.11.0
- Bump psalm/plugin-phpunit from 0.18.4 to 0.19.0
- Bump pestphp/pest from 2.34.6 to 2.34.7
- Bump friendsofphp/php-cs-fixer from 3.52.1 to 3.53.0
- Bump orchestra/testbench from 8.22.2 to 8.22.3
- Bump friendsofphp/php-cs-fixer from 3.53.0 to 3.54.0
- Bump pestphp/pest-plugin-laravel from 2.3.0 to 2.4.0
- Bump friendsofphp/php-cs-fixer from 3.54.0 to 3.55.0
- Bump symfony/yaml from 6.4.3 to 6.4.7
- Bump vimeo/psalm from 5.23.1 to 5.24.0
- Bump phpstan/phpstan-phpunit from 1.3.16 to 1.4.0
- Bump friendsofphp/php-cs-fixer from 3.55.0 to 3.56.1
- Bump phpstan/phpstan-deprecation-rules
- Bump friendsofphp/php-cs-fixer from 3.56.1 to 3.57.1
- Bump friendsofphp/php-cs-fixer from 3.57.1 to 3.57.2
- Bump orchestra/testbench from 8.22.3 to 8.23.0

## [0.3.1] - 2023-03-27

### Bug Fixes

- Missing import

### Features

- Add custom path for markdown view

### Miscellaneous Tasks

- Lock file maintenance

### Build

- Bump phpstan/phpstan-phpunit from 1.3.10 to 1.3.11
- Bump pestphp/pest from 2.1.0 to 2.2.3
- Bump orchestra/testbench from 8.0.10 to 8.0.11

## [0.3.0] - 2023-03-25

### Bug Fixes

- Renovate pullrequests
- Cleaup before start tests
- Cleaup before start tests

### Features

- Add test and config path for markdown file

### Miscellaneous Tasks

- Update dependabot/fetch-metadata action to v1.3.6
- Update dependency orchestra/testbench to v8

### Build

- Bump friendsofphp/php-cs-fixer from 3.13.1 to 3.13.2
- Bump pestphp/pest-plugin-laravel from 1.3.0 to 1.4.0
- Bump phpunit/phpunit from 9.5.27 to 9.5.28
- Bump psalm/plugin-laravel from 2.0.2 to 2.3.1
- Bump vimeo/psalm from 5.4.0 to 5.5.0
- Bump friendsofphp/php-cs-fixer from 3.13.2 to 3.14.3
- Bump psalm/plugin-laravel from 2.3.1 to 2.5.0
- Bump symfony/yaml from 6.2.2 to 6.2.5
- Bump symfony/http-kernel from 6.2.5 to 6.2.6
- Bump psalm/plugin-laravel from 2.5.0 to 2.7.0
- Bump phpunit/phpunit from 9.5.28 to 9.6.3
- Bump pestphp/pest from 1.22.3 to 1.22.4
- Bump phpstan/phpstan-phpunit from 1.3.3 to 1.3.4
- Bump friendsofphp/php-cs-fixer from 3.14.3 to 3.14.4
- Bump orchestra/testbench from 7.21.0 to 7.22.0
- Bump psalm/plugin-laravel from 2.7.0 to 2.7.1
- Bump vimeo/psalm from 5.6.0 to 5.7.1
- Bump orchestra/testbench from 8.0.1 to 8.0.4
- Bump phpstan/phpstan-phpunit from 1.3.4 to 1.3.8
- Bump phpstan/phpstan-deprecation-rules
- Bump phpstan/phpstan-phpunit from 1.3.8 to 1.3.10
- Bump psalm/plugin-laravel from 2.7.1 to 2.8.0
- Bump phpunit/phpunit from 9.6.3 to 9.6.4
- Bump orchestra/testbench from 8.0.4 to 8.0.5
- Bump pestphp/pest from 1.22.4 to 1.22.5
- Bump symfony/yaml from 6.2.5 to 6.2.7
- Bump orchestra/testbench from 8.0.5 to 8.0.8
- Bump vimeo/psalm from 5.7.7 to 5.8.0
- Bump friendsofphp/php-cs-fixer from 3.14.4 to 3.15.0
- Bump phpunit/phpunit from 9.6.4 to 9.6.5
- Bump orchestra/testbench from 8.0.8 to 8.0.10
- Bump friendsofphp/php-cs-fixer from 3.15.0 to 3.15.1
- Bump phpstan/phpstan-deprecation-rules

## [0.2.1] - 2022-12-26

### Bug Fixes

- Wrong blade directive

### Miscellaneous Tasks

- Update orhun/git-cliff-action action to v2

## [0.2.0] - 2022-12-23

### Documentation

- Update roadmap

### Features

- Show version in command line
- Version update for artisan and update timestamp always
- Set Release by version from input

### Miscellaneous Tasks

- Update actions/checkout action to v3

### Test

- Fix windows sign in result output
- Update version with new format

## [0.1.1] - 2022-12-23

### Bug Fixes

- Change the constant for default format to 'full'

### Ignore

- Update workflow
- Update cliff toml
- Update workflow name

### System

- Fix toml

## [0.1.0] - 2022-12-22

### Documentation

- Update documentation
- Update doc

### Test

- Fix tests
- Optimize test
- Fix enconding problem on test runner
- Fix assert check in tests
- Use only linux machines for testing

### Build

- Bump symfony/yaml from 6.0.16 to 6.2.2
- Bump phpstan/phpstan-phpunit from 1.3.2 to 1.3.3

### Ignore

- Changelog workflow
- Workflow changelog
- Workflow changelog
- Workflow release
- Workflow
- Workflow
- Remove caches from workflow
- Workflow - fix release build
- Changelog

### System

- Init
- Add pipeline for php lint
- Add cs-fixer file
- Update workflow
- Update changelog actions
- Github workflows
- Fix workflow
- Fix workflow
- Optimize release workflow
- Update scripts to create release without dev packages
- Fix changelog workflow
- Changelog workflow

## [0.0.0] - 2022-12-22

<!-- generated by git-cliff -->
