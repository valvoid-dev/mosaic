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

use Exception;
use Valvoid\Mosaic\View\Template\Elements\Code;
use Valvoid\Reflex\Test\Wrapper;

class CodeTest extends Wrapper
{
    public function testCode(): void
    {
        $code = new Code;

        $this->validate($code->getContent("php", "#1 #2"))
            ->as("#1 #2");
    }

    public function testBypass(): void
    {
        $code = new Code;

        $this->validate($code->getContent("whatever", null))
            ->asNull();
    }

    public function testMissingArguments(): void
    {
        $code = new Code;

        $this->expectException(Exception::class);
        $code->getContent("php", null);
    }
}