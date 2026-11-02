<?php
/*
 * Mosaic - PHP Template Engine
 * Copyright © Valvoid
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace Valvoid\Mosaic\Wrappers;

use Error;

/**
 * File abstraction to improve testability.
 */
class File
{
    /**
     * Returns required file content.
     *
     * @param string $file File.
     * @return mixed Content.
     * @throws Error Internal error.
     */
    public function require(string $file, array $data = []): mixed
    {
        if ($data)
            extract($data, EXTR_SKIP);

        return require $file;
    }

    /**
     * Checks whether a file or directory exists.
     *
     * @param string $file File.
     * @return bool Indicator.
     */
    public function exists(string $file): bool
    {
        return file_exists($file);
    }

    /**
     * Reads entire file into a string.
     *
     * @param string $file File.
     * @return string|false The function returns the read
     * data or false on failure.
     */
    public function get(string $file): string|false
    {
        return file_get_contents($file);
    }

    /**
     * Writes string to file.
     *
     * @param string $file Path to the file where to write the data.
     * @param string $content The data to write.
     * @return int|false The function returns the number of bytes
     * that were written to the file, or false on failure.
     */
    public function put(string $file, string $content): int|false
    {
        return file_put_contents($file, $content);
    }

    /**
     * Deletes a file
     *
     * @param string $file Path to the file.
     * @return bool true on success or false on failure.
     */
    public function unlink(string $file): bool
    {
        return unlink($file);
    }

    /**
     * Returns file modification time
     * @link https://php.net/manual/en/function.filemtime.php
     * @param string $file <p>
     * Path to the file.
     * </p>
     * @return int|false the time the file was last modified, or false on failure.
     */
    public function filemtime(string $file): int|false
    {
        return filemtime($file);
    }
}