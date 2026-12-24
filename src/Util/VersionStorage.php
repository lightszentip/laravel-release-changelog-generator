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

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads and writes the version file, either version.json or the deprecated version.yml.
 *
 * Must not use Laravel, because bin/changelog-mcp runs without a bootstrap.
 *
 * @since 1.3.0
 */
class VersionStorage
{
    public const string JSON_FILE = 'version.json';

    /** Deprecated since 1.3.0, will be removed in 2.0 */
    public const string YAML_FILE = 'version.yml';

    public function __construct(private readonly string $path) {}

    /**
     * Path of the version file in use. version.json takes precedence and is also the default if no file exists.
     */
    public static function resolve(string $directory): string
    {
        $json = $directory.\DIRECTORY_SEPARATOR.self::JSON_FILE;
        $yaml = $directory.\DIRECTORY_SEPARATOR.self::YAML_FILE;

        return !file_exists($json) && file_exists($yaml) ? $yaml : $json;
    }

    public static function isYaml(string $path): bool
    {
        return \in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['yml', 'yaml'], true);
    }

    /**
     * Converts version.yml to version.json and deletes version.yml.
     *
     * @return bool false if the directory only contains version.json
     */
    public static function convert(string $directory): bool
    {
        $jsonPath = $directory.\DIRECTORY_SEPARATOR.self::JSON_FILE;
        $yamlPath = $directory.\DIRECTORY_SEPARATOR.self::YAML_FILE;

        if (file_exists($jsonPath)) {
            if (file_exists($yamlPath)) {
                throw new \RuntimeException("Both {$jsonPath} and {$yamlPath} exist, delete the outdated file");
            }

            return false;
        }
        if (!file_exists($yamlPath)) {
            throw new \RuntimeException("Version file not found: {$yamlPath}");
        }

        $contents = (new self($yamlPath))->read();
        foreach (['major', 'minor', 'patch'] as $key) {
            if (!\is_int($contents[$key])) {
                throw new \RuntimeException("Cannot convert {$yamlPath}: \"{$key}\" has leading zeros ({$contents[$key]}), which version.json does not support. Remove them first");
            }
        }
        $json = new self($jsonPath);
        $json->write($contents);
        if ($json->read() !== $contents) {
            @unlink($jsonPath);

            throw new \RuntimeException("The content of {$yamlPath} cannot be stored as JSON");
        }
        if (!@unlink($yamlPath)) {
            throw new \RuntimeException("{$jsonPath} was created, but {$yamlPath} could not be deleted. Delete it manually");
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function read(): array
    {
        $content = $this->readRaw();
        $version = self::isYaml($this->path) ? $this->parseYaml($content) : DataFile::decodeJson($content, $this->path);

        foreach (['major', 'minor', 'patch'] as $key) {
            $value = $version[$key] ?? null;
            // parseYaml() only leaves numbers with leading zeros as strings
            $isPadded = self::isYaml($this->path) && \is_string($value) && ctype_digit($value);
            if (!$isPadded && (!\is_int($value) || $value < 0)) {
                throw new \RuntimeException("Invalid version file {$this->path}: \"{$key}\" must be a non-negative integer");
            }
        }

        return $version;
    }

    /**
     * Unchanged content of the file, to undo a change with writeRaw().
     */
    public function readRaw(): string
    {
        if (!file_exists($this->path)) {
            throw new \RuntimeException("Version file not found: {$this->path}");
        }

        return DataFile::read($this->path);
    }

    /**
     * @param array<string, mixed> $version
     */
    public function write(array $version): void
    {
        $this->writeRaw(self::isYaml($this->path) ? Yaml::dump($version) : DataFile::encodeJson($version));
    }

    public function writeRaw(string $content): void
    {
        DataFile::write($this->path, $content);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseYaml(string $content): array
    {
        try {
            $version = Yaml::parse($content);
        } catch (ParseException $e) {
            throw new \RuntimeException("Invalid YAML in {$this->path}: ".$e->getMessage(), 0, $e);
        }
        if (!\is_array($version)) {
            throw new \RuntimeException("Invalid YAML in {$this->path}: a mapping is required");
        }

        // Quoted numbers were always accepted in version.yml. Leading zeros are part of the version, for example 2024.08.01
        foreach (['major', 'minor', 'patch'] as $key) {
            $value = $version[$key] ?? null;
            if (\is_string($value) && ctype_digit($value) && (string) (int) $value === $value) {
                $version[$key] = (int) $value;
            }
        }

        return $version;
    }
}
