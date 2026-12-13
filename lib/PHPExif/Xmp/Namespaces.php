<?php

namespace PHPExif\Xmp;

/**
 * The prefix used for each well-known XMP namespace.
 *
 * Writers may bind any prefix to a namespace (`dc`, `ns1`…), so properties
 * are named with the prefix listed here rather than the one in the packet.
 * A namespace missing from the list keeps the prefix the packet declared,
 * or its URI, unless the list has that prefix for another namespace: its
 * properties would be mistaken for those of the known one.
 */
final class Namespaces
{
    public const RDF = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';
    public const XML = 'http://www.w3.org/XML/1998/namespace';
    public const X = 'adobe:ns:meta/';
    public const CRS = 'http://ns.adobe.com/camera-raw-settings/1.0/';

    /**
     * @var array<string, string> prefix by namespace URI
     */
    public const PREFIXES = [
        self::RDF => 'rdf',
        self::XML => 'xml',
        self::X => 'x',
        self::CRS => 'crs',
        'http://purl.org/dc/elements/1.1/' => 'dc',
        'http://ns.adobe.com/xap/1.0/' => 'xmp',
        'http://ns.adobe.com/xap/1.0/rights/' => 'xmpRights',
        'http://ns.adobe.com/xap/1.0/mm/' => 'xmpMM',
        'http://ns.adobe.com/xap/1.0/bj/' => 'xmpBJ',
        'http://ns.adobe.com/xap/1.0/t/pg/' => 'xmpTPg',
        'http://ns.adobe.com/xmp/1.0/DynamicMedia/' => 'xmpDM',
        'http://ns.adobe.com/xmp/note/' => 'xmpNote',
        'http://ns.adobe.com/xap/1.0/sType/ResourceEvent#' => 'stEvt',
        'http://ns.adobe.com/xap/1.0/sType/ResourceRef#' => 'stRef',
        'http://ns.adobe.com/xap/1.0/sType/Dimensions#' => 'stDim',
        'http://ns.adobe.com/xap/1.0/sType/Version#' => 'stVer',
        'http://ns.adobe.com/xap/1.0/sType/Job#' => 'stJob',
        'http://ns.adobe.com/photoshop/1.0/' => 'photoshop',
        'http://ns.adobe.com/exif/1.0/' => 'exif',
        'http://ns.adobe.com/exif/1.0/aux/' => 'aux',
        'http://cipa.jp/exif/1.0/' => 'exifEX',
        'http://ns.adobe.com/tiff/1.0/' => 'tiff',
        'http://ns.adobe.com/pdf/1.3/' => 'pdf',
        'http://ns.adobe.com/lightroom/1.0/' => 'lr',
        'http://iptc.org/std/Iptc4xmpCore/1.0/xmlns/' => 'Iptc4xmpCore',
        'http://iptc.org/std/Iptc4xmpExt/2008-02-29/' => 'Iptc4xmpExt',
        'http://ns.useplus.org/ldf/xmp/1.0/' => 'plus',
        'http://ns.google.com/photos/1.0/panorama/' => 'GPano',
        'http://ns.google.com/photos/1.0/camera/' => 'GCamera',
        'http://ns.google.com/photos/1.0/container/' => 'Container',
        'http://ns.google.com/photos/1.0/container/item/' => 'Item',
        'http://ns.adobe.com/hdr-gain-map/1.0/' => 'hdrgm',
        'http://www.digikam.org/ns/1.0/' => 'digiKam',
        // Windows writes it with the trailing slash, the specification without.
        'http://ns.microsoft.com/photo/1.0/' => 'MicrosoftPhoto',
        'http://ns.microsoft.com/photo/1.0' => 'MicrosoftPhoto',
        'http://ns.microsoft.com/photo/1.2/' => 'MP',
        'http://ns.apple.com/adjustment-settings/1.0/' => 'aas',
        'http://ns.apple.com/HDRGainMap/1.0/' => 'HDRGainMap',
        'http://www.metadataworkinggroup.com/schemas/regions/' => 'mwg-rs',
        'http://www.metadataworkinggroup.com/schemas/keywords/' => 'mwg-kw',
        'http://ns.adobe.com/xmp/sType/Area#' => 'stArea',
        'http://darktable.sf.net/' => 'darktable',
    ];

    /**
     * @param string                $uri      namespace URI
     * @param array<string, string> $declared prefix the packet declared for each namespace URI
     * @return string|null the prefix to name properties of this namespace with: for
     *                     an unknown namespace, the one declared, else the URI itself;
     *                     null if both are prefixes of known namespaces
     */
    public static function prefix(string $uri, array $declared = []): ?string
    {
        if (isset(self::PREFIXES[$uri])) {
            return self::PREFIXES[$uri];
        }
        foreach ([$declared[$uri] ?? null, $uri] as $prefix) {
            if ($prefix !== null && self::uri($prefix) === null) {
                return $prefix;
            }
        }

        return null;
    }

    /**
     * @return string|null the namespace URI of a prefix from {@see PREFIXES}, the first one if several share it
     */
    public static function uri(string $prefix): ?string
    {
        $uri = array_search($prefix, self::PREFIXES, true);

        return $uri === false ? null : $uri;
    }
}
