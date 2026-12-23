<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Logic;

/**
 * Version Calculator.
 *
 * @since 0.0.0
 *
 * @psalm-immutable
 */
class VersionCalculator
{
    /**
     * Increments the minor version number and resets patch and prerelease numbers to zero.
     *
     * @param array $yamlVersionConfig The version configuration array containing major, minor, patch, and prereleasenumber keys
     *
     * @return array The updated version configuration array with incremented minor version and reset patch and prerelease numbers
     */
    /** @psalm-pure */
    public static function incrementMinor(array $yamlVersionConfig): array
    {
        ++$yamlVersionConfig['minor'];
        $yamlVersionConfig['patch'] = 0;
        $yamlVersionConfig['prereleasenumber'] = 0;

        return $yamlVersionConfig;
    }

    /**
     * Increments the patch version number and resets the prerelease number to zero.
     *
     * @param array $yamlVersionConfig The version configuration array containing major, minor, patch, and prereleasenumber keys
     *
     * @return array The updated version configuration array with incremented patch version and reset prerelease number
     */
    /** @psalm-pure */
    public static function incrementPatch(array $yamlVersionConfig): array
    {
        ++$yamlVersionConfig['patch'];
        $yamlVersionConfig['prereleasenumber'] = 0;

        return $yamlVersionConfig;
    }

    /**
     * Increments the prerelease version number, the first prerelease has number 1.
     *
     * @param array $yamlVersionConfig The version configuration array containing major, minor, patch, and prereleasenumber keys
     *
     * @return array The updated version configuration array with incremented prerelease number
     */
    /** @psalm-pure */
    public static function incrementPreRelease(array $yamlVersionConfig): array
    {
        $yamlVersionConfig['prereleasenumber'] = (int) ($yamlVersionConfig['prereleasenumber'] ?? 0) + 1;

        return $yamlVersionConfig;
    }

    /**
     * Increments the major version number and resets minor, patch, and prerelease numbers to zero.
     *
     * @param array $yamlVersionConfig The version configuration array containing major, minor, patch, and prereleasenumber keys
     *
     * @return array The updated version configuration array with incremented major version and reset minor, patch, and prerelease numbers
     */
    /** @psalm-pure */
    public static function incrementMajor(array $yamlVersionConfig): array
    {
        ++$yamlVersionConfig['major'];
        $yamlVersionConfig['minor'] = 0;
        $yamlVersionConfig['patch'] = 0;
        $yamlVersionConfig['prereleasenumber'] = 0;

        return $yamlVersionConfig;
    }

    /**
     * Updates the version configuration with specific major, minor, and patch values and resets prerelease number to zero.
     *
     * @param array $yamlVersionConfig The version configuration array containing major, minor, patch, and prereleasenumber keys
     * @param int   $major             The new major version number to set
     * @param int   $minor             The new minor version number to set
     * @param int   $patch             The new patch version number to set
     *
     * @return array The updated version configuration array with the specified version numbers and reset prerelease number
     */
    /** @psalm-pure */
    public static function updateVersion(array $yamlVersionConfig, int $major, int $minor, int $patch): array
    {
        $yamlVersionConfig['major'] = $major;
        $yamlVersionConfig['minor'] = $minor;
        $yamlVersionConfig['patch'] = $patch;
        $yamlVersionConfig['prereleasenumber'] = 0;

        return $yamlVersionConfig;
    }

    /**
     * Calculates the next version without saving it.
     *
     * @param array  $yamlVersionConfig The version configuration array containing major, minor, patch, and prereleasenumber keys
     * @param string $type              patch, minor, major, rc or timestamp (keeps the version number)
     *
     * @return array The updated version configuration array
     */
    /** @psalm-pure */
    public static function incrementByType(array $yamlVersionConfig, string $type): array
    {
        return match ($type) {
            'patch' => self::incrementPatch($yamlVersionConfig),
            'minor' => self::incrementMinor($yamlVersionConfig),
            'major' => self::incrementMajor($yamlVersionConfig),
            'rc' => self::incrementPreRelease($yamlVersionConfig),
            default => $yamlVersionConfig,
        };
    }
}
