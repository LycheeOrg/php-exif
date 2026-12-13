<?php

use PHPExif\Xmp\Namespaces;
use PHPExif\Xmp\XmpParser;
use PHPExif\Xmp\XmpTreeBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Covers the RDF/XML forms XMP allows, and malformed or hostile packets.
 */
class XmpParserTest extends TestCase
{
    private const NS = 'xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" ' .
        'xmlns:dc="http://purl.org/dc/elements/1.1/" ' .
        'xmlns:xmp="http://ns.adobe.com/xap/1.0/" ' .
        'xmlns:exif="http://ns.adobe.com/exif/1.0/" ' .
        'xmlns:crs="http://ns.adobe.com/camera-raw-settings/1.0/"';

    /**
     * A packet whose text expands an entity.
     */
    private const ENTITY_PACKET = '<!DOCTYPE x [<!ENTITY e "BOOM">]><x:xmpmeta xmlns:x="adobe:ns:meta/">' .
        '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">' .
        '<rdf:Description xmlns:xmp="http://ns.adobe.com/xap/1.0/"><xmp:Label>&e;</xmp:Label></rdf:Description>' .
        '</rdf:RDF></x:xmpmeta>';

    #[Group('xmp')]
    public function testSimpleValuesAsAttributesAndElements(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description rdf:about="" xmp:Rating="4"><xmp:Label>Red</xmp:Label></rdf:Description>'
        ));

        $this->assertSame(['xmp:Rating' => '4', 'xmp:Label' => 'Red'], $properties);
    }

    #[Group('xmp')]
    public function testPrefixesComeFromTheNamespaceNotThePacket(): void
    {
        $properties = XmpParser::parse(
            '<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">' .
            '<rdf:Description xmlns:ns1="http://purl.org/dc/elements/1.1/" ns1:format="image/jpeg"/>' .
            '</rdf:RDF></x:xmpmeta>'
        );

        $this->assertSame(['dc:format' => 'image/jpeg'], $properties);
    }

    #[Group('xmp')]
    public function testUnknownNamespaceKeepsItsDeclaredPrefix(): void
    {
        $properties = XmpParser::parse(
            '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">' .
            '<rdf:Description xmlns:acme="http://example.com/acme/1.0/" acme:Score="7"/></rdf:RDF>'
        );

        $this->assertSame(['acme:Score' => '7'], $properties);
    }

    #[Group('xmp')]
    public function testUnknownNamespaceIsNotNamedLikeAKnownOne(): void
    {
        $properties = XmpParser::parse(
            '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">' .
            '<rdf:Description xmlns:xmp="urn:vendor" xmp:Rating="1" xmlns:a="http://ns.adobe.com/xap/1.0/" a:Rating="5">' .
            '<Label xmlns="xmp">Red</Label><crs:Exposure2012 xmlns:crs="crs">+1</crs:Exposure2012>' .
            '</rdf:Description></rdf:RDF>'
        );

        $this->assertSame(['urn:vendor:Rating' => '1', 'xmp:Rating' => '5'], $properties);
    }

    #[Group('xmp')]
    public function testArrays(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description>' .
            '<dc:subject><rdf:Bag><rdf:li>one</rdf:li><rdf:li>two</rdf:li></rdf:Bag></dc:subject>' .
            '<dc:creator><rdf:Seq><rdf:li>Jane</rdf:li></rdf:Seq></dc:creator>' .
            '<dc:title><rdf:Alt>' .
            '<rdf:li xml:lang="x-default">Title</rdf:li><rdf:li xml:lang="fr-FR">Titre</rdf:li>' .
            '</rdf:Alt></dc:title>' .
            '<dc:type><rdf:Alt><rdf:li>photo</rdf:li><rdf:li>image</rdf:li></rdf:Alt></dc:type>' .
            '<dc:language><rdf:Bag/></dc:language>' .
            '</rdf:Description>'
        ));

        $this->assertSame([
            'dc:subject' => ['one', 'two'],
            'dc:creator' => ['Jane'],
            'dc:title' => ['x-default' => 'Title', 'fr-FR' => 'Titre'],
            'dc:type' => ['photo', 'image'],
            'dc:language' => [],
        ], $properties);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function structureForms(): array
    {
        return [
            'attributes of the property' => ['<exif:Flash exif:Fired="False" exif:Mode="0"/>'],
            'parseType Resource' => [
                '<exif:Flash rdf:parseType="Resource"><exif:Fired>False</exif:Fired><exif:Mode>0</exif:Mode></exif:Flash>',
            ],
            'nested description' => [
                '<exif:Flash><rdf:Description exif:Fired="False"><exif:Mode>0</exif:Mode></rdf:Description></exif:Flash>',
            ],
            'fields straight in the property' => ['<exif:Flash><exif:Fired>False</exif:Fired><exif:Mode>0</exif:Mode></exif:Flash>'],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('structureForms')]
    public function testStructures(string $property): void
    {
        $properties = XmpParser::parse(self::packet('<rdf:Description>' . $property . '</rdf:Description>'));

        $this->assertSame(['exif:Flash' => ['exif:Fired' => 'False', 'exif:Mode' => '0']], $properties);
    }

    #[Group('xmp')]
    public function testArrayOfStructures(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description><crs:RetouchAreas><rdf:Seq>' .
            '<rdf:li crs:SpotType="heal" crs:Method="gaussian"/>' .
            '<rdf:li rdf:parseType="Resource"><crs:SpotType>clone</crs:SpotType></rdf:li>' .
            '<rdf:li><rdf:Description crs:SpotType="heal"><crs:Masks><rdf:Seq><rdf:li crs:X="0.5"/></rdf:Seq></crs:Masks>' .
            '</rdf:Description></rdf:li>' .
            '</rdf:Seq></crs:RetouchAreas></rdf:Description>'
        ));

        $this->assertSame(['crs:RetouchAreas' => [
            ['crs:SpotType' => 'heal', 'crs:Method' => 'gaussian'],
            ['crs:SpotType' => 'clone'],
            ['crs:SpotType' => 'heal', 'crs:Masks' => [['crs:X' => '0.5']]],
        ]], $properties);
    }

    #[Group('xmp')]
    public function testResourceUri(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description><dc:source rdf:resource="https://example.com/photo"/></rdf:Description>'
        ));

        $this->assertSame(['dc:source' => 'https://example.com/photo'], $properties);
    }

    #[Group('xmp')]
    public function testDescriptionsAreMergedAndTheFirstValueWins(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description xmp:Rating="4"/>' .
            '<rdf:Description xmp:Rating="1" xmp:Label="Red"/>'
        ));

        $this->assertSame(['xmp:Rating' => '4', 'xmp:Label' => 'Red'], $properties);
    }

    #[Group('xmp')]
    public function testSyntaxAttributesAreNotProperties(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description rdf:about="" about="" xml:lang="en" xmp:Label="Red"/>'
        ));

        $this->assertSame(['xmp:Label' => 'Red'], $properties);
    }

    #[Group('xmp')]
    public function testElementsWithoutNamespaceAreNotProperties(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description><Rating xmlns="">5</Rating><xmp:Label>Red</xmp:Label></rdf:Description>'
        ));

        $this->assertSame(['xmp:Label' => 'Red'], $properties);
    }

    #[Group('xmp')]
    public function testQualifiedValue(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description><dc:creator><rdf:Seq><rdf:li rdf:parseType="Resource">' .
            '<rdf:value>Jane</rdf:value><xmp:Label>photographer</xmp:Label>' .
            '</rdf:li></rdf:Seq></dc:creator></rdf:Description>'
        ));

        $this->assertSame(['dc:creator' => [['rdf:value' => 'Jane', 'xmp:Label' => 'photographer']]], $properties);
    }

    #[Group('xmp')]
    public function testOnlyListItemsAreArrayItems(): void
    {
        $properties = XmpParser::parse(self::packet(
            '<rdf:Description><dc:subject><rdf:Bag><rdf:li>a</rdf:li><dc:junk>x</dc:junk></rdf:Bag></dc:subject></rdf:Description>'
        ));

        $this->assertSame(['dc:subject' => ['a']], $properties);
    }

    #[Group('xmp')]
    public function testPacketWrapperPaddingAndTrailingBytesAreIgnored(): void
    {
        $xml = "<?xpacket begin=\"\u{FEFF}\" id=\"W5M0MpCehiHzreSzNTczkc9d\"?>\n" .
            self::packet('<rdf:Description xmp:Rating="3"/>') .
            str_repeat(' ', 100) . "\n<?xpacket end=\"w\"?>\x00\x00garbage<";

        $this->assertSame(['xmp:Rating' => '3'], XmpParser::parse($xml));
    }

    #[Group('xmp')]
    public function testUtf8(): void
    {
        $properties = XmpParser::parse(self::packet('<rdf:Description dc:format="Хужирт — Ôvôrhangaj"/>'));

        $this->assertSame(['dc:format' => 'Хужирт — Ôvôrhangaj'], $properties);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notXmp(): array
    {
        return [
            'empty' => [''],
            'not xml' => ['hello'],
            'no rdf' => ['<x:xmpmeta xmlns:x="adobe:ns:meta/"/>'],
            'truncated' => [substr(self::packet('<rdf:Description xmp:Rating="3"/>'), 0, -20)],
            'entity expansion' => [
                '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY a "aaaaaaaaaa"><!ENTITY b "&a;&a;&a;&a;&a;">]>' .
                self::packet('<rdf:Description dc:format="&b;"/>'),
            ],
            'external entity' => [
                '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>' .
                self::packet('<rdf:Description><dc:format>&e;</dc:format></rdf:Description>'),
            ],
            // The document type declaration is not found in the bytes of these encodings.
            'utf-16le' => ["\xFF\xFE" . mb_convert_encoding(self::ENTITY_PACKET, 'UTF-16LE', 'UTF-8')],
            'utf-16be' => ["\xFE\xFF" . mb_convert_encoding(self::ENTITY_PACKET, 'UTF-16BE', 'UTF-8')],
            'utf-16le without bom' => [mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?>' . self::ENTITY_PACKET, 'UTF-16LE', 'UTF-8')],
            'utf-32le' => ["\xFF\xFE\x00\x00" . mb_convert_encoding(self::ENTITY_PACKET, 'UTF-32LE', 'UTF-8')],
            'utf-7' => ['<?xml version="1.0" encoding="UTF-7"?>' . mb_convert_encoding(self::ENTITY_PACKET, 'UTF-7', 'UTF-8')],
            'other declared encoding' => ["<?xml version='1.0' encoding='ISO-8859-1'?>" . self::packet('<rdf:Description xmp:Rating="3"/>')],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('notXmp')]
    public function testNotXmpYieldsNothing(string $xml): void
    {
        $this->assertSame([], XmpParser::parse($xml));
    }

    #[Group('xmp')]
    public function testNestingBeyondTheLimitIsCut(): void
    {
        $depth = XmpParser::MAX_DEPTH + 10;
        $nested = str_repeat('<rdf:Seq><rdf:li>', $depth) . 'deep' . str_repeat('</rdf:li></rdf:Seq>', $depth);
        $properties = XmpParser::parse(self::packet('<rdf:Description><dc:subject>' . $nested . '</dc:subject></rdf:Description>'));

        $value = $properties['dc:subject'];
        for ($level = 0; is_array($value); $level++) {
            $value = $value[0];
        }
        $this->assertSame('', $value);
        $this->assertLessThanOrEqual(XmpParser::MAX_DEPTH, $level);
    }

    #[Group('xmp')]
    public function testPacketsTooLargeForMemoryYieldNothing(): void
    {
        // x:xmpmeta, rdf:RDF, rdf:Description, dc:subject and rdf:Bag, then the items.
        $packet = static fn (int $items): string => self::packet(
            '<rdf:Description><dc:subject><rdf:Bag>' . str_repeat('<rdf:li>a</rdf:li>', $items) . '</rdf:Bag></dc:subject></rdf:Description>'
        );

        $this->assertCount(XmpTreeBuilder::MAX_NODES - 5, XmpParser::parse($packet(XmpTreeBuilder::MAX_NODES - 5))['dc:subject']);
        $this->assertSame([], XmpParser::parse($packet(XmpTreeBuilder::MAX_NODES - 4)));
    }

    #[Group('xmp')]
    public function testAttributesCountTowardsTheLimit(): void
    {
        $attributes = '';
        for ($i = 0; $i < XmpTreeBuilder::MAX_NODES; $i++) {
            $attributes .= ' dc:a' . $i . '="x"';
        }

        $this->assertSame([], XmpParser::parse(self::packet('<rdf:Description' . $attributes . '/>')));
    }

    #[Group('xmp')]
    public function testLightroomSidecar(): void
    {
        $properties = XmpParser::parse(file_get_contents(PHPEXIF_TEST_ROOT . '/files/xmp/lightroom.xmp'));

        $this->assertCount(173, $properties);
        $this->assertSame('+0.47', $properties['crs:Exposure2012']);
        $this->assertSame(['100'], $properties['exif:ISOSpeedRatings']);
        $this->assertSame(['crs:Name' => ''], $properties['crs:Look']);
        $this->assertSame('derived', $properties['xmpMM:History'][0]['stEvt:action']);
    }

    #[Group('xmp')]
    public function testEbcdicYieldsNothing(): void
    {
        $packet = @iconv('UTF-8', 'IBM037', '<?xml version="1.0" encoding="IBM037"?>' . self::ENTITY_PACKET);
        if ($packet === false) {
            $this->markTestSkipped('iconv cannot convert to EBCDIC');
        }

        $this->assertSame([], XmpParser::parse($packet));
    }

    #[Group('xmp')]
    public function testUtf8IsRead(): void
    {
        $packet = self::packet('<rdf:Description xmp:Rating="3"/>');

        $this->assertSame(['xmp:Rating' => '3'], XmpParser::parse("\xEF\xBB\xBF\n" . $packet));
        $this->assertSame(['xmp:Rating' => '3'], XmpParser::parse('<?xml version="1.0" encoding="utf-8"?>' . $packet));
    }

    #[Group('xmp')]
    public function testTextBeyondTheLimitYieldsNothing(): void
    {
        // Text the size of the limit is only reached through entities, which
        // are refused: the builder is fed directly.
        $builder = new XmpTreeBuilder();
        $parser = xml_parser_create_ns('UTF-8', XmpTreeBuilder::SEPARATOR);
        $builder->start($parser, Namespaces::RDF . XmpTreeBuilder::SEPARATOR . 'RDF', []);
        $builder->text($parser, str_repeat('a', XmpTreeBuilder::MAX_TEXT));
        $builder->text($parser, 'a');
        $builder->end($parser, Namespaces::RDF . XmpTreeBuilder::SEPARATOR . 'RDF');

        $this->assertNull($builder->rdf());
    }

    private static function packet(string $descriptions): string
    {
        return '<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF ' . self::NS . '>' . $descriptions . '</rdf:RDF></x:xmpmeta>';
    }
}
