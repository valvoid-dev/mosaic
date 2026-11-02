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

use Valvoid\Mosaic\View\Template\Elements\Loop;
use Valvoid\Reflex\Test\Wrapper;

class LoopTest extends Wrapper
{
    public function testMatch(): void
    {
        $loop = new Loop;

        $this->validate($loop->getContent("for", "#1 #2"))
            ->as("for (#1 #2) {");

        $this->validate($loop->getContent("foreach", "#1 #2"))
            ->as("foreach (#1 #2) {");

        $this->validate($loop->getContent("while", "#1 #2"))
            ->as("while (#1 #2) {");

        $this->validate($loop->getContent("break", "#1 #2"))
            ->as("break #1 #2;");

        $this->validate($loop->getContent("continue", "#1 #2"))
            ->as("continue #1 #2;");

        $this->validate($loop->getContent("/for", null))
            ->as("}");

        $this->validate($loop->getContent("/foreach", null))
            ->as("}");

        $this->validate($loop->getContent("/while", null))
            ->as("}");
    }

    public function testBypass(): void
    {
        $loop = new Loop;

        $this->validate($loop->getContent("whatever", null))
            ->asNull();
    }
}