<?php

use PHPExif\Adapter\Exiftool;
use PHPExif\Adapter\ImageMagick;
use PHPExif\Adapter\Native;
use PHPExif\Contracts\AdapterInterface;
use PHPExif\Enum\ReaderType;
use PHPExif\Exif;
use PHPExif\Reader\Reader;
use PHPExif\Xmp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The reader reads the XMP of a file whatever the adapter, attaches it to
 * the Exif object, and fills the fields the adapter left empty with it.
 */
class ReaderXmpTest extends TestCase
{
    private const FILES = PHPEXIF_TEST_ROOT . '/files/';

    /**
     * @var list<string> temporary files and directories to delete, deepest first
     */
    private array $temporary = [];

    protected function tearDown(): void
    {
        foreach ($this->temporary as $path) {
            is_dir($path) ? @rmdir($path) : @unlink($path);
        }
    }

    /**
     * @return array<string, array{AdapterInterface}>
     */
    public static function imageReaders(): array
    {
        return [
            'native' => [new Native()],
            'imagick' => [new ImageMagick()],
            'exiftool' => [new Exiftool()],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('imageReaders')]
    public function testXmpIsAttached(AdapterInterface $adapter): void
    {
        $xmp = (new Reader($adapter))->read(self::FILES . 'xmp/lightroom.jpg')->getXmp();

        $this->assertInstanceOf(Xmp::class, $xmp);
        $this->assertSame(2, $xmp->getRating());
        $this->assertSame(0.47, $xmp->getLightroomEdit()?->getExposure());
    }

    #[Group('xmp')]
    #[DataProvider('imageReaders')]
    public function testGapsAreFilledFromXmp(AdapterInterface $adapter): void
    {
        // This PNG has XMP only: no EXIF, no IPTC.
        $exif = (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');

        $this->assertSame('Steppe at dusk', $exif->getTitle());
        $this->assertSame(['Mongolia', 'Хужирт'], $exif->getKeywords());
        $this->assertSame('Willy Gardiol', $exif->getAuthor());
        $this->assertSame('Хужирт', $exif->getCity());
        $this->assertSame('Mongolia', $exif->getCountry());
        $this->assertSame(46.898392, $exif->getLatitude());
        $this->assertSame(102.768631, $exif->getLongitude());
        $this->assertSame('46.898392,102.768631', $exif->getGPS());
        $this->assertSame('2011-08-17T16:39:37+08:00', ($exif->getCreationDate() ?: null)?->format('c'));
    }

    #[Group('xmp')]
    #[DataProvider('imageReaders')]
    public function testExifValuesWinAndKeywordsAreMerged(AdapterInterface $adapter): void
    {
        $exif = (new Reader($adapter))->read(self::FILES . 'mongolia.jpeg');
        $xmp = $exif->getXmp();

        $this->assertInstanceOf(Xmp::class, $xmp);
        // EXIF: 102° 46' 7.0716"; XMP: 102° 46.11786'
        $this->assertSame(102.768631, $xmp->getLongitude());
        $this->assertNotSame($xmp->getLongitude(), $exif->getLongitude());
        $this->assertContains('Хужирт', $exif->getKeywords() ?: []);
        $this->assertContains('Mongolia', $exif->getKeywords() ?: []);
        $this->assertSame(array_values(array_unique($exif->getKeywords() ?: [])), $exif->getKeywords());
    }

    #[Group('xmp')]
    public function testAdapterValuesAreKept(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn(new Exif([
            Exif::TITLE => 'From EXIF',
            Exif::LATITUDE => 1.5,
            Exif::KEYWORDS => ['Mongolia', 'Ulaanbaatar'],
        ]));

        $exif = (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');

        $this->assertSame('From EXIF', $exif->getTitle());
        $this->assertSame(1.5, $exif->getLatitude());
        // The position is taken as a whole: no XMP longitude next to an EXIF latitude.
        $this->assertFalse($exif->getLongitude());
        $this->assertFalse($exif->getGPS());
        $this->assertSame(['Mongolia', 'Ulaanbaatar', 'Хужирт'], $exif->getKeywords());
        $this->assertSame('Willy Gardiol', $exif->getAuthor());
    }

    #[Group('xmp')]
    public function testXmpOnlyFieldsStayInXmp(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn(new Exif());

        $exif = (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');

        $this->assertArrayNotHasKey(Xmp::RATING, $exif->getData());
        $this->assertArrayNotHasKey(Xmp::LABEL, $exif->getData());
        $this->assertArrayNotHasKey(Xmp::HIERARCHICAL_KEYWORDS, $exif->getData());
    }

    #[Group('xmp')]
    #[DataProvider('imageReaders')]
    public function testNoXmp(AdapterInterface $adapter): void
    {
        $this->assertFalse((new Reader($adapter))->read(self::FILES . 'dsc_5794.jpg')->getXmp());
    }

    #[Group('xmp')]
    public function testSidecarIsOptIn(): void
    {
        $file = self::FILES . 'xmp/lightroom.jpg';

        $embedded = (new Reader(new Native()))->read($file)->getXmp();
        $withSidecar = (new Reader(new Native(), true))->read($file)->getXmp();

        $this->assertInstanceOf(Xmp::class, $embedded);
        $this->assertInstanceOf(Xmp::class, $withSidecar);
        $this->assertArrayNotHasKey('tiff:Make', $embedded->getRawData());
        $this->assertSame('Canon', $withSidecar->getRawData()['tiff:Make']);
        $this->assertSame('f/3.5', $withSidecar->getAperture());
    }

    #[Group('xmp')]
    public function testSidecarWinsOverEmbeddedXmp(): void
    {
        $directory = sys_get_temp_dir() . '/phpexif-reader-' . bin2hex(random_bytes(4));
        mkdir($directory);
        copy(self::FILES . 'xmp/sample.png', $directory . '/photo.png');
        file_put_contents($directory . '/photo.png.xmp', str_replace(
            ['xmp:Rating="4"', 'Steppe at dusk'],
            ['xmp:Rating="1"', 'Edited title'],
            file_get_contents(self::FILES . 'xmp/sample-source.xmp')
        ));
        $this->temporary = [$directory . '/photo.png', $directory . '/photo.png.xmp', $directory];

        $exif = Reader::factory(ReaderType::NATIVE, '', true)->read($directory . '/photo.png');

        $this->assertSame(1, ($exif->getXmp() ?: null)?->getRating());
        $this->assertSame('Edited title', $exif->getTitle());
    }

    #[Group('xmp')]
    public function testFailingGapFillingLeavesTheExifDataAsTheAdapterReadIt(): void
    {
        // Title, keywords, author and city are filled before the country fails.
        $exif = new class ([Exif::CAMERA => 'From EXIF']) extends Exif {
            public function setCountry(string $value): Exif
            {
                throw new RuntimeException('broken');
            }
        };
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn($exif);

        $result = (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');

        $this->assertSame([Exif::CAMERA => 'From EXIF'], $result->getData());
        $this->assertFalse($result->getXmp());
    }

    #[Group('xmp')]
    public function testFailingMotionPhotoDoesNotStopTheXmp(): void
    {
        $exif = new class () extends Exif {
            public function setMicroVideoOffset(string $value): Exif
            {
                throw new RuntimeException('broken');
            }
        };
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn($exif);

        $result = (new Reader($adapter))->read(self::FILES . 'motion_photo_v1.jpg');

        $this->assertFalse($result->getMicroVideoOffset());
        $this->assertInstanceOf(Xmp::class, $result->getXmp());
    }

    #[Group('xmp')]
    public function testAdapterErrorsAreStillReported(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willThrowException(new PHPExif\Reader\PhpExifReaderException('no EXIF'));

        $this->expectException(PHPExif\Reader\PhpExifReaderException::class);
        (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');
    }

    #[Group('xmp')]
    public function testFactoryPassesTheSidecarOption(): void
    {
        $property = new ReflectionProperty(Reader::class, 'xmpSidecar');

        $this->assertFalse($property->getValue(Reader::factory(ReaderType::EXIFTOOL)));
        $this->assertTrue($property->getValue(Reader::factory(ReaderType::EXIFTOOL, '', true)));
    }
}
