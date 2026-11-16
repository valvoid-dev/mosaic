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

namespace Valvoid\Mosaic;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Mosaic\Config\Cache as CachedConfig;
use Valvoid\Mosaic\Config\Raw\Raw as RawConfig;
use Valvoid\Mosaic\View\View;
use Valvoid\Mosaic\Wrappers\Buffer;
use Valvoid\Mosaic\Wrappers\File;

/**
 * Template engine to generate website views from reusable, static
 * files with dynamic data.
 */
class Mosaic
{
    /** @var array|null Config. */
    private array|null $config;

    /**
     * Constructs the template engine.
     *
     * @param Box $box Dependency container.
     * @param File $file Wrapper.
     * @throws Exception
     */
    public function __construct(
        private readonly Box $box,
        private readonly File $file)
    {
        $this->config = $box->get(CachedConfig::class,

            // recycle object since
            // stateless wrapper
            file: $file)
            ->getData();

        // cache variation or
        // raw fallback
        if ($this->config !== null)
            $box->inject(View::class,

                // raw template dirs
                // reverse asc order to desc to match first
                ids: array_reverse($this->config["/templates"]),
                config: $this->config);

        else {
            $extensions = $file

                // default error is enough
                ->require(__DIR__ . "/../state/extensions.php");

            $this->config = $box->get(RawConfig::class,

                // recycle object since
                // stateless wrapper
                file: $file,
                ids: $extensions["/configs"])
                ->getData();

            $box->inject(View::class,

                // raw template dirs
                // reverse asc order to desc to match first
                ids: array_reverse($extensions["/templates"]),
                config: $this->config);
        }
    }

    /**
     * Returns compiled templates with injected arguments
     * rendered to an output string view.
     *
     * @param string $filename Initial template filename without
     * ".mosaic.php" extension, with leading slash and relative to
     * templates directory.
     * @param array $arguments Arguments to inject.
     * @return string View.
     * @throws Exception
     */
    public function getView(string $filename, array $arguments = []): string
    {
        // validate readable filename
        // prevent dir traversal
        if (str_contains($filename, "../"))
            throw new Exception(
                "Template name '$filename' contains directory traversal."
            );

        // cached templates are compiled .php files called views
        $file = __DIR__ . "/../cache/views/$filename.php";

        // compile view if it does not exist
        if ($this->file->exists($file) === false) {
            $view = $this->box->get(View::class,

                // tokenize templates
                // starting with init file
                filename: $filename);

            $view->cache();

        // otherwise verify if enabled
        } elseif ($this->config["views"]["verify"] === true) {
            $view = $this->box->get(View::class,

                // tokenize templates
                // starting with init file
                filename: $filename);

            $mtime = $this->file->filemtime($file);

            if ($mtime === false)
                throw new Exception(
                    "Cant read modification time '$file'"
                );

            // recompile if template files have changed
            if ($view->hasChanges($mtime))
                $view->cache();
        }

        $buffer = $this->box->get(Buffer::class);

        if ($buffer->activate() === false)
            throw new Exception(
                "Cannot start output buffering."
            );

        $this->file->require($file, $arguments);

        $output = $buffer->get();

        if ($output === false)
            throw new Exception(
                "Cannot read output buffering."
            );

        return $output;
    }
}