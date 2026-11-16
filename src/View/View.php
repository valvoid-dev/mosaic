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

namespace Valvoid\Mosaic\View;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Mosaic\View\Template\Elements\Element;
use Valvoid\Mosaic\View\Template\Filters\Filter;
use Valvoid\Mosaic\View\Template\Template;
use Valvoid\Mosaic\Wrappers\Dir;
use Valvoid\Mosaic\Wrappers\File;

/**
 * Template group to render and cache views.
 */
class View
{
    /** @var array<string, Template> Tokenized template files. */
    private array $templates = [];

    /** @var string[] Topmost template names. */
    private array $roots = [];

    /** @var array Instantiated config elements. */
    private array $elements = [];

    /** @var string Rendered output. */
    private string $content;

    /**
     * Constructs the template group.
     *
     * @param string $filename Initial template name
     * @param Box $box
     * @param array $config
     * @param array $ids // reverse asc order to desc to match first
     * @param File $file Wrapper
     * @param Dir $dir
     * @throws Exception
     */
    public function __construct(
        readonly private string $filename,
        readonly private Box $box,
        readonly private array $config,
        readonly private array $ids,
        readonly private File $file,
        readonly private Dir $dir)
    {
        // tokenize to plain content and
        // syntax elements
        $this->tokenize($filename, false);
    }

    /**
     * Tokenizes all templates by syntax.
     *
     * @param string $filename relative template name.
     * @param bool $nested Indicator for nested template.
     * @throws Exception
     */
    private function tokenize(string $filename, bool $nested): void
    {
        // already done
        // support cycle reference
        if (isset($this->templates[$filename]))
            return;

        $template = $this->getTemplate($filename);
        $this->templates[$filename] = $template;
        $root = true;

        // walk through inheritance
        // extends parent wrapper template or
        // include nested sub template
        foreach ($template->getTokens() as $token)
            if ($token["element"] === "include") {
                $this->validateTemplateName($token["arguments"]);
                $this->tokenize($token["arguments"], true);

            } elseif ($token["element"] === "extends") {
                $root = false;

                $this->validateTemplateName($token["arguments"]);
                $this->tokenize($token["arguments"],

                    // propagate direction
                    // includes may have nested extends
                    $nested);
            }

        // renderable root template
        if (!$nested && $root)
            $this->roots[] = $filename;
    }

    /**
     * Validates template name.
     *
     * @param string $name
     * @throws Exception
     */
    private function validateTemplateName(string $name): void
    {
        // prevent dir traversal
        if (str_contains($name, "../"))
            throw new Exception(
                "Template name '$name' contains directory traversal."
            );
    }

    /**
     * Returns wrapper with template tokens.
     *
     * @param string $filename Relative template file.
     * @return Template Template wrapper.
     * @throws Exception
     */
    private function getTemplate(string $filename): Template
    {
        // desc order
        foreach ($this->ids as $extension) {
            $file = "$extension/$filename.mosaic.php";

            // first match
            if ($this->file->exists($file)) {
                $content = $this->file->get($file);

                if ($content === false)
                    throw new Exception(
                        "Cant read template '$file'"
                    );

                return $this->box->get(Template::class,

                    // drop debuggable errors
                    file: $file,
                    content: $content);
            }
        }

        throw new Exception(
            "Template '$filename' not found."
        );
    }

    /**
     * Returns indicator for changes to template files
     * since last compilation.
     *
     * @param int $timestamp
     * @return bool True if changes exist, otherwise false.
     * @throws Exception
     */
    public function hasChanges(int $timestamp): bool
    {
        foreach (array_keys($this->templates) as $filename)
            foreach ($this->ids as $extension) {
                $file = "$extension/$filename.mosaic.php";

                // first match
                if ($this->file->exists($file)) {
                    $mtime = $this->file->filemtime($file);

                    if ($mtime === false)
                        throw new Exception(
                            "Cant read modification time '$file'"
                        );

                    // at least one timestamp is newer
                    // need to recompile
                    if ($timestamp < $mtime)
                        return true;

                    break;
                }
            }

        // all timestamps are older
        // no need to recompile
        return false;
    }

    /**
     * Caches the compiled view.
     *
     * @throws Exception
     */
    public function cache(): void
    {
        if (!isset($this->content)) {
            $this->content = "";

            foreach ($this->roots as $filename)
                $this->content .= $this->getTemplateContent($filename);
        }

        $view = __DIR__ . "/../../cache/views/$this->filename.php";
        $dir = dirname($view);

        if (!$this->dir->is($dir))
            $this->dir->create($dir);

        $this->file->put($view, $this->content);
    }

    /**
     * Returns rendered tokens content.
     *
     * @param array $tokens Tokens to render.
     * @return string Rendered content.
     * @throws Exception
     */
    private function getTokensContent(array $tokens): string
    {
        $count = count($tokens);
        $content = "";

        for ($i = 0; $i < $count; ++$i) {
            $token = $tokens[$i];
            $element = $token["element"];

            try {

                // plain content
                if ($element === null)
                    $content .= $token["arguments"];

                // fragment reference indicator
                elseif ($element[0] === "#")
                    $content .= $this->getFragmentContent($element,

                        // render optional default content or
                        // override (skip) it on reference match
                        $tokens, $count, $i
                    );

                // variable indicator
                elseif ($element[0] === "$")
                    $content .= $this->getVariableContent($element,

                        // apply optional filters
                        $token["arguments"]);

                // nested template injection
                elseif ($element === "include")
                    $content .= $this->getTemplateContent(

                        // template names
                        $token["arguments"]);

                // ignore tokenizer function relation
                elseif ($element === "extends")
                    continue;

                // do not render referencable content
                elseif ($element === "fragment")
                    $this->skipFragmentContent($tokens, $count, $i);

                else {
                    $output = $this->getElementContent(

                        // config element
                        $element,

                        // optional content/param it can handle
                        $token["arguments"]);

                    if ($output !== "")
                        $content .= "<?php $output ?>";
                }

            } catch (Exception $exception) {
                throw new Exception(
                    "Invalid element '$element' in file '" .
                    $token["file"] . "' line '" . $token["line"] . "'. " .
                    $exception->getMessage(),
                    0,
                    $exception
                );
            }
        }

        return $content;
    }

