<?php

/*
 * This file is part of Laravel Release Changelog Generator
 *
 * (c) lightszentip <lightszentip@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Lightszentip\LaravelReleaseChangelogGenerator\Dto;

/** @psalm-immutable */
class ChangelogItem
{
    private string $issue;

    private string $message;

    /**
     * Creates a new changelog item with a message and optional issue reference.
     *
     * @param string      $message The changelog message or description
     * @param null|string $issue   Optional issue number or reference identifier
     */
    public function __construct(string $message, ?string $issue = null)
    {
        $this->issue = $issue;
        $this->message = $message;
    }

    /**
     * build result.
     *
     * @return array|string[]
     */
    public function build(): array
    {
        $result = ['message' => $this->message];

        if ('' !== trim($this->issue)) {
            $result['issue'] = $this->issue;
        }

        return $result;
    }
}
