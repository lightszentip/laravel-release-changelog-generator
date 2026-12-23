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

use Lightszentip\LaravelReleaseChangelogGenerator\Logic\VersionCalculator;
use Lightszentip\LaravelReleaseChangelogGenerator\Util\Constants;

/** @psalm-api */
class ReleaseChangelog extends BaseCommand
{
    protected $signature = 'changelog:release {--rn|releasename= : Name of release} {--t|type=patch : Which update the current version - patch, minor, major, rc, timestamp}';

    protected $description = 'Create a new Release version in file';

    private static string $ar_name = 'releasename';

    private static string $ar_type = 'type';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $type = trim($this->getArgument(self::$ar_type));
            $name = trim($this->getArgument(self::$ar_name));

            if (!\in_array($type, ['patch', 'minor', 'major', 'rc', 'timestamp'], true)) {
                $msg = 'Please use timestamp, rc, patch, minor or major for a release';

                return $this->isJson() ? $this->errorJson($msg) : $this->failure($msg);
            }

            return $this->createRelease($name, VersionCalculator::incrementByType(app(Constants::APP_VERSION_HANDLING)->getContent(), $type));
        } catch (\InvalidArgumentException $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }
}
