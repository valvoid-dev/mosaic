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

namespace Valvoid\Mosaic\Tests\Units\View\Template;

use Valvoid\Mosaic\View\Template\Template;
use Valvoid\Reflex\Test\Wrapper;

class TemplateTest extends Wrapper
{
    public function testPHPCodeException(): void
    {
        $template = new Template(
            file: "#1",
            content: '#0<?php echo "bla"; ?>#1<?= $bla ?>');

        $this->validate($template->getTokens())
            ->as([[
                "element" => null,
                "id" => null,
                "arguments" => '#0<?php echo "bla"; ?>#1<?= $bla ?>',
                "file" => "#1",
                "line" => 1
            ]]);
    }

    public function testCommentException(): void
    {
        $template = new Template(
            file: "#1",
            content: '#0<!-- {syntax bla} -->');

        $this->validate($template->getTokens())
            ->as([[
                "element" => null,
                "id" => null,
                "arguments" => '#0<!-- {syntax bla} -->',
                "file" => "#1",
                "line" => 1
            ]]);
    }

    public function testRawException(): void
    {
        $template = new Template(
            file: "#1",
            content: '{raw}<div data-config="{&quot;user&quot;:{&quot;id&quot;:1}}">{/raw}');

        $this->validate($template->getTokens())
            ->as([[
                "element" => null,
                "id" => null,
                "arguments" => '<div data-config="{&quot;user&quot;:{&quot;id&quot;:1}}">',
                "file" => "#1",
                "line" => 1
            ]]);
    }

    public function testFragmentSyntax(): void
    {
        $template = new Template(
            file: "#1",
            content: 'plain{fragment #2}#3{$#4 filter filter}{#5}{/fragment}plain');

        $this->validate($template->getTokens())
            ->as([[
                "element" => null,
                "id" => null,
                "arguments" => "plain",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => "fragment",
                "id" => "#2",
                "arguments" => null,
                "file" => "#1",
                "line" => 1
            ],[
                "element" => null,
                "id" => null,
                "arguments" => "#3",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => "$#4",
                "id" => null,
                "arguments" => "filter filter",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => null,
                "id" => null,
                "arguments" => "{#5}",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => "/fragment",
                "id" => null,
                "arguments" => null,
                "file" => "#1",
                "line" => 1
            ],[
            "element" => null,
                "id" => null,
                "arguments" => "plain",
                "file" => "#1",
                "line" => 1
            ]]);


        // lookup
        $this->validate($template->getTokens("#2"))
            ->as([[
                "element" => null,
                "id" => null,
                "arguments" => "#3",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => "$#4",
                "id" => null,
                "arguments" => "filter filter",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => null,
                "id" => null,
                "arguments" => "{#5}",
                "file" => "#1",
                "line" => 1
            ]]);

        // lookup without match
        $this->validate($template->getTokens("#miss"))
            ->as([]);
    }

    public function testConfigInlineElementSyntax(): void
    {
        $template = new Template(
            file: "#1",
            content: '{whatever 2#}#3');

        $this->validate($template->getTokens())
            ->as([[
                "element" => "whatever",
                "id" => null,
                "arguments" => "2#",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => null,
                "id" => null,
                "arguments" => "#3",
                "file" => "#1",
                "line" => 1
            ]]);
    }

    public function testConfigWrapperElementSyntax(): void
    {
        $template = new Template(
            file: "#1",
            content: '{whatever 2#}#3{/whatever}');

        $this->validate($template->getTokens())
            ->as([[
                "element" => "whatever",
                "id" => null,
                "arguments" => "2#",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => null,
                "id" => null,
                "arguments" => "#3",
                "file" => "#1",
                "line" => 1
            ],[
                "element" => "/whatever",
                "id" => null,
                "arguments" => null,
                "file" => "#1",
                "line" => 1
            ]]);
    }
}