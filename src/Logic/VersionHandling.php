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

use Lightszentip\LaravelReleaseChangelogGenerator\Util\FileHandler;
use Symfony\Component\Yaml\Yaml;

/** @psalm-api */
class VersionHandling
{
    /**
     * The parsed YAML contents from the version file.
     */
    protected mixed $yamlContents;

    /**
     * The file path to the version.yml file.
     */
    protected string $yamlPath;

    /**
     * File and parsed content before the last call of save().
     *
     * @var null|array{file: string, contents: mixed}
     */
    private ?array $previous = null;

    /**
     * Initialize the VersionHandling instance by loading the version YAML file.
     *
     * Constructs the path to the version.yml file using the configured version path
     * and loads its contents into memory for manipulation.
     */
    public function __construct()
    {
        $this->yamlPath = FileHandler::pathVersion();
        $this->yamlContents = Yaml::parse(file_get_contents($this->yamlPath));
    }

    /**
     * Increment the minor version number and save the changes to the YAML file.
     *
     * Uses the VersionCalculator to increment the minor version in the YAML contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementMinor(): void
    {
        $this->yamlContents = VersionCalculator::incrementMinor($this->yamlContents);
        $this->saveYamlContent();
    }

    /**
     * Increment the major version number and save the changes to the YAML file.
     *
     * Uses the VersionCalculator to increment the major version in the YAML contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementMajor(): void
    {
        $this->yamlContents = VersionCalculator::incrementMajor($this->yamlContents);
        $this->saveYamlContent();
    }

    /**
     * Increment the patch version number and save the changes to the YAML file.
     *
     * Uses the VersionCalculator to increment the patch version in the YAML contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementPatch(): void
    {
        $this->yamlContents = VersionCalculator::incrementPatch($this->yamlContents);
        $this->saveYamlContent();
    }

    /**
     * Increment the pre-release version number and save the changes to the YAML file.
     *
     * Uses the VersionCalculator to increment the pre-release version in the YAML contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementPreRelease(): void
    {
        $this->yamlContents = VersionCalculator::incrementPreRelease($this->yamlContents);
        $this->saveYamlContent();
    }

    /**
     * Update the version to specific major, minor, and patch numbers and save the changes.
     *
     * Uses the VersionCalculator to set the version to the specified values in the YAML contents
     * and automatically saves the updated version with a new timestamp.
     *
     * @param int $major The major version number to set
     * @param int $minor The minor version number to set
     * @param int $patch The patch version number to set
     */
    public function updateVersion(int $major, int $minor, int $patch): void
    {
        $this->yamlContents = VersionCalculator::updateVersion($this->yamlContents, $major, $minor, $patch);
        $this->saveYamlContent();
    }

    /**
     * Update only the timestamp in the version file without changing version numbers.
     *
     * Saves the current YAML contents to file, which automatically updates the timestamp
     * to the current time without modifying any version numbers.
     */
    public function updateTimestamp(): void
    {
        $this->saveYamlContent();
    }

    /**
     * Get the current contents of the version YAML file.
     *
     * Returns the parsed YAML contents that are currently loaded in memory,
     * which may include any unsaved modifications.
     *
     * @return mixed The parsed YAML contents from the version file
     */
    public function getContent(): mixed
    {
        return $this->yamlContents;
    }

    /**
     * @param array<string, mixed> $contents
     *
     * @return array<string, mixed>
     */
    public static function withCurrentTimestamp(array $contents): array
    {
        $contents['timestamp']['timestamp'] = time();
        $contents['timestamp']['date'] = date('Y-m-d H:i');

        return $contents;
    }

    /**
     * Save new contents to the version file without changing them.
     *
     * @param array<string, mixed> $contents
     */
    public function save(array $contents): void
    {
        $this->previous = ['file' => file_get_contents($this->yamlPath), 'contents' => $this->yamlContents];
        $this->yamlContents = $contents;
        $this->writeFile(Yaml::dump($contents));
    }

    /**
     * Undo the last call of save(), in the version file and in memory.
     */
    public function restore(): void
    {
        if (null === $this->previous) {
            return;
        }
        $this->yamlContents = $this->previous['contents'];
        $file = $this->previous['file'];
        $this->previous = null;
        $this->writeFile($file);
    }

    /**
     * Save the current YAML contents to the version file with updated timestamp.
     *
     * Updates the timestamp fields in the YAML contents with the current time
     * and date, then writes the entire contents back to the version.yml file.
     */
    private function saveYamlContent(): void
    {
        $this->yamlContents = self::withCurrentTimestamp($this->yamlContents);
        $this->writeFile(Yaml::dump($this->yamlContents));
    }

    private function writeFile(string $content): void
    {
        if (\strlen($content) !== file_put_contents($this->yamlPath, $content)) {
            throw new \RuntimeException("Cannot write file {$this->yamlPath}");
        }
    }
}
