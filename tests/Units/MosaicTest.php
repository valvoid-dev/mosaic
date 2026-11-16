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

namespace Valvoid\Mosaic\Tests\Units;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Mosaic\Config\Cache;
use Valvoid\Mosaic\Config\Raw\Raw;
use Valvoid\Mosaic\Mosaic;
use Valvoid\Mosaic\View\View;
use Valvoid\Mosaic\Wrappers\Buffer;
use Valvoid\Mosaic\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;

class MosaicTest extends Wrapper
{
    public function testRawConfig(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $cache = $this->createMock(Cache::class);

        $box->fake('get')
            ->expect(class: Cache::class,
                arguments: ["file" => $file])
            ->return($cache)
            ->expect(class: Raw::class,
                arguments: ["file" => $file, "ids" => "#0"])
            ->fake("inject")
            ->expect(class: View::class,
                arguments: ["config" => ["#0"],

                    // reversed first match
                    "ids" => ["#2", "#1"]]);

        $cache->fake("getData")
            ->return(null)
            ->return(["#0"]);

        $file->fake("require")
            ->expect(file: dirname(__DIR__, 2) .
                "/src/../state/extensions.php")
            ->return([
                "/configs" => "#0",
                "/templates" => ["#1", "#2"]
            ]);

        new Mosaic(
            box: $box,
            file: $file
        );
    }

    public function testCachedConfig(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createStub(File::class);
        $cache = $this->createMock(Cache::class);
        $args = ["#0","/templates" => ["#1", "#2"]];

        $box->fake('get')
            ->expect(class: Cache::class,
                arguments: ["file" => $file])
            ->return($cache)
            ->fake("inject")
            ->expect(class: View::class,
                arguments: ["config" => $args,

                    // reversed first match
                    "ids" => ["#2", "#1"]]);

        $cache->fake("getData")
            ->return($args);

        new Mosaic(
            box: $box,
            file: $file
        );
    }

    public function testDirTraversal(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createStub(File::class);
        $cache = $this->createMock(Cache::class);
        $args = ["#0","/templates" => ["#1", "#2"]];

        $box->fake('get')
            ->expect(class: Cache::class,
                arguments: ["file" => $file])
            ->return($cache)
            ->fake("inject")
            ->expect(class: View::class,
                arguments: ["config" => $args,

                    // reversed first match
                    "ids" => ["#2", "#1"]]);

        $cache->fake("getData")
            ->return($args);

        $mosaic = new Mosaic(
            box: $box,
            file: $file
        );

        $this->expectException(Exception::class);

        $mosaic->getView("/../whatever");
    }

    public function testCachedView(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $cache = $this->createMock(Cache::class);
        $buffer  = $this->createMock(Buffer::class);
        $args = [
            "views" => [
                "verify" => false
            ],
            "/templates" => [
                "#1", "#2"
            ]];

        $box->fake('get')
            ->expect(class: Cache::class,
                arguments: ["file" => $file])
            ->return($cache)
            ->expect(class: Buffer::class)
            ->return($buffer)
            ->fake("inject")
            ->expect(class: View::class,
                arguments: ["config" => $args,

                    // reversed first match
                    "ids" => ["#2", "#1"]]);

        $cache->fake("getData")
            ->return($args);

        $file->fake("exists")
            ->return(true)
            ->fake("require")
            ->expect(data: ["#5"], file: dirname(__DIR__, 2) .
                "/src/../cache/views/#4.php");

        $buffer->fake("activate")
            ->return(true)
            ->fake("get")
            ->return("#3");

        $mosaic = new Mosaic(
            box: $box,
            file: $file
        );

        $this->validate($mosaic->getView("#4", ["#5"]))
            ->as("#3");
    }

    public function testMissingView(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $cache = $this->createMock(Cache::class);
        $buffer  = $this->createMock(Buffer::class);
        $view  = $this->createMock(View::class);
        $args = [
            "views" => [
                "verify" => false
            ],
            "/templates" => [
                "#1", "#2"
            ]];

        $box->fake('get')
            ->expect(class: Cache::class,
                arguments: ["file" => $file])
            ->return($cache)
            ->expect(class: View::class, arguments: ["filename" => "#4"])
            ->return($view)
            ->expect(class: Buffer::class)
            ->return($buffer)
            ->fake("inject")
            ->expect(class: View::class,
                arguments: ["config" => $args,

                    // reversed first match
                    "ids" => ["#2", "#1"]]);

        $cache->fake("getData")
            ->return($args);

        $file->fake("exists")
            ->return(false)
            ->fake("require")
            ->expect(data: ["#5"], file: dirname(__DIR__, 2) .
                "/src/../cache/views/#4.php");

        $buffer->fake("activate")
            ->return(true)
            ->fake("get")
            ->return("#3");

        $view->fake("cache")
            ->return(true);

        $mosaic = new Mosaic(
            box: $box,
            file: $file
        );

        $this->validate($mosaic->getView("#4", ["#5"]))
            ->as("#3");
    }


    public function testModifiedTemplate(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $cache = $this->createMock(Cache::class);
        $buffer  = $this->createMock(Buffer::class);
        $view  = $this->createMock(View::class);
        $args = [
            "views" => [
                "verify" => true
            ],
            "/templates" => [
                "#1", "#2"
            ]];

        $box->fake('get')
            ->expect(class: Cache::class,
                arguments: ["file" => $file])
            ->return($cache)
            ->expect(class: View::class, arguments: ["filename" => "#4"])
            ->return($view)
            ->expect(class: Buffer::class)
            ->return($buffer)
            ->fake("inject")
            ->expect(class: View::class,
                arguments: ["config" => $args,

                    // reversed first match
                    "ids" => ["#2", "#1"]]);

        $cache->fake("getData")
            ->return($args);

        $file->fake("exists")
            ->return(true)
            ->fake("filemtime")
            ->return(6)
            ->fake("require")
            ->expect(data: ["#5"], file: dirname(__DIR__, 2) .
                "/src/../cache/views/#4.php");

        $buffer->fake("activate")
            ->return(true)
            ->fake("get")
            ->return("#3");

        $view->fake("cache")
            ->return(true)
            ->fake("hasChanges")
            ->return(true);

        $mosaic = new Mosaic(
            box: $box,
            file: $file
        );

        $this->validate($mosaic->getView("#4", ["#5"]))
            ->as("#3");
    }
}