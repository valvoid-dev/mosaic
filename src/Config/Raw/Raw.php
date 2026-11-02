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

namespace Valvoid\Mosaic\Config\Raw;

use Exception;
use Valvoid\Mosaic\Wrappers\Dir;
use Valvoid\Mosaic\Wrappers\File;

/**
 * Raw config wrapper to get entries.
 */
class Raw
{
    /** @var Dir Directory wrapper. */
    private Dir $dirWrapper;

    /** @var File File wrapper. */
    private File $fileWrapper;

    /** @var Normalizer Common util. */
    private Normalizer $normalizer;

    /** @var array Default parameters. */
    private array $data;

    /**
     * Constructs the config.
     *
     * @param Dir $dir Dir wrapper.
     * @param File $file File wrapper.
     * @param array $ids
     * @param Normalizer $normalizer
     * @throws Exception Error.
     */
    public function __construct(Dir $dir, File $file, array $ids,
                                Normalizer $normalizer)
    {
        $this->dirWrapper = $dir;
        $this->fileWrapper = $file;
        $this->normalizer = $normalizer;

        // default
        $this->loadConfig(__DIR__ . "/../../../configs/mosaic.php");

        // custom extensions
        foreach ($ids as $path)
            if ($this->dirWrapper->is($path))
                $this->loadConfigs($path);

            else $this->loadConfig($path);

        // remove ballast
        $this->normalizer->reset();

        $this->data = $this->normalizer->getData();
    }

    /**
     * @param string $dir
     * @throws Exception
     */
    private function loadConfigs(string $dir): void
    {
        // scan dir wrapper
        $filenames = $this->dirWrapper->getFilenames($dir);

        if ($filenames === false)
            throw new Exception(
                "Can't read config files from dir '$dir'"
            );

        foreach ($filenames as $filename)
            if ($filename != "." && $filename != "..") {
                $file = "$dir/$filename";

                // maybe nested dirs
                if ($this->dirWrapper->is($file))
                    $this->loadConfigs($file);

                else $this->loadConfig($file);
            }
    }

    /**
     * @param string $file
     * @throws Exception
     */
    private function loadConfig(string $file): void
    {
        $this->normalizer->add(

            // require wrapper
            // default error is enough
            $this->fileWrapper->require($file));
    }

    /**
     * Returns default parameters.
     *
     * @return array<string, string> Default parameters.
     */
    public function getData(): array
    {
        return $this->data;
    }
}