    /**
     * Returns rendered template content.
     *
     * @param string $filename template name.
     * @return string Rendered content.
     * @throws Exception
     */
    private function getTemplateContent(string $filename): string
    {
        return $this->getTokensContent($this->templates[$filename]
            ->getTokens());
    }

    /**
     * Returns rendered fragment content.
     *
     * @param string $id Reference.
     * @param array $tokens
     * @param int $count
     * @param int $i
     * @return string Rendered content.
     * @throws Exception
     */
    private function getFragmentContent(string $id, array $tokens, int $count, int &$i): string
    {
        $fragment = null;

        // reverse for first match
        foreach (array_reverse($this->templates) as $template) {
            $fragmentTokens = $template->getTokens($id);

            if ($fragmentTokens) {
                $fragment = $this->getTokensContent($fragmentTokens);

                break;
            }
        }

        // optional closing element
        $element = "/" . substr($id, 1);
        $defaultTokens = [];
        $o = $i;

        // reference with optional default content
        // increase index until closing element
        for (++$o; $o < $count; ++$o) {
            if ($tokens[$o]["element"] === $element) {
                $i = $o;

                break;
            }

            // collect default content
            $defaultTokens[] = $tokens[$o];
        }

        if ($fragment !== null)
            return $fragment;

        // no fragment match
        // render optional default content
        elseif ($o < $count)
            return $this->getTokensContent($defaultTokens);

        return "";
    }

    /**
     * Increases index to skip fragment tokens.
     *
     * @param array $tokens All tokens.
     * @param int $i Current index.
     */
    private function skipFragmentContent(array $tokens, int $count, int &$i): void
    {
        // ++ skip open element
        for (++$i; $i < $count; ++$i)
            if ($tokens[$i]["element"] === "/fragment")
                break;
    }

    /**
     * Returns element content.
     *
     * @param string $element
     * @param string|null $arguments
     * @return string
     * @throws Exception
     */
    private function getElementContent(string $element, ?string $arguments): string
    {
        // opening element
        if (isset($this->config["elements"][$element])) {
            $class = $this->config["elements"][$element];
            $object = $this->box->get($class);

            if ($object instanceof Element) {
                $content = $object->getContent($element, $arguments);

                // keep wrapper state until closing element
                $this->elements[] = $object;

            // unknown implementation
            } else throw new Exception(
                "Element '$element' with class '$class' must " .
                "implement '" . Element::class . "' interface."
            );

            // configured opening element must render self
            if ($content === null)
                throw new Exception(
                    "Unknown element '$element' in class '$class'. " .
                    "Configured opening element must render self."
                );

            return $content;
        }

        // closing element
        if ($element[0] === "/") {
            do {
                $object = array_pop($this->elements);

                if (!($object instanceof Element))
                    throw new Exception(
                        "Unexpected closing element '$element' " .
                        "has nothing to close."
                    );

                $content = $object->getContent($element, $arguments);

            } while ($content === null);

            return $content;
        }

        // elements can be nested
        // let innermost open element handle the token first
        foreach (array_reverse($this->elements) as $class) {
            $content = $class->getContent($element, $arguments);

            if ($content !== null)
                return $content;
        }

        throw new Exception(
            "Unknown element '$element'."
        );
    }

    /**
     * Returns content with PHP variable.
     *
     * @param string $name Variable.
     * @param string|null $arguments Optional filters.
     * @return string Variable as content.
     * @throws Exception
     */
    private function getVariableContent(string $name, ?string $arguments): string
    {
        $escape = $this->config["views"]["escape"];
        $content = $name;

        if ($arguments !== null) {
            $arguments = trim($arguments);

            if ($arguments !== "") {
                $filters = preg_split(

                    // split filters by whitespace outside parentheses
                    '/\s+(?![^()]*\))/', $arguments);

                foreach ($filters as $filter) {
                    if ($filter === "")
                        continue;

                    $parts = preg_split('/\(/', trim($filter), 2);
                    $name = $parts[0];

                    // explicit overrides global
                    if ($name === "escape")
                        $escape = false;

                    // flag filter without own logic
                    elseif ($name === "raw") {
                        $escape = false;

                        continue;
                    }

                    if (isset($this->config["filters"][$name])) {
                        $class = $this->config["filters"][$name];
                        $object = $this->box->get($class);

                        if ($object instanceof Filter) {

                            // optional arguments
                            // remove closing parentheses
                            $args = isset($parts[1]) ?
                                rtrim($parts[1], ')') :
                                null;

                            $content = $object->wrap($content, $name, $args);

                        // unknown implementation
                        } else throw new Exception(
                            "Filter '$name' with class '$class' must " .
                            "implement '" . Filter::class . "' interface."
                        );

                    } else throw new Exception(
                        "Unknown filter '$name'. Add it to config."
                    );
                }
            }
        }

        // no explicit escape or raw filter applied
        // use global config escape
        if ($escape) {
            $class = $this->config["filters"]["escape"];
            $object = $this->box->get($class);

            if ($object instanceof Filter)
                $content = $object->wrap($content, "escape", null);

            else throw new Exception(
                "Filter 'escape' with class '$class' must " .
                "implement '" . Filter::class . "' interface."
            );
        }

        return "<?= $content ?>";
    }
}