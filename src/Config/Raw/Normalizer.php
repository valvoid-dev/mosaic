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

namespace Valvoid\Mosaic\Config\Raw;

/**
 * Extension normalizer to merge config extensions into
 * a common data set.
 */
class Normalizer
{
    /** @var array Normalized data. */
    private array $data = [];

    /**
     * Adds extension layer.
     *
     * @param array $extension Individual file content.
     */
    public function add(array $extension): void
    {
        // override default parameters
        if (isset($extension["elements"]))
            foreach ($extension["elements"] as $key => $value)
                $this->data["elements"][$key] = $value;

        // override default parameters
        if (isset($extension["filters"]))
            foreach ($extension["filters"] as $key => $value)
                $this->data["filters"][$key] = $value;

        // override default parameters
        if (isset($extension["views"]))
            foreach ($extension["views"] as $key => $value)
                $this->data["views"][$key] = $value;
    }

    /**
     * Normalizes extension.
     */
    public function reset(): void
    {
        if (isset($this->data["elements"]))
            foreach ($this->data["elements"] as $key => $value)
                if ($value === null)
                    unset($this->data["elements"][$key]);

        if (isset($this->data["filters"]))
            foreach ($this->data["filters"] as $key => $value)
                if ($value === null)
                    unset($this->data["filters"][$key]);

        if (isset($this->data["views"]))
            foreach ($this->data["views"] as $key => $value)
                if ($value === null)
                    unset($this->data["views"][$key]);
    }

    /**
     * Returns normalized extension.
     *
     * @return array Extension.
     */
    public function getData(): array
    {
        return $this->data;
    }
}