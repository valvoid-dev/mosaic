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

namespace Valvoid\Mosaic\Tests\Units\View;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Mosaic\View\Template\Elements\Element;
use Valvoid\Mosaic\View\Template\Filters\Filter;
use Valvoid\Mosaic\View\Template\Template;
use Valvoid\Mosaic\View\View;
use Valvoid\Mosaic\Wrappers\Dir;
use Valvoid\Mosaic\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;
use function OpenTelemetry\Instrumentation\hook;

class ViewTest extends Wrapper
{
    private string $cache;

    public function init(): void
    {
        $this->cache = dirname(__DIR__, 3) .
            "/src/View/../../cache/views";

        parent::init();
    }

    public function testReference(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);
        $template = $this->createMock(Template::class);

        $file->fake("exists")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true)
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3")
            ->fake("put")
            ->expect(file: "$this->cache/#0.php",
                content: "#000000#111111")
            ->return(1);

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template);

        $template->fake("getTokens")
            ->return([[
                "element" => "fragment",
                "id" => "#000",
                "arguments" => null
            ],[
                "element" => null,
                "id" => null,
                "arguments" => "#000000" // plain fragment content
            ],[
                "element" => "/fragment",
                "id" => null,
                "arguments" => null
            ]]) // tokenize done

            ->return([[
                "element" => "#000", // overlay
            ],[
                "element" => "#111", // fallback
            ],[
                "element" => null,
                "arguments" => "#111111" // plain fragment content
            ],[
                "element" => "/111",
            ],[
                "element" => "#222", // nothing
            ]])

            ->return([[
                "element" => null,
                "arguments" => "#000000" // plain fragment content
            ]])
            ->expect(id: "#000")
            ->expect(id: "#111")
            ->return([])
            ->expect(id: "#222");

        $dir->fake("is")
            ->expect(dir: $this->cache)
            ->return(true);

        $view = new View(
            filename: "#0",
            box: $box,
            config: ["filters" => ["#5" => "#6", "#11" => "#12", "escape" => "#6"],
                "views" => ["escape" => true]],
            ids: ["#1"],
            file: $file,
            dir: $dir
        );

        $view->cache();
    }

    public function testElement(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);
        $template = $this->createMock(Template::class);
        $element = $this->createMock(Element::class);

        $file->fake("exists")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true)
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3")
            ->fake("put")
            ->expect(file: "$this->cache/#0.php",

                // wrapped plain and
                // inline element and
                // cascade like "break 2" element
                content: "<?php #7 ?>#8<?php #1333 ?><?php #44 ?><?php #10 ?>")
            ->return(1);

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template)
            ->expect(class: "#6")
            ->return($element)
            ->expect(class: "#12");

        $template->fake("getTokens")
            ->return([]) // jump over tokenize
            ->return([[
                "element" => "5#", // open element
                "id" => null,
                "arguments" => "#4"
            ],[ // wrapped plain content
                "element" => null,
                "id" => null,
                "arguments" => "#8"
            ],[ // wrapped inline
                "element" => "11#",
                "id" => null,
                "arguments" => "#8"
            ],[
                "element" => "44#", // cascade like "break 2" element
                "id" => null,
                "arguments" => "#9"
            ],[
                "element" => "/5#", // close element
                "id" => null,
                "arguments" => "#9"
            ]]);

        $dir->fake("is")
            ->expect(dir: $this->cache)
            ->return(true);

        $element->fake("getContent")
            ->expect(name: "5#", arguments: "#4") // open
            ->return("#7")
            ->expect(name: "11#", arguments: "#8") // open
            ->return("#1333")
            ->expect(name: "44#", arguments: "#9")
            ->return(null) // cascade like "break 2" element belongs to parent
            ->expect(name: "44#", arguments: "#9")
            ->return("#44")
            ->expect(name: "/5#", arguments: "#9")
            ->return(null) // nested inline do not render
            ->expect(name: "/5#", arguments: "#9")
            ->return("#10"); // close content

        $view = new View(
            filename: "#0",
            box: $box,
            config: ["elements" => ["5#" => "#6", "11#" => "#12"]],
            ids: ["#1"],
            file: $file,
            dir: $dir
        );

        $view->cache();
    }

    public function testVariable(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);
        $template = $this->createMock(Template::class);
        $filter = $this->createMock(Filter::class);

        $file->fake("exists")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true)
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3")
            ->fake("put")
            ->expect(file: "$this->cache/#0.php",
                content: "<?= #7 ?><?= #223 ?><?= #111 ?>")
            ->return(1);

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template)
            ->expect(class: "#6")
            ->return($filter)
            ->expect(class: "#12")
            ->expect(class: "#6")
            ->repeat(1);

        $template->fake("getTokens")
            ->return([]) // jump over tokenize
            ->return([[
                "element" => "$5#",
                "arguments" => "#5 raw" // custom built-in
            ],[
                "element" => "$11#",
                "arguments" => "#11 escape"// custom built-in
            ],[
                "element" => "$11#",
                "arguments" => ""
            ]]);

        $dir->fake("is")
            ->expect(dir: $this->cache)
            ->return(true);

        $filter->fake("wrap")
            ->expect(variable: "$5#", filter: "#5")
            ->return("#7")
            ->expect(variable: "$11#", filter: "#11")
            ->return("#22")
            ->expect(variable: "#22", filter: "escape") // explicit filter override
            ->return("#223")
            ->expect(variable: "$11#", filter: "escape") // global config fallback
            ->return("#111");

        $view = new View(
            filename: "#0",
            box: $box,
            config: ["filters" => ["#5" => "#6", "#11" => "#12", "escape" => "#6"],
                "views" => ["escape" => true]],
            ids: ["#1"],
            file: $file,
            dir: $dir
        );

        $view->cache();
    }

    public function testChanges(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createStub(Dir::class);
        $template = $this->createMock(Template::class);

        // take first match DESC order
        $file->fake("exists")
            ->expect(file: "#2/#0.mosaic.php")
            ->return(false) // upper package has nothing
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true) // take sub package
            ->expect(file: "#2/#4.mosaic.php")
            ->expect(file: "#2/#5.mosaic.php")
            ->expect(file: "#2/#6.mosaic.php") // tokenize done
            ->expect(file: "#2/#0.mosaic.php")
            ->return(false)
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true)
            ->expect(file: "#2/#4.mosaic.php")
            ->expect(file: "#2/#5.mosaic.php")
            ->expect(file: "#2/#6.mosaic.php")
            ->fake("filemtime")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(100)
            ->expect(file: "#2/#4.mosaic.php")
            ->expect(file: "#2/#5.mosaic.php")
            ->expect(file: "#2/#6.mosaic.php")
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3")
            ->expect(file: "#2/#4.mosaic.php")
            ->return("#7")
            ->expect(file: "#2/#5.mosaic.php")
            ->return("#8")
            ->expect(file: "#2/#6.mosaic.php")
            ->return("#9");

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template)
            ->expect(class: Template::class,
                arguments: ["file" => "#2/#4.mosaic.php", "content" => "#7"])
            ->expect(class: Template::class,
                arguments: ["file" => "#2/#5.mosaic.php", "content" => "#8"])
            ->expect(class: Template::class,
                arguments: ["file" => "#2/#6.mosaic.php", "content" => "#9"]);

        $template->fake("getTokens")
            ->return([[
                "element" => "extends",
                "arguments" => "#4"
            ],[
                "element" => "extends",
                "arguments" => "#5"
            ],[
                "element" => "include",
                "arguments" => "#6"
            ]])
            ->return([])
            ->repeat(2);

        $view = new View(
            filename: "#0",
            box: $box,
            config: [""],
            ids: ["#2", "#1"], // reversed DESC order
            file: $file,
            dir: $dir
        );

        $this->validate($view->hasChanges(200))
            ->as(false);
    }

    public function testChangesModified(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createStub(Dir::class);
        $template = $this->createMock(Template::class);

        $file->fake("exists")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true) // tokenize done
            ->repeat(1)
            ->fake("filemtime")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(201)
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3");

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template);

        $template->fake("getTokens")
            ->return([]);

        $view = new View(
            filename: "#0",
            box: $box,
            config: [""],
            ids: ["#1"],
            file: $file,
            dir: $dir
        );

        $this->validate($view->hasChanges(200))
            ->as(true);
    }

    public function testRelation(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);
        $template = $this->createMock(Template::class);

        $file->fake("exists")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true)
            ->expect(file: "#1/#4.mosaic.php")
            ->expect(file: "#1/#5.mosaic.php")
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3")
            ->expect(file: "#1/#4.mosaic.php")
            ->return("#6")
            ->expect(file: "#1/#5.mosaic.php")
            ->return("#7")
            ->fake("put")
            ->expect(file: "$this->cache/#0.php",

                // cache only root content
                content: "#9")
            ->return(1);

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template)
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#4.mosaic.php", "content" => "#6"])
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#5.mosaic.php", "content" => "#7"]);

        $template->fake("getTokens")
            ->return([[
                "element" => "extends",
                "arguments" => "#4"
            ],[
                "element" => "include",
                "arguments" => "#5"
            ]])
            ->return([]) // tokenize done same loop for render
            ->return([[
                "element" => "extends", // render ignores
                "arguments" => "#4"
            ],[
                "element" => "include",
                "arguments" => "#5"
            ],[
                // ignore plain since has extends
                // only by reference
                "element" => null,
                "arguments" => "#8"
            ]])
            ->return([[
                "element" => null, // root has just plain
                "arguments" => "#9"
            ]]);

        $dir->fake("is")
            ->expect(dir: $this->cache)
            ->return(true);

        $view = new View(
            filename: "#0",
            box: $box,
            config: [""],
            ids: ["#1"],
            file: $file,
            dir: $dir
        );

        $view->cache();
    }

    public function testTemplateOverlay(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);
        $template = $this->createMock(Template::class);

        // take first match DESC order
        $file->fake("exists")
            ->expect(file: "#2/#0.mosaic.php")
            ->return(false) // upper package has nothing
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true) // take sub package
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3")
            ->fake("put")
            ->expect(file: "$this->cache/#0.php", content: "#4")
            ->return(1);

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template);

        $template->fake("getTokens")
            ->return([[
                "element" => null,
                "arguments" => "#4"
            ]])
            ->repeat(1);

        $dir->fake("is")
            ->expect(dir: $this->cache)
            ->return(false)
            ->fake("create")
            ->expect(dir: $this->cache)
            ->return(true);

        $view = new View(
            filename: "#0",
            box: $box,
            config: [""],
            ids: ["#2", "#1"], // reversed DESC order
            file: $file,
            dir: $dir
        );

        $view->cache();
    }

    public function testExtendsDirTraversal(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createStub(Dir::class);
        $template = $this->createMock(Template::class);

        $file->fake("exists")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true)
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3");

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template);

        $template->fake("getTokens")
            ->return([[
                "element" => "extends",
                "arguments" => "/../whatever"
            ]]);

        $this->expectException(Exception::class);

        new View(
            filename: "#0",
            box: $box,
            config: [""],
            ids: ["#1"],
            file: $file,
            dir: $dir
        );
    }

    public function testIncludeDirTraversal(): void
    {
        $box = $this->createMock(Box::class);
        $file = $this->createMock(File::class);
        $dir = $this->createStub(Dir::class);
        $template = $this->createMock(Template::class);

        $file->fake("exists")
            ->expect(file: "#1/#0.mosaic.php")
            ->return(true)
            ->fake("get")
            ->expect(file: "#1/#0.mosaic.php")
            ->return("#3");

        $box->fake("get")
            ->expect(class: Template::class,
                arguments: ["file" => "#1/#0.mosaic.php", "content" => "#3"])
            ->return($template);

        $template->fake("getTokens")
            ->return([[
                "element" => "include",
                "arguments" => "/../whatever"
            ]]);

        $this->expectException(Exception::class);

        new View(
            filename: "#0",
            box: $box,
            config: [""],
            ids: ["#1"],
            file: $file,
            dir: $dir
        );
    }
}