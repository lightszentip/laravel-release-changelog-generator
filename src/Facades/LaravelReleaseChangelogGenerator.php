<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Facades;

use Illuminate\Support\Facades\Facade as LaravelFacade;

/**
 * @see \Lightszentip\LaravelReleaseChangelogGenerator\LaravelReleaseChangelogGenerator
 *
 * @psalm-api
 */
class LaravelReleaseChangelogGenerator extends LaravelFacade
{
    /** @psalm-pure */
    #[\Override]
    protected static function getFacadeAccessor(): string
    {
        return 'releasechangelog';
    }
}
