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

use Valvoid\Mosaic\View\Template\Elements\SwitchStatement;
use Valvoid\Reflex\Test\Wrapper;

class SwitchStatementTest extends Wrapper
{
    public function testMatch(): void
    {
        $switch = new SwitchStatement;

        $this->validate($switch->getContent("switch", "#1"))
            ->as(""); // cached

        $this->validate($switch->getContent("case", "#1"))
            ->as("switch (#1) { case #1:"); // + cached

        $this->validate($switch->getContent("default", null))
            ->as(" default:");

        $this->validate($switch->getContent("break", "#0"))
            ->as("break #0;");

        $this->validate($switch->getContent("/switch", null))
            ->as("}");
    }

    public function testBypass(): void
    {
        $switch = new SwitchStatement;

        $this->validate($switch->getContent("whatever", null))
            ->asNull();
    }
}