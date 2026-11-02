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

namespace Valvoid\Mosaic\Tests\Units\Config\Raw;

use Valvoid\Mosaic\Config\Raw\Normalizer;
use Valvoid\Mosaic\Config\Raw\Raw;
use Valvoid\Mosaic\Wrappers\Dir;
use Valvoid\Mosaic\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;

class RawTest extends Wrapper
{
    public function testConfig(): void
    {
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);
        $normalizer = $this->createMock(Normalizer::class);

        $file->fake("require")
            ->expect(file: dirname(__DIR__, 4) .
                "/src/Config/Raw/../../../configs/mosaic.php")
            ->return(["#2"])
            ->expect(file: "#0/#00/#000")
            ->return(["#000"])
            ->expect(file: "#0/#01")
            ->return(["#01"])
            ->expect(file: "#1")
            ->return(["#1"]);

        $normalizer->fake("add")
            ->expect(extension: ["#2"])
            ->expect(extension: ["#000"])
            ->expect(extension: ["#01"])
            ->expect(extension: ["#1"])
            ->fake("reset")
            ->return(null)
            ->fake("getData")
            ->return(["###"]);

        $dir->fake("is")
            ->expect(dir: "#0")
            ->return(true)
            ->expect(dir: "#0/#00")
            ->expect(dir: "#0/#00/#000")
            ->return(false)
            ->expect(dir: "#0/#01")
            ->expect(dir: "#1")
            ->fake("getFilenames")
            ->expect(dir: "#0")
            ->return(["#00", "#01"])
            ->expect(dir: "#0/#00")
            ->return(["#000"]);

        $raw = new Raw(
            dir: $dir,
            file: $file,
            ids: ["#0", "#1"], // asc order for overlay
            normalizer: $normalizer
        );

        $this->validate($raw->getData())
            ->as(["###"]);
    }
}