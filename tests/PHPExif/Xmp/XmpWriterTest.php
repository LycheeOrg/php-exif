<?php

use PHPExif\Xmp\XmpParser;
use PHPExif\Xmp\XmpWriter;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class XmpWriterTest extends TestCase
{
    #[Group('xmp')]
    public function testWhatIsWrittenIsReadBack(): void
    {
        $properties = [
            'crs:Exposure2012' => '+0.47',
            'crs:Name' => ['x-default' => 'Look', 'fr-FR' => 'Rendu'],
            'crs:ToneCurvePV2012' => ['0, 0', '255, 255'],
            'crs:Look' => ['crs:Name' => 'Adobe Color', 'crs:Parameters' => ['crs:Version' => '15.0']],
            'crs:MaskGroupBasedCorrections' => [
                ['crs:What' => 'Correction', 'crs:CorrectionMasks' => [['crs:What' => 'Mask/Image', 'crs:MaskValue' => '1']]],
            ],
            'crs:Empty' => [],
            'dc:description' => ['x-default' => "two\nlines"],
            'xmp:Label' => "tab\tseparated",
            'crs:Group' => "carriage\rreturn",
            'crs:ShortName' => "windows\r\nlines",
        ];

        $this->assertSame($properties, XmpParser::parse(XmpWriter::write($properties)));
    }

    #[Group('xmp')]
    public function testOnlyUsedNamespacesAreDeclared(): void
    {
        $xml = XmpWriter::write(['crs:Exposure2012' => '+0.47', 'crs:Look' => ['dc:format' => 'x']]);

        $this->assertStringContainsString('xmlns:crs="http://ns.adobe.com/camera-raw-settings/1.0/"', $xml);
        $this->assertStringContainsString('xmlns:dc="http://purl.org/dc/elements/1.1/"', $xml);
        $this->assertStringNotContainsString('xmlns:xmp=', $xml);
    }

    #[Group('xmp')]
    public function testUnknownNamespacesAreLeftOut(): void
    {
        $xml = XmpWriter::write(['acme:Score' => '7', 'crs:Look' => ['acme:Name' => 'x', 'crs:Name' => 'y'], 'NoPrefix' => 'z']);

        $this->assertSame(['crs:Look' => ['crs:Name' => 'y']], XmpParser::parse($xml));
        $this->assertStringNotContainsString('acme', $xml);
        $this->assertStringNotContainsString('NoPrefix', $xml);
    }

    #[Group('xmp')]
    public function testSpecialCharactersAreEscaped(): void
    {
        $value = "<a href=\"x\">'Tom' & Jerry</a>\x01\x1F";

        $properties = XmpParser::parse(XmpWriter::write(['dc:format' => $value, 'dc:title' => ['x-default' => $value]]));

        $this->assertSame("<a href=\"x\">'Tom' & Jerry</a>", $properties['dc:format']);
        $this->assertSame(['x-default' => "<a href=\"x\">'Tom' & Jerry</a>"], $properties['dc:title']);
    }

    #[Group('xmp')]
    public function testToolkit(): void
    {
        $this->assertStringContainsString('x:xmptk="Lychee &amp; co"', XmpWriter::write([], 'Lychee & co'));
    }
}
