<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Util;

use Lightszentip\LaravelReleaseChangelogGenerator\Dto\ChangelogItem;

/**
 * Adds, counts and evaluates the entries of one version, including the entries inside modules.
 *
 * Must not use Laravel, because bin/changelog-mcp runs without a bootstrap.
 *
 * @since 1.2.0
 */
class ChangelogEntries
{
    public const array META_KEYS = ['name', 'date', 'release', 'modules'];

    public const array EMPTY_UNRELEASED = ['name' => 'tbd', 'date' => '', 'release' => false];

    /**
     * @param array<array-key, mixed> $version
     *
     * @return array<array-key, mixed>
     */
    public static function add(array $version, string $type, string $module, ChangelogItem $item): array
    {
        if ('' === $module) {
            return self::append($version, $type, $item);
        }

        $modules = $version['modules'] ?? [];
        if (!\is_array($modules)) {
            throw new \RuntimeException('Invalid changelog: "modules" must be a list or an object');
        }

        foreach ($modules as $key => $data) {
            if (\is_array($data) && self::moduleName($key, $data) === $module) {
                $modules[$key] = self::append($data, $type, $item);
                $version['modules'] = $modules;

                return $version;
            }
        }

        $modules[] = self::append(['name' => $module], $type, $item);
        $version['modules'] = $modules;

        return $version;
    }

    /**
     * Types with at least one entry, without entries inside modules.
     *
     * @param array<array-key, mixed> $data a version or a module
     *
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function byType(array $data): array
    {
        return array_filter(
            $data,
            static fn (mixed $value, int|string $key) => \is_array($value) && [] !== $value && !\in_array((string) $key, self::META_KEYS, true),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Modules with at least one entry. A module without a name uses its key as the name.
     *
     * @param array<array-key, mixed> $version
     *
     * @return list<array{name: string, types: array<array-key, array<array-key, mixed>>}>
     */
    public static function modules(array $version): array
    {
        $result = [];
        $modules = $version['modules'] ?? [];
        foreach (\is_array($modules) ? $modules : [] as $key => $data) {
            $types = \is_array($data) ? self::byType($data) : [];
            if ([] !== $types) {
                $result[] = ['name' => self::moduleName($key, $data), 'types' => $types];
            }
        }

        return $result;
    }

    /**
     * All types with at least one entry, including types inside modules.
     *
     * @param array<array-key, mixed> $version
     *
     * @return list<string>
     */
    public static function types(array $version): array
    {
        $types = array_keys(self::byType($version));
        foreach (self::modules($version) as $module) {
            $types = [...$types, ...array_keys($module['types'])];
        }

        return array_values(array_unique(array_map('strval', $types)));
    }

    /**
     * @param array<array-key, mixed> $version
     */
    public static function count(array $version): int
    {
        $count = 0;
        foreach ([self::byType($version), ...array_column(self::modules($version), 'types')] as $types) {
            $count += array_sum(array_map('count', $types));
        }

        return $count;
    }

    /**
     * Whether a changelog has neither versions nor unreleased entries.
     *
     * @param array<array-key, mixed> $changelog
     */
    public static function isEmpty(array $changelog): bool
    {
        $unreleased = $changelog['unreleased'] ?? [];
        unset($changelog['unreleased']);

        return [] === $changelog && (!\is_array($unreleased) || 0 === self::count($unreleased));
    }

    /**
     * All released versions, newest first.
     *
     * @param array<array-key, mixed> $changelog
     *
     * @return list<array{version: string, name: string, date: string, count: int}>
     */
    public static function releases(array $changelog): array
    {
        unset($changelog['unreleased']);
        uksort($changelog, 'version_compare');

        $result = [];
        foreach (array_reverse($changelog, true) as $version => $data) {
            if (\is_array($data)) {
                $result[] = [
                    'version' => (string) $version,
                    'name' => (string) ($data['name'] ?? ''),
                    'date' => (string) ($data['date'] ?? ''),
                    'count' => self::count($data),
                ];
            }
        }

        return $result;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function moduleName(int|string $key, array $data): string
    {
        $name = $data['name'] ?? '';

        return \is_string($name) && '' !== $name ? $name : (string) $key;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private static function append(array $data, string $type, ChangelogItem $item): array
    {
        $entries = $data[$type] ?? [];
        if (!\is_array($entries)) {
            throw new \RuntimeException("Invalid changelog: \"{$type}\" must be a list of entries");
        }
        $entries[] = $item->build();
        $data[$type] = $entries;

        return $data;
    }
}
