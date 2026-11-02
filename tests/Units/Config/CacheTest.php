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

namespace Valvoid\Mosaic\Tests\Units\Config;

use Valvoid\Mosaic\Config\Cache;
use Valvoid\Mosaic\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;

class CacheTest extends Wrapper
{
    public function testNoConfig(): void
    {
        $file = $this->createMock(File::class);

        $file->fake("exists")
            ->return(false);

        $cache = new Cache($file);

        $this->validate($cache->getData())
            ->asNull();
    }

    public function testCachedConfig(): void
    {
        $file = $this->createMock(File::class);

        $file->fake("exists")
            ->return(true)
            ->fake("require")
            ->return(["#0" => "#1"]);

        $cache = new Cache($file);

        $this->validate($cache->getData())
            ->as(["#0" => "#1"]);
    }
}