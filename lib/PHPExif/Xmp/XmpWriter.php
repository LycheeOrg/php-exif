<?php

namespace PHPExif\Xmp;

use function Safe\preg_replace;

/**
 * Serializes XMP properties, in the form {@see XmpParser} reads them, to an
 * XMP document laid out the way Adobe writes one: simple values as
 * attributes of the `rdf:Description`, arrays and structures as elements.
 *
 * Arrays are written as `rdf:Seq`, or `rdf:Alt` when keyed by language: the
 * parsed form does not tell an `rdf:Bag` from an `rdf:Seq`, and the
 * Camera Raw settings use `rdf:Seq` only. Properties without a prefix, or
 * of a namespace missing from {@see Namespaces::PREFIXES}, are left out, as
 * their URI is unknown.
 *
 * @phpstan-import-type XmpValue from XmpParser
 *
 * @internal
 */
final class XmpWriter
{
    /**
     * @param array<string, XmpValue> $properties keyed by qualified name ("crs:Exposure2012")
     * @param string                  $toolkit    written as `x:xmptk`
     */
    public static function write(array $properties, string $toolkit = 'php-exif'): string
    {
        $isQualified = static fn (string $name): bool => str_contains($name, ':');
        $properties = self::known(array_filter($properties, $isQualified, ARRAY_FILTER_USE_KEY));
        [$attributes, $elements] = self::fields($properties, 3);

        $declarations = '';
        foreach (self::namespaces($properties) as $prefix => $uri) {
            $declarations .= "\n    xmlns:" . $prefix . '="' . self::escape($uri) . '"';
        }

        return '<x:xmpmeta xmlns:x="' . Namespaces::X . '" x:xmptk="' . self::escape($toolkit) . "\">\n" .
            ' <rdf:RDF xmlns:rdf="' . Namespaces::RDF . "\">\n" .
            '  <rdf:Description rdf:about=""' . $declarations . $attributes . ">\n" .
            $elements .
            "  </rdf:Description>\n" .
            " </rdf:RDF>\n" .
            "</x:xmpmeta>\n";
    }

    /**
     * Attributes and child elements of a resource.
     *
     * @param array<array-key, mixed> $fields
     * @return array{string, string}
     */
    private static function fields(array $fields, int $depth): array
    {
        $attributes = '';
        $elements = '';
        $indent = str_repeat(' ', $depth);
        foreach ($fields as $name => $value) {
            $name = (string) $name;
            if (is_string($value) && !self::needsElement($value)) {
                $attributes .= "\n" . $indent . $name . '="' . self::escape($value) . '"';
            } elseif (is_string($value)) {
                $elements .= $indent . '<' . $name . '>' . self::escape($value) . '</' . $name . ">\n";
            } elseif (is_array($value)) {
                $elements .= $indent . '<' . $name . ">\n" .
                    self::node($value, $depth + 1) .
                    $indent . '</' . $name . ">\n";
            }
        }

        return [$attributes, $elements];
    }

    /**
     * An array value: a structure, a language alternative or an ordered array.
     *
     * @param array<array-key, mixed> $value
     */
    private static function node(array $value, int $depth): string
    {
        $indent = str_repeat(' ', $depth);
        if (self::isStructure($value)) {
            [$attributes, $elements] = self::fields($value, $depth + 1);

            return $elements === ''
                ? $indent . '<rdf:Description' . $attributes . "/>\n"
                : $indent . '<rdf:Description' . $attributes . ">\n" . $elements . $indent . "</rdf:Description>\n";
        }

        $type = array_is_list($value) ? 'rdf:Seq' : 'rdf:Alt';
        if ($value === []) {
            return $indent . '<' . $type . "/>\n";
        }

        $xml = $indent . '<' . $type . ">\n";
        foreach ($value as $key => $item) {
            $language = is_string($key) ? ' xml:lang="' . self::escape($key) . '"' : '';
            if (is_array($item)) {
                $xml .= $indent . ' <rdf:li' . $language . ">\n" .
                    self::node($item, $depth + 2) .
                    $indent . " </rdf:li>\n";
            } elseif (is_string($item)) {
                $xml .= $indent . ' <rdf:li' . $language . '>' . self::escape($item) . "</rdf:li>\n";
            }
        }

        return $xml . $indent . '</' . $type . ">\n";
    }

    /**
     * Fields of a structure are keyed by qualified name; languages and list
     * indexes never contain a colon.
     *
     * @param array<array-key, mixed> $value
     */
    private static function isStructure(array $value): bool
    {
        if ($value === []) {
            return false;
        }
        foreach (array_keys($value) as $key) {
            if (!is_string($key) || !str_contains($key, ':')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whitespace other than spaces would not survive in an attribute.
     */
    private static function needsElement(string $value): bool
    {
        return strpbrk($value, "\t\n\r") !== false;
    }

    /**
     * Drops the properties and structure fields whose prefix has no known namespace.
     *
     * @param array<array-key, mixed> $fields
     * @return array<array-key, mixed>
     */
    private static function known(array $fields): array
    {
        $known = [];
        foreach ($fields as $name => $value) {
            if (is_string($name) && str_contains($name, ':') && self::uriOf($name) === null) {
                continue;
            }
            $known[$name] = is_array($value) ? self::known($value) : $value;
        }

        return $known;
    }

    /**
     * Namespaces to declare: those of every qualified name, but rdf and xml.
     *
     * @param array<array-key, mixed> $fields
     * @return array<string, string> URI by prefix
     */
    private static function namespaces(array $fields): array
    {
        $namespaces = [];
        foreach ($fields as $name => $value) {
            $prefix = is_string($name) ? strstr($name, ':', true) : false;
            $uri = $prefix === false ? null : Namespaces::uri($prefix);
            if ($prefix !== false && $uri !== null && $uri !== Namespaces::RDF && $uri !== Namespaces::XML) {
                $namespaces[$prefix] = $uri;
            }
            if (is_array($value)) {
                $namespaces += self::namespaces($value);
            }
        }

        return $namespaces;
    }

    private static function uriOf(string $name): ?string
    {
        $prefix = strstr($name, ':', true);

        return $prefix === false ? null : Namespaces::uri($prefix);
    }

    private static function escape(string $value): string
    {
        // Control characters are not allowed in XML 1.0, even escaped.
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value);
        $value = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // A parser reads a raw carriage return as a line feed, but keeps a reference to it.
        return str_replace("\r", '&#13;', $value);
    }
}
