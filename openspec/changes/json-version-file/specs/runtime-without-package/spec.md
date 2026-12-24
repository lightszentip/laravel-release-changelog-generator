# Spec Delta

## Purpose
Defines what applications can rely on to show their version and changelog in production if the package is only installed as a development dependency.

## ADDED Requirements

### Requirement: Data files are readable without the package
`version.json` and `changelog.json` SHALL contain everything needed to show the version number and all released entries. Reading them MUST NOT require the package, `symfony/yaml` or another additional dependency.

#### Scenario: Version on a page
- **WHEN** the service provider is not registered, `version.json` contains 1.2.0 and a page uses the documented version example
- **THEN** the page shows `1.2.0`

#### Scenario: Version changed without a release
- **WHEN** the version was changed with `changelog:update-version` and a page uses the documented version example without the package
- **THEN** the page shows the new version

### Requirement: Documented changelog example
The documentation SHALL contain an example view for the changelog that works without the package. It SHALL show released versions only, newest first, with the entries of all types and modules in both module formats. Messages MUST be escaped.

#### Scenario: Several releases
- **WHEN** `changelog.json` contains unreleased entries and the versions 1.9.0 and 1.10.0, and the example is rendered without the service provider
- **THEN** 1.10.0 is shown before 1.9.0 and the unreleased entries are not shown

#### Scenario: Both module formats
- **WHEN** one version stores `modules` as a list with `name` and another one uses the module names as keys
- **THEN** the page shows the module names and entries of both versions

#### Scenario: HTML in a message
- **WHEN** a message contains `<script>`
- **THEN** the page shows it as text

### Requirement: Published config works without the package
The published `config/releasechangelog.php` MUST NOT use classes or functions of the package, so that it can stay in the application if the package is not installed.

#### Scenario: Production installation
- **WHEN** the config file is published and the application starts without the package
- **THEN** the application starts without an error

### Requirement: Development-only installation is documented
The README SHALL describe the installation with `composer require --dev` and the steps for moving an existing application to it. It SHALL state that `@releasechangelog` and `app('releasechangelog.version')` need the package in production.

#### Scenario: Existing application
- **WHEN** a user follows the documented steps in an application that uses `@releasechangelog`
- **THEN** the application shows its version after `composer install --no-dev`
