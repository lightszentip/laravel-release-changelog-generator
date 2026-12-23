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
 * Reads and writes changelog.json and the entry files in the directory "unreleased" next to it.
 *
 * Must not use Laravel, because bin/changelog-mcp runs without a bootstrap.
 *
 * @since 1.2.0
 */
class ChangelogStorage
{
    public const string MODE_SINGLE = 'single';

    public const string MODE_FILES = 'files';

    private const array ENTRY_KEYS = ['type', 'module', 'message', 'issue'];

    /**
     * @param string            $path         path to changelog.json
     * @param string            $mode         where new entries are written, see the MODE_* constants
     * @param null|list<string> $allowedTypes null or an empty list allows every type
     */
    public function __construct(
        private readonly string $path,
        private readonly string $mode = self::MODE_SINGLE,
        private readonly ?array $allowedTypes = null
    ) {}

    /**
     * Content of changelog.json without entry files. A missing or empty file has no content.
     *
     * @return array<array-key, mixed>
     */
    public function read(): array
    {
        $changelog = file_exists($this->path) ? $this->readFile($this->path) : '';
        if ('' === trim($changelog)) {
            return [];
        }

        $changelog = $this->decode($changelog, $this->path);
        if (!\is_array($changelog['unreleased'] ?? [])) {
            throw new \RuntimeException("Invalid changelog file {$this->path}: \"unreleased\" must be an object");
        }

        return $changelog;
    }

    /**
     * Content of changelog.json with the entry files added to "unreleased".
     *
     * @return array<array-key, mixed>
     */
    public function readWithEntryFiles(): array
    {
        $changelog = $this->read();
        $entries = $this->readEntryFiles();

        return [] === $entries ? $changelog : self::withUnreleased($changelog, self::combine($changelog, $entries));
    }

    /**
     * All unreleased entries from changelog.json and the entry files.
     *
     * @return array<array-key, mixed>
     */
    public function readUnreleased(): array
    {
        return self::combine($this->read(), $this->readEntryFiles());
    }

    /**
     * @return null|string name of the created entry file, null in single mode
     */
    public function add(string $type, string $message, string $module = '', string $issue = ''): ?string
    {
        $type = trim($type);
        if (!\in_array($this->mode, [self::MODE_SINGLE, self::MODE_FILES], true)) {
            throw new \InvalidArgumentException("Unknown mode for unreleased entries \"{$this->mode}\", allowed: ".self::MODE_SINGLE.', '.self::MODE_FILES);
        }
        if ('' === $type || '' === trim($message)) {
            throw new \InvalidArgumentException('type and message are required');
        }
        $this->checkType($type);

        if (self::MODE_FILES === $this->mode) {
            return $this->createEntryFile($type, $message, trim($module), trim($issue));
        }

        $changelog = $this->read();
        $unreleased = ChangelogEntries::add(self::combine($changelog, []), $type, trim($module), new ChangelogItem($message, trim($issue)));
        $this->write(self::withUnreleased($changelog, $unreleased));

        return null;
    }

    /**
     * Moves all unreleased entries to a new version and deletes the included entry files.
     *
     * Nothing is written before all checks have passed, except for a missing changelog.json.
     *
     * @param callable(): void $writeVersion   saves the new version number
     * @param callable(): void $restoreVersion undoes $writeVersion if changelog.json cannot be written
     */
    public function release(string $name, string $version, callable $writeVersion, callable $restoreVersion): void
    {
        $changelog = $this->read();
        $entries = $this->readEntryFiles();
        if (!file_exists($this->path)) {
            $this->write(['unreleased' => ChangelogEntries::EMPTY_UNRELEASED]);
        }

        $unreleased = self::combine($changelog, $entries);
        if (0 === ChangelogEntries::count($unreleased)) {
            throw new \RuntimeException('No unreleased entries exist, nothing to release');
        }
        if (\array_key_exists($version, $changelog)) {
            throw new \RuntimeException("Version {$version} already exists in the changelog");
        }

        $changelog = self::withUnreleased($changelog, ChangelogEntries::EMPTY_UNRELEASED);
        $changelog[$version] = array_replace($unreleased, [
            'name' => $name,
            'date' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'release' => true,
        ]);

        try {
            $writeVersion();
            $this->write($changelog);
        } catch (\Throwable $e) {
            $restoreVersion();

            throw $e;
        }

        $this->deleteEntryFiles(array_keys($entries), $version);
    }

