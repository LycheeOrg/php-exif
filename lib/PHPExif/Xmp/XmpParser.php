<?php

namespace PHPExif\Xmp;

use function Safe\preg_match;

/**
 * Parses an XMP packet (RDF/XML) into its properties.
 *
 * Properties are keyed by qualified name, `prefix:Name`, the prefix being
 * the one {@see Namespaces} lists for the namespace URI, so the prefixes the
 * writer picked do not matter. A value is:
 *
 *  - a string for a simple property, or the URI of an `rdf:resource`,
 *  - a list for an `rdf:Bag`, an `rdf:Seq` or an `rdf:Alt` without languages,
 *  - an array keyed by language (`x-default`, `fr-FR`…) for a language alternative,
 *  - an array keyed by qualified field name (`crs:Amount`) for a structure.
 *
 * Every form of RDF/XML that XMP allows is read: simple values as attributes
 * or elements, and structures as `rdf:parseType="Resource"`, as a nested
 * `rdf:Description` or as attributes of the property element.
 *
 * The packet is untrusted. A document type declaration is refused, so no
 * entity is ever expanded, and the SAX parser of `ext-xml` does not load
 * external resources. As the declaration is looked for in the bytes of the
 * packet, only UTF-8 is read: in the other encodings the parser knows (UTF-16,
 * UTF-32, UTF-7, EBCDIC…), it would not be found. XMP writers use UTF-8.
 *
 * @phpstan-type XmpValue string|array<array-key, mixed>
 */
final class XmpParser
{
    /**
     * Deepest nesting of arrays and structures that is read.
     */
    public const MAX_DEPTH = 64;

    private const SEPARATOR = XmpTreeBuilder::SEPARATOR;
    private const RDF = Namespaces::RDF . self::SEPARATOR;
    private const RDF_DESCRIPTION = self::RDF . 'Description';
    private const RDF_RESOURCE = self::RDF . 'resource';
    private const RDF_PARSE_TYPE = self::RDF . 'parseType';
    private const RDF_BAG = self::RDF . 'Bag';
    private const RDF_SEQ = self::RDF . 'Seq';
    private const RDF_ALT = self::RDF . 'Alt';
    private const RDF_LI = self::RDF . 'li';
    private const XML = Namespaces::XML . self::SEPARATOR;
    private const XML_LANG = self::XML . 'lang';

    /**
     * An ASCII "<" then a non-NUL byte, after an optional UTF-8 BOM and white
     * space: neither UTF-16 nor UTF-32, with or without a BOM, nor EBCDIC.
     */
    private const ASCII_START = '/\A(?:\xEF\xBB\xBF)?[ \t\r\n]*<[^\x00]/';

    /**
     * The encoding an XML declaration names, which the parser follows.
     */
    private const DECLARED_ENCODING = '/\A(?:\xEF\xBB\xBF)?[ \t\r\n]*<\?xml\s[^>]*?encoding\s*=\s*["\']([^"\']*)/';

    /**
     * @param array<string, string> $declared prefix the packet declared for each namespace URI
     */
    private function __construct(private readonly array $declared)
    {
    }

    /**
     * @param string $xml an XMP packet, with or without its `<?xpacket?>` wrapper
     * @return array<string, XmpValue> the properties; empty if the packet is not well-formed XMP
     */
    public static function parse(string $xml): array
    {
        if (!function_exists('xml_parser_create_ns') || self::isRefused($xml)) {
            return [];
        }

        $builder = new XmpTreeBuilder();
        $parser = xml_parser_create_ns('UTF-8', self::SEPARATOR);
        // Not Safe: it only wraps this function for PHP 8.4, and setting a valid option cannot fail.
        // @phpstan-ignore theCodingMachineSafe.function
        \xml_parser_set_option($parser, XML_OPTION_CASE_FOLDING, 0);
        xml_set_element_handler($parser, $builder->start(...), $builder->end(...));
        xml_set_character_data_handler($parser, $builder->text(...));
        xml_set_start_namespace_decl_handler($parser, $builder->declare(...));

        // A parse error after the end of rdf:RDF (padding, trailing NUL bytes…)
        // does not matter: only a complete rdf:RDF element is used.
        xml_parse($parser, $xml, true);

        $rdf = $builder->rdf();

        return $rdf === null ? [] : (new self($builder->prefixes()))->properties($rdf);
    }

