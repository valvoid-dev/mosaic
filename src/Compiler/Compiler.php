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

namespace Valvoid\Mosaic\Compiler;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Mosaic\Config\Raw\Raw as RawConfig;
use Valvoid\Mosaic\View\View;
use Valvoid\Mosaic\Wrappers\Dir;
use Valvoid\Mosaic\Wrappers\File;

/**
 * Compiler to optimize template and config extensions.
 */
class Compiler
{
    /** @var array */
    private array $extensions;

    /** @var string */
    private string $cache = __DIR__ . "/../../cache";

    /** @var array Cached template names. */
    private array $templates = [];

    /**
     * Constructs the compiler.
     *
     * @param Box $box Dependency container.
     * @param File $file Wrapper.
     * @throws Exception
     */
    public function __construct(
        private readonly Box $box,
        private readonly File $file,
        private readonly Dir $dir)
    {
        $this->extensions = $file

            // default error is enough
            ->require(__DIR__ . "/../../state/extensions.php");
    }

    /**
     * Caches views and config.
     *
     * @throws Exception
     */
    public function cache(): void
    {
        $config = $this->box->get(RawConfig::class,

            // recycle object since
            // stateless wrapper
            file: $this->file,
            ids: $this->extensions["/configs"])
            ->getData();

        // drop current
        $this->clear();
        $this->dir->create($this->cache);
        $this->writeConfig($config);

        // raw template dirs
        // reverse asc order to desc to match first
        // cached version blocks overridden
        $ids = array_reverse($this->extensions["/templates"]);

        $this->box->inject(View::class,

            // inject cached config
            config: $config,
            ids: $ids);

        foreach ($ids as $id) {
            echo "\033[4;32m$id\033[0m\n";

            $this->cacheTemplates($id, "");
        }
    }

    /**
     * Writes readable config.
     *
     * @throws Exception
     */
    private function writeConfig(array $config): void
    {
        $content = "";

        // parse to readable config
        foreach ($config as $category => $entries) {
            $content .= "\n\t'$category' => [";

            foreach ($entries as $key => $value) {
                if (is_string($value))
                    $value = "'$value'";

                elseif (is_bool($value))
                    $value = $value ?
                        'true' :
                        'false';

                $content .= "\n\t\t'$key' => $value,";
            }

            $content .= "\n\t],";
        }

        $extensions = __DIR__ . "/../../state/extensions.php";
        $state = $this->file->get($extensions);

        if ($state === false)
            throw new Exception(
                "Cant get content from file '$extensions'."
            );

        if (false === preg_match(

            // package dirs are relative
            // keep them raw as code and
            // the same dir depth
            '/"\/templates"\s*=>\s*\[.*?]/s',
            $state, $matches))
            throw new Exception(
                "Can extract template dirs from file '$extensions'."
            );

        if (false === $this->file->put(
            "$this->cache/config.php",
            "<?php return [\n" .
            "$content\n\t" .

            // get all from one file
            // append templates to common file
            $matches[0] . "\n];"))
            throw new Exception(
                "Cant write '$this->cache/config.php'."
            );
    }

    /**
     * @param string $dir
     * @param string $path
     * @throws Exception
     */
    private function cacheTemplates(string $dir, string $path): void
    {
        $filenames = $this->dir->getFilenames($dir);

        if ($filenames === false)
            throw new Exception(
                "Can't read templates from dir '$dir'"
            );

        foreach ($filenames as $filename)
            if ($filename != "." && $filename != "..") {
                $file = "$dir/$filename";

                if ($path !== "")
                    $filename = "$path/$filename";

                if ($this->dir->is($file))
                    $this->cacheTemplates($file, $filename);

                elseif (str_ends_with($filename, ".mosaic.php")) {

                    // drop file extension ".mosaic.php" = 11
                    $filename = substr($filename, 0, -11);

                    // desc order
                    // first match already done
                    if (in_array($filename, $this->templates))
                        continue;

                    // compile template
                    $this->box->get(View::class,

                        // drop file extension
                        filename: $filename)
                        ->cache();

                    $this->templates[] = $filename;

                    echo "- $filename\n";

                // templates only
                // do not allow other file types
                } else throw new Exception(
                    "Can't cache template '$filename'."
                );
            }
    }

    /**
     * Clears cache.
     *
     * @throws Exception
     */
    public function clear(): void
    {
        if ($this->file->exists($this->cache))
            $this->deleteDir($this->cache);
    }

    /**
     * Deletes directory.
     *
     * @param string $dir Absolute dir name.
     * @throws Exception
     */
    private function deleteDir(string $dir): void
    {
        $filenames = $this->dir->getFilenames($dir);

        if ($filenames === false)
            throw new Exception(
                "Can't read dir '$dir'"
            );

        // cant drop non-empty dir
        // drop nested files first
        foreach ($filenames as $filename)
            if ($filename != "." && $filename != "..") {
                $file = "$dir/$filename";

                if ($this->dir->is($file))
                    $this->deleteDir($file);

                elseif (false === $this->file->unlink($file))
                    throw new Exception(
                        "Can't unlink '$file'"
                    );
            }

        // empty dir
        if (false === $this->dir->delete($dir))
            throw new Exception(
                "Can't delete dir '$dir'"
            );
    }
}