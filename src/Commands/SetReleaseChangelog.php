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
class SetReleaseChangelog extends BaseCommand
{
    protected $signature = 'changelog:set-release {--rn|releasename= : Name of release} {--vn|versionnumber= : Version for the release}';

    protected $description = 'Create a new Release version in file by user input version';

    private static string $ar_name = 'releasename';

    private static string $ar_version = 'versionnumber';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $name = trim($this->getArgument(self::$ar_name));
            $version = trim($this->getArgument(self::$ar_version));

            $parts = explode('.', $version);
            $major = (int) ($parts[0] ?? 0);
            $minor = (int) ($parts[1] ?? 0);
            $patch = (int) preg_replace('~\D~', '', $parts[2] ?? '0');

            return $this->createRelease($name, VersionCalculator::updateVersion(app(Constants::APP_VERSION_HANDLING)->getContent(), $major, $minor, $patch));
        } catch (\InvalidArgumentException $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }
}