    /**
     * Whether the packet is not UTF-8, or has a document type declaration.
     */
    private static function isRefused(string $xml): bool
    {
        if (preg_match(self::ASCII_START, $xml) !== 1) {
            return true;
        }
        if (preg_match(self::DECLARED_ENCODING, $xml, $matches) === 1 && strcasecmp($matches[1] ?? '', 'UTF-8') !== 0) {
            return true;
        }

        return stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false;
    }

    /**
     * Properties of every top-level `rdf:Description`; XMP forbids a
     * property to appear twice, so the first value is kept if it does.
     *
     * @return array<string, XmpValue>
     */
    private function properties(XmlElement $rdf): array
    {
        $properties = [];
        foreach ($rdf->children as $description) {
            if ($description->name === self::RDF_DESCRIPTION) {
                $properties += $this->resource($description, 0);
            }
        }

        return $properties;
    }

    /**
     * Fields of a resource: its attributes, then its child elements.
     *
     * @return array<string, XmpValue>
     */
    private function resource(XmlElement $element, int $depth): array
    {
        $fields = [];
        foreach ($element->attributes as $name => $value) {
            $qualified = self::isSyntax($name) ? null : $this->qualify($name);
            if ($qualified !== null) {
                $fields[$qualified] ??= $value;
            }
        }
        foreach ($element->children as $child) {
            // A property always has a namespace. rdf:value is kept: it holds the
            // value of a property written with qualifiers.
            $qualified = str_contains($child->name, self::SEPARATOR) ? $this->qualify($child->name) : null;
            if ($qualified !== null) {
                $fields[$qualified] ??= $this->value($child, $depth + 1);
            }
        }

        return $fields;
    }

    /**
     * Value of a property element or of an array item.
     *
     * @return XmpValue
     */
    private function value(XmlElement $property, int $depth): string|array
    {
        if ($depth > self::MAX_DEPTH) {
            return '';
        }

        $resource = $property->attributes[self::RDF_RESOURCE] ?? null;
        if ($resource !== null) {
            return $resource;
        }
        if (($property->attributes[self::RDF_PARSE_TYPE] ?? null) === 'Resource') {
            return $this->resource($property, $depth);
        }

        $node = $property->children[0] ?? null;
        if ($node === null) {
            return $this->hasFields($property) ? $this->resource($property, $depth) : $property->text;
        }

        return match ($node->name) {
            self::RDF_BAG, self::RDF_SEQ => $this->items($node, false, $depth),
            self::RDF_ALT => $this->items($node, true, $depth),
            self::RDF_DESCRIPTION => $this->resource($node, $depth),
            // Not valid RDF, but unambiguous: fields written straight inside the property.
            default => $this->resource($property, $depth),
        };
    }

    /**
     * Items of an `rdf:Bag`, `rdf:Seq` or `rdf:Alt`. Items of an `rdf:Alt`
     * that carry an `xml:lang` are keyed by it.
     *
     * @return array<array-key, XmpValue>
     */
    private function items(XmlElement $array, bool $isAlternative, int $depth): array
    {
        $items = [];
        foreach ($array->children as $item) {
            if ($item->name !== self::RDF_LI) {
                continue;
            }
            $value = $this->value($item, $depth + 1);
            $language = $isAlternative ? ($item->attributes[self::XML_LANG] ?? null) : null;
            if ($language !== null && is_string($value)) {
                $items[$language] ??= $value;
            } else {
                $items[] = $value;
            }
        }

        return $items;
    }

    /**
     * Whether a property element carries structure fields as attributes:
     * `<exif:Flash exif:Fired="False" exif:Mode="0"/>`.
     */
    private function hasFields(XmlElement $element): bool
    {
        foreach (array_keys($element->attributes) as $name) {
            if (!self::isSyntax($name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether an attribute belongs to the RDF/XML syntax rather than to the
     * data: `rdf:about`, `rdf:parseType`, `xml:lang`, unqualified names…
     */
    private static function isSyntax(string $name): bool
    {
        return !str_contains($name, self::SEPARATOR) ||
            str_starts_with($name, self::RDF) ||
            str_starts_with($name, self::XML);
    }

    /**
     * `<namespace URI>|<local name>` to `prefix:LocalName`.
     *
     * @return string|null null if the namespace cannot be told from a known one: see {@see Namespaces::prefix()}
     */
    private function qualify(string $name): ?string
    {
        $at = strrpos($name, self::SEPARATOR);
        if ($at === false) {
            return $name;
        }
        $prefix = Namespaces::prefix(substr($name, 0, $at), $this->declared);

        return $prefix === null ? null : $prefix . ':' . substr($name, $at + 1);
    }
}
