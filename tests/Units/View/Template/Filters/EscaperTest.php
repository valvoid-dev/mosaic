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

namespace Valvoid\Mosaic\Tests\Units\View\Template\Filters;

use Exception;
use Valvoid\Mosaic\View\Template\Filters\Escaper;
use Valvoid\Reflex\Test\Wrapper;

class EscaperTest extends Wrapper
{
    public function testWrap(): void
    {
        $filter = new Escaper;

        $this->validate($filter->wrap('$test', "escape", null))
            ->as("htmlspecialchars(\$test, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')");
    }

    public function testUnknownFilterException(): void
    {
        $filter = new Escaper;

        $this->expectException(Exception::class);
        $filter->wrap('$test', "###", null);
    }

    public function testArgumentsException(): void
    {
        $filter = new Escaper;

        $this->expectException(Exception::class);
        $filter->wrap('$test', "escape", "###");
    }
}