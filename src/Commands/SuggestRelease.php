<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Commands;

use Lightszentip\LaravelReleaseChangelogGenerator\Util\ChangelogEntries;

/** @psalm-api */
class SuggestRelease extends BaseCommand
{
    private const array MAJOR_TYPES = ['breaking'];

    private const array MINOR_TYPES = ['feat', 'feature'];
    protected $signature = 'changelog:suggest-release';

    protected $description = 'Suggest a version bump type based on unreleased changelog entries';

    public function handle(): int
    {
        try {
            [$type, $reason] = $this->determineType($this->storage()->readUnreleased());

            if ($this->isJson()) {
                return $this->outputJson(['type' => $type, 'reason' => $reason]);
            }

            $this->info("Suggested bump: {$type}");
            $this->line($reason);

            return self::SUCCESS;
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $unreleased
     *
     * @return array{0: string, 1: string}
     */
    private function determineType(array $unreleased): array
    {
        $types = ChangelogEntries::types($unreleased);

        foreach (self::MAJOR_TYPES as $major) {
            if (\in_array($major, $types, true)) {
                return ['major', "Breaking change type '{$major}' found in unreleased entries"];
            }
        }

        foreach (self::MINOR_TYPES as $minor) {
            if (\in_array($minor, $types, true)) {
                return ['minor', "Feature type '{$minor}' found in unreleased entries"];
            }
        }

        if (empty($types)) {
            return ['patch', 'No unreleased entries found; conservative patch bump recommended'];
        }

        return ['patch', 'Only patch-level types ('.implode(', ', $types).') found in unreleased entries'];
    }
}