    /**
     * @param array<array-key, mixed>              $changelog
     * @param array<string, array<string, string>> $entries
     *
     * @return array<array-key, mixed>
     */
    private static function combine(array $changelog, array $entries): array
    {
        $unreleased = $changelog['unreleased'] ?? ChangelogEntries::EMPTY_UNRELEASED;
        foreach ($entries as $entry) {
            $unreleased = ChangelogEntries::add(
                $unreleased,
                $entry['type'],
                trim($entry['module'] ?? ''),
                new ChangelogItem($entry['message'], $entry['issue'] ?? '')
            );
        }

        return $unreleased;
    }

    /**
     * @param array<array-key, mixed> $changelog
     * @param array<array-key, mixed> $unreleased
     *
     * @return array<array-key, mixed>
     */
    private static function withUnreleased(array $changelog, array $unreleased): array
    {
        return \array_key_exists('unreleased', $changelog)
            ? array_replace($changelog, ['unreleased' => $unreleased])
            : ['unreleased' => $unreleased] + $changelog;
    }

    private function entryDirectory(): string
    {
        return \dirname($this->path).\DIRECTORY_SEPARATOR.'unreleased';
    }

    /**
     * @return array<string, array<string, string>> path => entry, sorted by file name
     */
    private function readEntryFiles(): array
    {
        $directory = $this->entryDirectory();
        if (!is_dir($directory)) {
            return [];
        }
        $names = @scandir($directory);
        if (false === $names) {
            throw new \RuntimeException("Cannot read directory {$directory}");
        }
        sort($names, SORT_STRING);

        $entries = [];
        foreach ($names as $name) {
            $path = $directory.\DIRECTORY_SEPARATOR.$name;
            if (str_ends_with($name, '.json') && !is_dir($path)) {
                $entries[$path] = $this->readEntryFile($path);
            }
        }

        return $entries;
    }

    /**
     * @return array<string, string>
     */
    private function readEntryFile(string $path): array
    {
        $entry = $this->decode($this->readFile($path), $path);

        $unknown = array_diff(array_map('strval', array_keys($entry)), self::ENTRY_KEYS);
        if ([] !== $unknown) {
            throw new \RuntimeException("Invalid entry file {$path}: unknown key ".implode(', ', $unknown));
        }
        foreach ($entry as $key => $value) {
            if (!\is_string($value)) {
                throw new \RuntimeException("Invalid entry file {$path}: \"{$key}\" must be a string");
            }
        }
        foreach (['type', 'message'] as $key) {
            if ('' === trim($entry[$key] ?? '')) {
                throw new \RuntimeException("Invalid entry file {$path}: \"{$key}\" is required");
            }
        }

        $entry['type'] = trim($entry['type']);

        try {
            $this->checkType($entry['type']);
        } catch (\InvalidArgumentException $e) {
            throw new \RuntimeException("Invalid entry file {$path}: ".$e->getMessage(), 0, $e);
        }

        return $entry;
    }

    private function createEntryFile(string $type, string $message, string $module, string $issue): string
    {
        $entry = ['type' => $type, 'module' => $module, 'message' => $message, 'issue' => $issue];
        $json = self::encode(array_filter($entry, static fn (string $value) => '' !== $value));
        $directory = $this->entryDirectory();
        self::createDirectory($directory);

        $parts = array_filter([gmdate('YmdHis'), self::slug($module), self::slug($type)], static fn (string $part) => '' !== $part);
        $name = implode('-', [...$parts, bin2hex(random_bytes(4))]).'.json';
        $path = $directory.\DIRECTORY_SEPARATOR.$name;

        // Mode x fails if the file exists, so another entry is never overwritten
        $file = @fopen($path, 'x');
        if (false === $file) {
            throw new \RuntimeException("Cannot create entry file {$path}");
        }
        $written = @fwrite($file, $json);
        if (!fclose($file) || \strlen($json) !== $written) {
            @unlink($path);

            throw new \RuntimeException("Cannot write entry file {$path}");
        }

        return $name;
    }

