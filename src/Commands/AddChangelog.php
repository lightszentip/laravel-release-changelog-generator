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

/** @psalm-api */
class AddChangelog extends BaseCommand
{
    protected $signature = 'changelog:add {--type= : Type of change} {--i|issue=} {--m|module=} {--message= : Changelog Message} ';

    protected $description = 'Add new item to changelog';

    public function handle(): int
    {
        try {
            $issue = $this->getArgument('issue', true);
            $module = $this->getArgument('module', true);
            $type = trim($this->getArgument('type'));
            $message = trim($this->getArgument('message'));

            $file = $this->storage()->add($type, $message, $module, $issue);

            if ($this->isJson()) {
                return $this->outputJson(['success' => true, 'type' => $type, 'message' => $message] + (null === $file ? [] : ['file' => $file]));
            }

            return self::SUCCESS;
        } catch (\InvalidArgumentException $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        } catch (\Exception $e) {
            return $this->isJson() ? $this->errorJson($e->getMessage()) : $this->failure('Error: '.$e->getMessage());
        }
    }
}
