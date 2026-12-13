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
        $xmp = (new Reader($adapter))->read(self::FILES . 'xmp/lightroom.jpg')->xmp;

        $this->assertInstanceOf(Xmp::class, $xmp);
        $this->assertSame(2, $xmp->rating);
        $this->assertSame(0.47, $xmp->lightroomEdit?->exposure);
    }

    #[Group('xmp')]
    #[DataProvider('imageReaders')]
    public function testGapsAreFilledFromXmp(AdapterInterface $adapter): void
    {
        // This PNG has XMP only: no EXIF, no IPTC.
        $exif = (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');

        $this->assertSame('Steppe at dusk', $exif->title);
        $this->assertSame(['Mongolia', 'Хужирт'], $exif->keywords);
        $this->assertSame('Willy Gardiol', $exif->author);
        $this->assertSame('Хужирт', $exif->city);
        $this->assertSame('Mongolia', $exif->country);
        $this->assertSame(46.898392, $exif->latitude);
        $this->assertSame(102.768631, $exif->longitude);
        $this->assertSame('46.898392,102.768631', $exif->gps);
        $this->assertSame('2011-08-17T16:39:37+08:00', $exif->creationDate?->format('c'));
    }

    #[Group('xmp')]
    #[DataProvider('imageReaders')]
    public function testExifValuesWinAndKeywordsAreMerged(AdapterInterface $adapter): void
    {
        $exif = (new Reader($adapter))->read(self::FILES . 'mongolia.jpeg');
        $xmp = $exif->xmp;

        $this->assertInstanceOf(Xmp::class, $xmp);
        // EXIF: 102° 46' 7.0716"; XMP: 102° 46.11786'
        $this->assertSame(102.768631, $xmp->longitude);
        $this->assertNotSame($xmp->longitude, $exif->longitude);
        $this->assertContains('Хужирт', $exif->keywords ?? []);
        $this->assertContains('Mongolia', $exif->keywords ?? []);
        $this->assertSame(array_values(array_unique($exif->keywords ?? [])), $exif->keywords);
    }

    #[Group('xmp')]
    public function testAdapterValuesAreKept(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn(new Exif(
            title: 'From EXIF',
            latitude: 1.5,
            keywords: ['Mongolia', 'Ulaanbaatar'],
        ));

        $exif = (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');

        $this->assertSame('From EXIF', $exif->title);
        $this->assertSame(1.5, $exif->latitude);
        // The position is taken as a whole: no XMP longitude next to an EXIF latitude.
        $this->assertNull($exif->longitude);
        $this->assertNull($exif->gps);
        $this->assertSame(['Mongolia', 'Ulaanbaatar', 'Хужирт'], $exif->keywords);
        $this->assertSame('Willy Gardiol', $exif->author);
    }

    #[Group('xmp')]
    public function testXmpOnlyFieldsStayInXmp(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getExifFromFile')->willReturn(new Exif());

        $exif = (new Reader($adapter))->read(self::FILES . 'xmp/sample.png');

        $this->assertArrayNotHasKey(Xmp::RATING, $exif->toArray());
        $this->assertArrayNotHasKey(Xmp::LABEL, $exif->toArray());
        $this->assertArrayNotHasKey(Xmp::HIERARCHICAL_KEYWORDS, $exif->toArray());
    }

    #[Group('xmp')]
    #[DataProvider('imageReaders')]
    public function testNoXmp(AdapterInterface $adapter): void
    {
        $this->assertNull((new Reader($adapter))->read(self::FILES . 'dsc_5794.jpg')->xmp);
    }

    #[Group('xmp')]
    public function testSidecarIsOptIn(): void
    {
        $file = self::FILES . 'xmp/lightroom.jpg';

        $embedded = (new Reader(new Native()))->read($file)->xmp;
        $withSidecar = (new Reader(new Native(), true))->read($file)->xmp;

        $this->assertInstanceOf(Xmp::class, $embedded);
        $this->assertInstanceOf(Xmp::class, $withSidecar);
        $this->assertArrayNotHasKey('tiff:Make', $embedded->rawData);
        $this->assertSame('Canon', $withSidecar->rawData['tiff:Make']);
        $this->assertSame('f/3.5', $withSidecar->aperture);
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

        $this->assertSame(1, $exif->xmp?->rating);
        $this->assertSame('Edited title', $exif->title);
    }

    #[Group('xmp')]
    public function testFailingStepLeavesTheExifDataAsItWas(): void
    {
        $exif = new Exif(camera: 'From EXIF');
        $complete = new ReflectionMethod(Reader::class, 'complete');
        $reader = new Reader($this->createStub(AdapterInterface::class));

        $failed = $complete->invoke($reader, $exif, self::FILES . 'xmp/sample.png', 'XMP', static function (): never {
            throw new RuntimeException('broken');
        });
        $completed = $complete->invoke($reader, $exif, self::FILES . 'xmp/sample.png', 'XMP', static fn (Exif $exif): Exif => $exif->with([Exif::TITLE => 'Title']));

        $this->assertSame($exif, $failed);
        $this->assertSame([Exif::CAMERA => 'From EXIF', Exif::TITLE => 'Title'], $completed->toArray());
        $this->assertSame([Exif::CAMERA => 'From EXIF'], $exif->toArray());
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
