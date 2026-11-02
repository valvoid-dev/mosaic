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

namespace Valvoid\Mosaic\View\Template\Filters;

use Exception;

/**
 * Escapes variable output for HTML.
 */
class Escaper implements Filter
{
    /**
     * Wraps variable with logic for HTML escaping.
     *
     * @param string $variable Variable name.
     * @param string $filter Filter name.
     * @param string|null $arguments Optional filter arguments.
     * @return string Logic expression.
     * @throws Exception
     */
    public function wrap(string $variable, string $filter, ?string $arguments): string
    {
        if ($filter !== "escape")
            throw new Exception(
                "Unknown filter name '$filter' for variable '$variable'."
            );

        if ($arguments !== null)
            throw new Exception(
                "Unknown arguments. Filter '$filter' has no arguments '$arguments'."
            );

        return "htmlspecialchars($variable, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')";
    }
}