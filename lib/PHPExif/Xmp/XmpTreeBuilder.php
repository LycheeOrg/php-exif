<?php

namespace PHPExif\Xmp;

use PHPExif\Xmp\Container\BinaryFile;

/**
 * SAX callbacks behind {@see XmpParser}: builds the tree of the first
 * `rdf:RDF` element and records the prefix declared for each namespace.
 *
 * Only a complete `rdf:RDF` element is kept, so a packet that breaks off
 * inside it yields nothing, while junk after it (padding, a second packet)
 * is not even built.
 *
 * The tree takes about 300 bytes of memory per element, so a packet with more
 * than {@see MAX_NODES} elements and attributes, or more than {@see MAX_TEXT}
 * bytes of text, yields nothing rather than exhausting the memory of the
 * process, which no exception handler could recover from. Real packets are
 * far below: a Lightroom edit with masks has a few thousand nodes.
 *
 * @internal
 */
final class XmpTreeBuilder
{
    public const SEPARATOR = '|';

    /**
     * Most elements and attributes built: about 30 MB of memory.
     */
    public const MAX_NODES = 100000;

    /**
     * Most bytes of text kept: those of the largest packet read. Text could
     * only outgrow its packet through entities, which {@see XmpParser} refuses.
     */
    public const MAX_TEXT = BinaryFile::MAX_READ;

    private const RDF_RDF = Namespaces::RDF . self::SEPARATOR . 'RDF';

    /**
     * @var list<XmlElement> elements opened and not closed yet, innermost last
     */
    private array $open = [];

    private ?XmlElement $rdf = null;

    private int $nodes = 0;

    private int $textLength = 0;

    private bool $isTooLarge = false;

    /**
     * @var array<string, string> prefix by namespace URI, first declaration wins
     */
    private array $prefixes = [];

    /**
     * @param array<string, string> $attributes
     */
    public function start(\XMLParser $parser, string $name, array $attributes): void
    {
        if ($this->isDone()) {
            return;
        }
        $this->nodes += 1 + count($attributes);
        if ($this->nodes > self::MAX_NODES) {
            $this->giveUp();

            return;
        }

        $element = new XmlElement($name, $attributes);
        $parent = end($this->open);
        if ($parent !== false) {
            $parent->children[] = $element;
        }
        $this->open[] = $element;
    }

    public function text(\XMLParser $parser, string $data): void
    {
        $element = end($this->open);
        if ($this->isDone() || $element === false) {
            return;
        }
        $this->textLength += strlen($data);
        if ($this->textLength > self::MAX_TEXT) {
            $this->giveUp();

            return;
        }
        $element->text .= $data;
    }

    public function end(\XMLParser $parser, string $name): void
    {
        if ($this->isDone()) {
            return;
        }
        $element = array_pop($this->open);
        if ($element?->name === self::RDF_RDF) {
            $this->rdf = $element;
            $this->open = [];
        }
    }

    public function declare(\XMLParser $parser, string|false|null $prefix, string|false|null $uri): void
    {
        if (is_string($prefix) && $prefix !== '' && is_string($uri)) {
            $this->prefixes[$uri] ??= $prefix;
        }
    }

    /**
     * @return XmlElement|null the first complete rdf:RDF element; null if
     *                         there is none, or the packet is too large
     */
    public function rdf(): ?XmlElement
    {
        return $this->rdf;
    }

    /**
     * Drops the tree built so far, so its memory is freed at once, and builds no more.
     */
    private function giveUp(): void
    {
        $this->isTooLarge = true;
        $this->open = [];
    }

    /**
     * Whether nothing more is to be built: rdf:RDF is complete, or the packet is too large.
     */
    private function isDone(): bool
    {
        return $this->rdf !== null || $this->isTooLarge;
    }

    /**
     * @return array<string, string>
     */
    public function prefixes(): array
    {
        return $this->prefixes;
    }
}
