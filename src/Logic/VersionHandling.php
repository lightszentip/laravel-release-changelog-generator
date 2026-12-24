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
use Lightszentip\LaravelReleaseChangelogGenerator\Util\VersionStorage;

/** @psalm-api */
class VersionHandling
{
    /**
     * The parsed contents of the version file.
     *
     * @var array<string, mixed>
     */
    protected array $contents;

    protected VersionStorage $storage;

    /**
     * File and parsed content before the last call of save().
     *
     * @var null|array{file: string, contents: array<string, mixed>}
     */
    private ?array $previous = null;

    /**
     * Initialize the VersionHandling instance by loading the version file in the configured path.
     */
    public function __construct()
    {
        $this->storage = new VersionStorage(FileHandler::pathVersion());
        $this->contents = $this->storage->read();
    }

    /**
     * Increment the minor version number and save the changes to the version file.
     *
     * Uses the VersionCalculator to increment the minor version in the contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementMinor(): void
    {
        $this->contents = VersionCalculator::incrementMinor($this->contents);
        $this->saveContents();
    }

    /**
     * Increment the major version number and save the changes to the version file.
     *
     * Uses the VersionCalculator to increment the major version in the contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementMajor(): void
    {
        $this->contents = VersionCalculator::incrementMajor($this->contents);
        $this->saveContents();
    }

    /**
     * Increment the patch version number and save the changes to the version file.
     *
     * Uses the VersionCalculator to increment the patch version in the contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementPatch(): void
    {
        $this->contents = VersionCalculator::incrementPatch($this->contents);
        $this->saveContents();
    }

    /**
     * Increment the pre-release version number and save the changes to the version file.
     *
     * Uses the VersionCalculator to increment the pre-release version in the contents
     * and automatically saves the updated version with a new timestamp.
     */
    public function incrementPreRelease(): void
    {
        $this->contents = VersionCalculator::incrementPreRelease($this->contents);
        $this->saveContents();
    }

    /**
     * Update the version to specific major, minor, and patch numbers and save the changes.
     *
     * Uses the VersionCalculator to set the version to the specified values in the contents
     * and automatically saves the updated version with a new timestamp.
     *
     * @param int $major The major version number to set
     * @param int $minor The minor version number to set
     * @param int $patch The patch version number to set
     */
    public function updateVersion(int $major, int $minor, int $patch): void
    {
        $this->contents = VersionCalculator::updateVersion($this->contents, $major, $minor, $patch);
        $this->saveContents();
    }

    /**
     * Update only the timestamp in the version file without changing version numbers.
     *
     * Saves the current contents to file, which automatically updates the timestamp
     * to the current time without modifying any version numbers.
     */
    public function updateTimestamp(): void
    {
        $this->saveContents();
    }

    /**
     * Get the current contents of the version file.
     *
     * Returns the parsed contents that are currently loaded in memory,
     * which may include any unsaved modifications.
     *
     * @return mixed The parsed contents from the version file
     */
    public function getContent(): mixed
    {
        return $this->contents;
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
        $this->previous = ['file' => $this->storage->readRaw(), 'contents' => $this->contents];
        $this->contents = $contents;
        $this->storage->write($contents);
    }

    /**
     * Undo the last call of save(), in the version file and in memory.
     */
    public function restore(): void
    {
        if (null === $this->previous) {
            return;
        }
        $this->contents = $this->previous['contents'];
        $file = $this->previous['file'];
        $this->previous = null;
        $this->storage->writeRaw($file);
    }

    /**
     * Save the current contents to the version file with updated timestamp.
     *
     * Updates the timestamp fields in the contents with the current time
     * and date, then writes the entire contents back to the version file.
     */
    private function saveContents(): void
    {
        $this->contents = self::withCurrentTimestamp($this->contents);
        $this->storage->write($this->contents);
    }
}
