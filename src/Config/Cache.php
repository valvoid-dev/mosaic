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

namespace Valvoid\Mosaic\Config;

use Valvoid\Mosaic\Wrappers\File;

/**
 * Cached config wrapper to get entries.
 */
class Cache
{
    /** @var array|null Default parameters. */
    private array|null $data = null;

    /**
     * Constructs the config.
     *
     * @param File $file File wrapper.
     */
    public function __construct(File $file)
    {
        $config = __DIR__ . "/../../cache/config.php";

        if ($file->exists($config))
            $this->data = $file->require($config);
    }

    /**
     * Returns default parameters or
     * null for no cached config.
     *
     * @return null|array<string, string> Default parameters.
     */
    public function getData(): array|null
    {
        return $this->data;
    }
}