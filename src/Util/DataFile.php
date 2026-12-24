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

/**
 * Reads and writes the data files of a project, so that an error never destroys their content.
 *
 * Must not use Laravel, because bin/changelog-mcp runs without a bootstrap.
 *
 * @internal
 *
 * @since 1.3.0
 */
final class DataFile
{
    public static function read(string $path): string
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
    public static function decodeJson(string $json, string $path): array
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
    public static function encodeJson(array $data): string
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);

        // PHP always indents with 4 spaces. Line breaks inside strings are encoded, so only the indentation is changed
        return preg_replace('/^( +)\1/m', '$1', $json)."\n";
    }

    /**
     * Writes a temporary file first, so that an error never leaves an incomplete file.
     */
    public static function write(string $path, string $content): void
    {
        clearstatcache(true, $path);
        $link = is_link($path) ? realpath($path) : false;
        $target = false === $link ? $path : $link;
        self::createDirectory(\dirname($target));

        $exists = file_exists($target);
        if ($exists && !is_writable($target)) {
            throw new \RuntimeException("Cannot write file {$path}");
        }

        // Without write access to the directory, only the file itself can be changed
        if ($exists && !is_writable(\dirname($target))) {
            self::writeDirectly($path, $target, $content);

            return;
        }

        $temporary = $target.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (\strlen($content) !== @file_put_contents($temporary, $content)) {
            // Never write directly here: if the disk is full, the existing file would be lost
            @unlink($temporary);

            throw new \RuntimeException("Cannot write file {$path}");
        }

        // Only root can create files for another user, and a file mounted into a container cannot be replaced
        if (($exists && !self::copyOwnerAndPermissions($target, $temporary)) || !@rename($temporary, $target)) {
            @unlink($temporary);
            self::writeDirectly($path, $target, $content);
        }
    }

    public static function createDirectory(string $directory): void
    {
        if (!is_dir($directory) && !@mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw new \RuntimeException("Cannot create directory {$directory}");
        }
    }

    private static function writeDirectly(string $path, string $target, string $content): void
    {
        if (\strlen($content) !== @file_put_contents($target, $content)) {
            throw new \RuntimeException("Cannot write file {$path}");
        }
    }

    private static function copyOwnerAndPermissions(string $from, string $to): bool
    {
        return (fileowner($from) === fileowner($to) || @chown($to, (int) fileowner($from)))
            && (filegroup($from) === filegroup($to) || @chgrp($to, (int) filegroup($from)))
            && @chmod($to, fileperms($from) & 0o777);
    }
}
