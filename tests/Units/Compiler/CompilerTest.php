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

namespace Valvoid\Mosaic\Tests\Units\Compiler;

use Valvoid\Box\Box;
use Valvoid\Mosaic\Compiler\Compiler;
use Valvoid\Mosaic\Config\Raw\Raw;
use Valvoid\Mosaic\View\View;
use Valvoid\Mosaic\Wrappers\Dir;
use Valvoid\Mosaic\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;

class CompilerTest extends Wrapper
{
    private string $cache;
    private string $extensions;

    public function init(): void
    {
        $root = dirname(__DIR__, 3);
        $this->cache = "$root/src/Compiler/../../cache";
        $this->extensions = "$root/src/Compiler/../../state/extensions.php";

        parent::init();
    }

    public function testClear(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);

        $file->fake("require")
            ->expect(file: $this->extensions)
            ->return([])
            ->fake("exists")
            ->expect(file: $this->cache)
            ->return(true)
            ->fake("unlink")
            ->expect(file: "$this->cache/#0/#00")
            ->return(true)
            ->expect(file: "$this->cache/#1");

        $dir->fake("getFilenames")
            ->expect(dir: $this->cache)
            ->return(["#0", "#1"])
            ->expect(dir: "$this->cache/#0")
            ->return(["#00"])
            ->fake("is")
            ->expect(dir: "$this->cache/#0")
            ->return(true)
            ->expect(dir: "$this->cache/#0/#00")
            ->return(false)
            ->expect(dir: "$this->cache/#1")
            ->fake("delete")
            ->expect(dir: "$this->cache/#0")
            ->return(true)
            ->expect(dir: $this->cache);

        $compiler = new Compiler(
            box: $box,
            file: $file,
            dir: $dir
        );

        $compiler->clear();
    }

    public function testCache(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);
        $config = $this->createMock(Raw::class);
        $view = $this->createMock(View::class);
        $data = [
            "#0" => [
                "#00" => true,
                "#01" => false
            ],
            "#1" => [
                "#11" => "#111"
            ]
        ];

        $file->fake("require")
            ->expect(file: $this->extensions)
            ->return(["/configs" => "###", "/templates" => [0 => "#4", 1 => "#5"]])
            ->fake("exists")
            ->expect(file: $this->cache)
            ->return(false) // no cache to clear
            ->fake("get")
            ->expect(file: $this->extensions)
            ->return('"/templates" => [0 => "#0", 1 => "#1"]')
            ->fake("put")
            ->expect(file: "$this->cache/config.php", content: "<?php return [\n" .
                "\n\t'#0' => [" .
                "\n\t\t'#00' => true," .
                "\n\t\t'#01' => false," .
                "\n\t]," .
                "\n\t'#1' => [" .
                "\n\t\t'#11' => '#111'," .
                "\n\t]," .
                "\n\t\"/templates\" => [0 => \"#0\", 1 => \"#1\"]\n];")
            ->return(1);

        $dir->fake("create")
            ->expect(dir: $this->cache)
            ->return(true)
            ->fake("getFilenames")
            ->expect(dir: "#5")
            ->return(["#50", "#51.mosaic.php"])
            ->expect(dir: "#5/#50")
            ->return(["#500.mosaic.php"])
            ->expect(dir: "#4")
            ->return(["#40.mosaic.php"])
            ->fake("is")
            ->expect(dir: "#5/#50")
            ->return(true)
            ->expect(dir: "#5/#50/#500.mosaic.php")
            ->return(false)
            ->expect(dir: "#5/#51.mosaic.php")
            ->expect(dir: "#4/#40.mosaic.php");

        $box->fake("get")
            ->expect(class: Raw::class,
                arguments: ["file" => $file, "ids" => "###"])
            ->return($config)
            ->expect(class: View::class,
                arguments: ["filename" => "#50/#500"])
            ->return($view)
            ->expect(class: View::class,
                arguments: ["filename" => "#51"])
            ->expect(class: View::class,
                arguments: ["filename" => "#40"])
            ->fake("inject")
            ->expect(class: View::class,
                arguments: ["config" => $data, "ids" => ["#5", "#4"]]);

        $config->fake("getData")
            ->return($data);

        $view->fake("cache")
            ->return(null)
            ->repeat(2);

        $compiler = new Compiler(
            box: $box,
            file: $file,
            dir: $dir
        );

        // hide echo output
        ob_start();

        $compiler->cache();

        ob_get_clean();
    }
}