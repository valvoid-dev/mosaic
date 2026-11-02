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
use Valvoid\Reflex\Test\Wrapper;

class NormalizerTest extends Wrapper
{
    public function testConfigNormalization(): void
    {
        $normalizer = new Normalizer;

        $normalizer->add([
            "elements" => [
                "#0" => "#1"
            ],
            "filters" => [
                "#2" => "#3",
                "#4" => "#5"
            ],
            "views" => [
                "verify" => false,
                "escape" => true
            ],
            "whatever" => [] // ignore
        ]);

        $normalizer->add([
            "elements" => [
                "#0" => "#1"
            ],
            "filters" => [
                "#2" => "#11", // override
                "#4" => null // drop
            ],
            "views" => [
                "verify" => false,
                "escape" => true
            ]
        ]);

        $normalizer->reset();

        $this->validate($normalizer->getData())
            ->as([
                "elements" => [
                    "#0" => "#1"
                ],
                "filters" => [
                    "#2" => "#11"
                ],
                "views" => [
                    "verify" => false,
                    "escape" => true
                ]
            ]);
    }
}