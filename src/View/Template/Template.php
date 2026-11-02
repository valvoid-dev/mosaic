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

namespace Valvoid\Mosaic\View\Template;

use Exception;

/**
 * Template file wrapper.
 */
class Template
{
    /** @var array Typed content exploded by syntax. */
    private array $tokens = [];

    /**
     * Constructs the template file wrapper.
     *
     * @param string $file Absolute file.
     * @param string $content Content.
     * @throws Exception
     */
    public function __construct(
        private readonly string $file,
        string $content)
    {
        $position = 0;
        $line = 1;

        // tokenize content by syntax
        foreach ($this->getElements($content) as [$value, $offset]) {

            // prepend non-element chunk
            if ($offset > $position) {
                $arguments = substr(
                    $content,
                    $position,
                    $offset - $position
                );

                $this->tokens[] = [
                    "element" => null,
                    "id" => null,
                    "arguments" => $arguments,
                    "file" => $file,
                    "line" => $line
                ];

                $line += substr_count($arguments, "\n");
            }

            $length = strlen($value);

            // manual non-element exception
            if (str_starts_with($value, "{raw}")) {
                $this->tokens[] = [
                    "element" => null,
                    "id" => null,
                    "arguments" => substr($value, 5, -6),
                    "file" => $file,
                    "line" => $line
                ];

                $line += substr_count($value, "\n");

            // mosaic element
            } else {
                $i = 1; // 0 is opening brace

                $this->tokens[] = [
                    "element" => $this->getName($value, $length, $i),
                    "id" => $this->getId($value, $length, $i),
                    "arguments" => $this->getArguments($value, $length, $i),
                    "file" => $file,
                    "line" => $line
                ];
            }

            $position = $offset + $length;
        }

        // append leftover non-element chunk
        if ($position < strlen($content))
            $this->tokens[] = [
                "element" => null,
                "id" => null,
                "arguments" => substr($content, $position),
                "file" => $file,
                "line" => $line
            ];
    }

    /**
     * Returns extracted elements.
     *
     * @param string $content
     * @return array
     * @throws Exception
     */
    private function getElements(string $content): array
    {
        // jump over comment, php and raw exclusion and
        // extract mosaic elements
        // {a}, {a #a}, {a #a a}, {a a}, {#a}, {$a},
        // {/a} {#a a}, {$a a}, {/a a}
        if (false === preg_match_all(
                '~(?:' .

                    // ignore php code and
                    // html comments
                    '<\?(?:php|=).*?\?>|' .
                    '<!--.*?-->' .
                ')(*SKIP)(*F)|' .
                '\{raw}.*?\{/raw}|' .
                '\{(?:' .

                    // normal opening or nested element
                    '[a-z][a-z0-9_-]*' .
                    '(?:\s+#[a-z][a-z0-9_-]*)?' .
                    '(?:\s+(?!:)[^}]*)?|' .

                    // closing element
                    '/[a-z][a-z0-9_-]*' .
                    '(?:\s+[^}]*)?|' .

                    // reference
                    '#[a-z][a-z0-9_-]*' .
                    '(?:\s+[^}]*)?|' .

                    // PHP $variable or $variable->a
                    '\$[^}]+' .
                ')}~is',
                $content,
                $matches,
                PREG_OFFSET_CAPTURE

            )) throw new Exception(
            "Cant extract elements in template '$this->file'."
        );

        return $matches[0];
    }

    /**
     * Returns element name {<name>}.
     *
     * @param string $content
     * @param int $length
     * @param int $i
     * @return string Element name.
     */
    private function getName(string $content, int $length, int &$i): string
    {
        $element = "";

        for (; $i < $length; ++$i) {
            if ($content[$i] === " " || $content[$i] === "}")
                break;

            $element .= $content[$i];
        }

        return $element;
    }

    /**
     * Returns optional element ID {<name> <ID>}.
     *
     * @param string $content
     * @param int $length
     * @param int $i
     * @return string|null Optional element ID.
     */
    private function getId(string $content, int $length, int &$i): ?string
    {
        while ($i < $length && $content[$i] === " ")
            ++$i;

        if ($i >= $length || $content[$i] !== "#")
            return null;

        $id = "";

        for (; $i < $length; ++$i) {
            if ($content[$i] === " " || $content[$i] === "}")
                break;

            $id .= $content[$i];
        }

        return $id;
    }

    /**
     * Returns optional element arguments {<name> ...<arguments>}.
     *
     * @param string $content
     * @param int $length
     * @param int $i
     * @return string|null Optional element arguments.
     */
    private function getArguments(string $content, int $length, int &$i): ?string
    {
        while ($i < $length && $content[$i] === " ")
            ++$i;

        if ($i >= $length || $content[$i] === "}")
            return null;

        $arguments = "";

        for (; $i < $length && $content[$i] !== "}"; ++$i)
            $arguments .= $content[$i];

        return $arguments;
    }

    /**
     * Returns tokens.
     *
     * @param string|null $id
     * @return array
     */
    public function getTokens(?string $id = null): array
    {
        if ($id === null)
            return $this->tokens;

        $tokens = [];
        $found = false;

        foreach ($this->tokens as $token) {
            if (!$found) {
                if ($token["element"] !== "fragment" ||
                    $token["id"] !== $id)
                    continue;

                $found = true;
                continue;
            }

            if ($token["element"] === "/fragment")
                break;

            $tokens[] = $token;
        }

        return $tokens;
    }
}