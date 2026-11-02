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

use Valvoid\Mosaic\View\Template\Elements\IfStatement;
use Valvoid\Mosaic\View\Template\Elements\Loop;
use Valvoid\Mosaic\View\Template\Elements\Code;
use Valvoid\Mosaic\View\Template\Elements\SwitchStatement;
use Valvoid\Mosaic\View\Template\Filters\Escaper;

return [
    "elements" => [
        "php" => Code::class,
        "if" => IfStatement::class,
        "switch" => SwitchStatement::class,
        "for" => Loop::class,
        "foreach" => Loop::class,
        "while" => Loop::class
    ],

    "filters" => [
        "escape" => Escaper::class
    ],

    "views" => [

        // skip change verification and
        // prefer cached views
        "verify" => false,

        // auto escape all syntax variables
        "escape" => true
    ]
];