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

namespace Valvoid\Mosaic\Tests\Units\View\Template\Elements;

use Valvoid\Mosaic\View\Template\Elements\IfStatement;
use Valvoid\Reflex\Test\Wrapper;

class IfStatementTest extends Wrapper
{
    public function testMatch(): void
    {
        $if = new IfStatement;

        $this->validate($if->getContent("if", "#1 #2"))
            ->as("if (#1 #2) {");

        $this->validate($if->getContent("elseif", "#1 #2"))
            ->as("} elseif (#1 #2) {");

        $this->validate($if->getContent("else", null))
            ->as("} else {");

        $this->validate($if->getContent("/if", null))
            ->as("}");
    }

    public function testBypass(): void
    {
        $if = new IfStatement;

        $this->validate($if->getContent("whatever", null))
            ->asNull();
    }
}