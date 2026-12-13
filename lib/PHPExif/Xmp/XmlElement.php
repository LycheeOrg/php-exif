<?php

namespace PHPExif\Xmp;

/**
 * An element of the XML tree built by {@see XmpTreeBuilder}.
 *
 * Names are `<namespace URI>|<local name>`, as the namespace-aware SAX
 * parser reports them.
 *
 * @internal
 */
final class XmlElement
{
    /**
     * @var list<XmlElement>
     */
    public array $children = [];

    public string $text = '';

    /**
     * @param array<string, string> $attributes
     */
    public function __construct(
        public readonly string $name,
        public readonly array $attributes,
    ) {
    }
}
