<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use voku\helper\HtmlDomParser;
use voku\helper\SimpleHtmlDomInterface;

/**
 * Thin wrapper around voku/simple_html_dom.
 *
 * Provides CSS-selector queries and attribute access without implementing
 * a custom HTML parser.
 */
class HtmlParser
{
    private ?HtmlDomParser $dom = null;

    private string $originalHtml = '';

    private bool $modified = false;

    /**
     * Load HTML into the DOM. Returns false when input is empty or cannot be parsed.
     */
    public function load(string $html): bool
    {
        $this->originalHtml = $html;
        $this->dom = null;
        $this->modified = false;

        if (trim($html) === '') {
            return false;
        }

        $this->dom = HtmlDomParser::str_get_html($html);

        return $this->dom !== null;
    }

    /**
     * @return SimpleHtmlDomInterface[]
     */
    public function find(string $selector): array
    {
        if ($this->dom === null || trim($selector) === '') {
            return [];
        }

        $nodes = $this->dom->find($selector);
        $result = [];

        if (is_iterable($nodes)) {
            foreach ($nodes as $node) {
                if ($node instanceof SimpleHtmlDomInterface) {
                    $result[] = $node;
                }
            }
        } elseif ($nodes instanceof SimpleHtmlDomInterface) {
            $result[] = $nodes;
        }

        return $result;
    }

    public function findOne(string $selector): ?SimpleHtmlDomInterface
    {
        if ($this->dom === null || trim($selector) === '') {
            return null;
        }

        $node = $this->dom->findOneOrNull($selector);

        return $node instanceof SimpleHtmlDomInterface ? $node : null;
    }

    public function hasAttribute(SimpleHtmlDomInterface $node, string $name): bool
    {
        return $node->hasAttribute($name);
    }

    public function getAttribute(SimpleHtmlDomInterface $node, string $name): string
    {
        return $node->hasAttribute($name) ? (string)$node->getAttribute($name) : '';
    }

    public function setAttribute(SimpleHtmlDomInterface $node, string $name, string $value): void
    {
        if ($this->getAttribute($node, $name) === $value && $this->hasAttribute($node, $name)) {
            return;
        }
        $node->setAttribute($name, $value);
        $this->modified = true;
    }

    public function deleteAttribute(SimpleHtmlDomInterface $node, string $name): void
    {
        if (!$this->hasAttribute($node, $name)) {
            return;
        }
        $node->removeAttribute($name);
        $this->modified = true;
    }

    /**
     * Stable identity key for a node within its DOM document.
     *
     * PHP's DOM wrapper allocates a new object for each find() call, so
     * spl_object_id() is NOT stable across queries. getNodePath() is.
     */
    public function getNodeKey(SimpleHtmlDomInterface $node): string
    {
        return $node->getNode()->getNodePath();
    }

    /**
     * Serialize DOM back to HTML only if attributes were changed;
     * otherwise return the untouched original HTML.
     */
    public function save(): string
    {
        if ($this->dom === null || !$this->modified) {
            return $this->originalHtml;
        }

        $html = $this->dom->save();

        return is_string($html) ? $html : $this->originalHtml;
    }
}
