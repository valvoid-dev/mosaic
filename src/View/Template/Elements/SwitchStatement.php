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

/**
 * Switch statement element.
 */
class SwitchStatement implements Element
{
    private string $cache = "";

    /**
     * Returns the translated element content.
     *
     * @param string $name Element name.
     * @param string|null $arguments Optional element arguments.
     * @return string|null Translated content,
     *  an empty string if handled without content (cached for later),
     *  or null if unhandled.
     */
    public function getContent(string $name, ?string $arguments): ?string
    {
        if ($name === 'switch') {
            $this->cache = "$name ($arguments) {";

            // cached
            // do not render yet
            return "";
        }

        return match ($name) {
            'break' => "$name $arguments;",
            'case' => $this->getCaseContent("$name $arguments:"),
            'default' => $this->getCaseContent("$name:"),
            '/switch' => "}",

            // unknown name
            // try other element implementation
            default => null
        };
    }

    /**
     * @param string $content
     * @return string
     */
    private function getCaseContent(string $content): string
    {
        $content = $this->cache . " " . $content;
        $this->cache = "";

        return $content;
    }
}