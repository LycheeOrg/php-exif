<?php

use PHPExif\Xmp;
use PHPExif\Xmp\XmpReader;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class XmpReaderTest extends TestCase
{
    #[Group('xmp')]
    public function testFromString(): void
    {
        $xmp = XmpReader::fromString(file_get_contents(PHPEXIF_TEST_ROOT . '/files/xmp/lightroom.xmp'));

        $this->assertInstanceOf(Xmp::class, $xmp);
        $this->assertSame('Canon EOS KISS M', $xmp->getCamera());
        $this->assertSame(0.47, $xmp->getLightroomEdit()?->getExposure());
    }

    #[Group('xmp')]
    public function testFromStringWithoutProperties(): void
    {
        $this->assertNull(XmpReader::fromString('<x:xmpmeta xmlns:x="adobe:ns:meta/"/>'));
        $this->assertNull(XmpReader::fromString('not xml'));
    }

    #[Group('xmp')]
    public function testFromFile(): void
    {
        $this->assertSame('Steppe at dusk', XmpReader::fromFile(PHPEXIF_TEST_ROOT . '/files/xmp/sample.heic')?->getTitle());
        $this->assertNull(XmpReader::fromFile(PHPEXIF_TEST_ROOT . '/files/dsc_5794.jpg'));
    }
}