    /**
     * @param list<string> $paths
     */
    private function deleteEntryFiles(array $paths, string $version): void
    {
        $remaining = array_filter($paths, static fn (string $path) => !@unlink($path) && file_exists($path));
        if ([] !== $remaining) {
            throw new \RuntimeException(
                "Version {$version} was created, but these entry files could not be deleted: ".implode(', ', $remaining)
                .'. Delete them manually, otherwise the next release contains them again'
            );
        }
    }

    private function checkType(string $type): void
    {
        if (\in_array($type, ChangelogEntries::META_KEYS, true)) {
            throw new \InvalidArgumentException("The type \"{$type}\" is reserved");
        }
        if (null !== $this->allowedTypes && [] !== $this->allowedTypes && !\in_array($type, $this->allowedTypes, true)) {
            throw new \InvalidArgumentException("The type \"{$type}\" is not allowed, allowed: ".implode(', ', $this->allowedTypes));
        }
    }

    private function readFile(string $path): string
    {
        $content = @file_get_contents($path);
        if (false === $content) {
            throw new \RuntimeException("Cannot read file {$path}");
        }

        return $content;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decode(string $json, string $path): array
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException("Invalid JSON in {$path}: ".$e->getMessage(), 0, $e);
        }
        // Decoded as an array, {} and [] cannot be distinguished
        if (!\is_array($data) || !str_starts_with(ltrim($json), '{')) {
            throw new \RuntimeException("Invalid JSON in {$path}: an object is required");
        }

        return $data;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function encode(array $data): string
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);

        // PHP always indents with 4 spaces. Line breaks inside strings are encoded, so only the indentation is changed
        return preg_replace('/^( +)\1/m', '$1', $json)."\n";
    }

    /**
     * Writes a temporary file first, so that an error never leaves an incomplete changelog.json.
     *
     * @param array<array-key, mixed> $changelog
     */
    private function write(array $changelog): void
    {
        $json = self::encode($changelog);
        clearstatcache(true, $this->path);
        $link = is_link($this->path) ? realpath($this->path) : false;
        $target = false === $link ? $this->path : $link;
        self::createDirectory(\dirname($target));

        $exists = file_exists($target);
        if ($exists && !is_writable($target)) {
            throw new \RuntimeException("Cannot write file {$this->path}");
        }

        // Without write access to the directory, only the file itself can be changed
        if ($exists && !is_writable(\dirname($target))) {
            $this->writeDirectly($target, $json);

            return;
        }

        $temporary = $target.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (\strlen($json) !== @file_put_contents($temporary, $json)) {
            // Never write directly here: if the disk is full, the existing file would be lost
            @unlink($temporary);

            throw new \RuntimeException("Cannot write file {$this->path}");
        }

        // Only root can create files for another user, and a file mounted into a container cannot be replaced
        if (($exists && !self::copyOwnerAndPermissions($target, $temporary)) || !@rename($temporary, $target)) {
            @unlink($temporary);
            $this->writeDirectly($target, $json);
        }
    }

    private function writeDirectly(string $target, string $json): void
    {
        if (\strlen($json) !== @file_put_contents($target, $json)) {
            throw new \RuntimeException("Cannot write file {$this->path}");
        }
    }

    private static function copyOwnerAndPermissions(string $from, string $to): bool
    {
        return (fileowner($from) === fileowner($to) || @chown($to, (int) fileowner($from)))
            && (filegroup($from) === filegroup($to) || @chgrp($to, (int) filegroup($from)))
            && @chmod($to, fileperms($from) & 0o777);
    }

    private static function createDirectory(string $directory): void
    {
        if (!is_dir($directory) && !@mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw new \RuntimeException("Cannot create directory {$directory}");
        }
    }

    private static function slug(string $value): string
    {
        $value = strtr($value, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', 'ß' => 'ss']);
        $value = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($value)), '-');

        return rtrim(substr($value, 0, 40), '-');
    }
}
