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

namespace Valvoid\Mosaic\View\Template\Elements;

use Exception;

/**
 * Inline code element.
 */
class Code implements Element
{
    /**
     * Returns the translated element content.
     *
     * @param string $name Element name.
     * @param string|null $arguments Optional element arguments.
     * @return string|null Translated content, or null if unhandled.
     * @throws Exception
     */
    public function getContent(string $name, ?string $arguments): ?string
    {
        // unknown name
        // try other element implementation
        if ($name != 'php')
            return null;

        if ($arguments === null)
            throw new Exception(
                "Missing arguments for element 'php'."
            );

        return $arguments;
    }
}