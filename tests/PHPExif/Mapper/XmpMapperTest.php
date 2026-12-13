<?php

use PHPExif\Mapper\Xmp as XmpMapper;
use PHPExif\Xmp;
use PHPExif\Xmp\XmpParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class XmpMapperTest extends TestCase
{
    private XmpMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new XmpMapper();
    }

    #[Group('xmp')]
    public function testSample(): void
    {
        $properties = XmpParser::parse(file_get_contents(PHPEXIF_TEST_ROOT . '/files/xmp/sample-source.xmp'));
        $data = $this->mapper->mapRawData($properties);

        $this->assertEquals(new DateTime('2011-08-17T16:39:37+08:00'), $data[Xmp::CREATION_DATE]);
        unset($data[Xmp::CREATION_DATE]);
        $this->assertSame([
            Xmp::TITLE => 'Steppe at dusk',
            Xmp::KEYWORDS => ['Mongolia', 'Хужирт'],
            Xmp::HIERARCHICAL_KEYWORDS => ['Places|Mongolia|Хужирт'],
            Xmp::AUTHOR => 'Willy Gardiol',
            Xmp::RATING => 4,
            Xmp::LABEL => 'Red',
            Xmp::CITY => 'Хужирт',
            Xmp::COUNTRY => 'Mongolia',
            Xmp::LATITUDE => 46.898392,
            Xmp::LONGITUDE => 102.768631,
            Xmp::GPS => '46.898392,102.768631',
        ], $data);
    }

    #[Group('xmp')]
    public function testLightroomSidecar(): void
    {
        $properties = XmpParser::parse(file_get_contents(PHPEXIF_TEST_ROOT . '/files/xmp/lightroom.xmp'));
        $data = $this->mapper->mapRawData($properties);

        $this->assertSame('f/3.5', $data[Xmp::APERTURE]);
        $this->assertSame('1/2000', $data[Xmp::EXPOSURE]);
        $this->assertSame('100', $data[Xmp::ISO]);
        $this->assertSame('15', $data[Xmp::FOCAL_LENGTH]);
        $this->assertSame('Canon', $data[Xmp::MAKE]);
        $this->assertSame('Canon EOS KISS M', $data[Xmp::CAMERA]);
        $this->assertSame('EF-M15-45mm f/3.5-6.3 IS STM', $data[Xmp::LENS]);
        $this->assertSame('Adobe Photoshop Lightroom Classic 7.5 (Windows)', $data[Xmp::SOFTWARE]);
        $this->assertSame(2, $data[Xmp::RATING]);
        $this->assertSame('2019-01-12T02:49:05.150000', $data[Xmp::CREATION_DATE]->format('Y-m-d\TH:i:s.u'));
    }

    /**
     * @return array<string, array{array<string, mixed>, string, mixed}>
     */
    public static function fields(): array
    {
        return [
            'title, default language' => [['dc:title' => ['fr-FR' => 'Titre', 'x-default' => 'Title']], Xmp::TITLE, 'Title'],
            'title, first language' => [['dc:title' => ['fr-FR' => 'Titre', 'de-DE' => 'Titel']], Xmp::TITLE, 'Titre'],
            'title, simple' => [['dc:title' => '  Title '], Xmp::TITLE, 'Title'],
            'title, empty' => [['dc:title' => ['x-default' => ' ']], Xmp::TITLE, null],
            'title, structure' => [['dc:title' => ['x-default' => ['a:b' => 'c']]], Xmp::TITLE, null],
            'title, qualified' => [['dc:title' => ['xmp:Label' => 'draft', 'rdf:value' => 'Title']], Xmp::TITLE, 'Title'],
            'title, qualified alternative' => [
                ['dc:title' => ['xmp:Label' => 'draft', 'rdf:value' => ['x-default' => 'Title']]], Xmp::TITLE, 'Title',
            ],
            'title, qualified language' => [
                ['dc:title' => [['xmp:Label' => 'draft', 'rdf:value' => 'Title']]], Xmp::TITLE, 'Title',
            ],
            'description' => [['dc:description' => ['x-default' => 'Text']], Xmp::DESCRIPTION, 'Text'],
            'copyright' => [['dc:rights' => ['x-default' => '© Jane']], Xmp::COPYRIGHT, '© Jane'],
            'keywords, deduplicated' => [['dc:subject' => [' a ', 'b', 'a', '', ['x']]], Xmp::KEYWORDS, ['a', 'b']],
            'keywords, single' => [['dc:subject' => 'a'], Xmp::KEYWORDS, ['a']],
            'keywords, none' => [['dc:subject' => []], Xmp::KEYWORDS, null],
            'authors' => [['dc:creator' => ['Jane', 'John']], Xmp::AUTHOR, 'Jane, John'],
            'authors, qualified' => [
                ['dc:creator' => [['rdf:value' => 'Jane', 'xmp:Label' => 'photographer'], 'John']], Xmp::AUTHOR, 'Jane, John',
            ],
            'keywords, qualified list' => [['dc:subject' => ['xmp:Label' => 'x', 'rdf:value' => ['a', 'b']]], Xmp::KEYWORDS, ['a', 'b']],
            'rating' => [['xmp:Rating' => '5'], Xmp::RATING, 5],
            'rating, rejected' => [['xmp:Rating' => '-1'], Xmp::RATING, -1],
            'rating, real' => [['xmp:Rating' => '3.0'], Xmp::RATING, 3],
            'rating, too high' => [['xmp:Rating' => '6'], Xmp::RATING, null],
            'rating, not a number' => [['xmp:Rating' => 'five'], Xmp::RATING, null],
            'label' => [['xmp:Label' => 'Green'], Xmp::LABEL, 'Green'],
            'headline' => [['photoshop:Headline' => 'News'], Xmp::HEADLINE, 'News'],
            'credit' => [['photoshop:Credit' => 'Agency'], Xmp::CREDIT, 'Agency'],
            'source' => [['photoshop:Source' => 'Source'], Xmp::SOURCE, 'Source'],
            'job title' => [['photoshop:AuthorsPosition' => 'Staff'], Xmp::JOB_TITLE, 'Staff'],
            'state' => [['photoshop:State' => 'Wyoming'], Xmp::STATE, 'Wyoming'],
            'sublocation' => [['Iptc4xmpCore:Location' => 'Old Faithful'], Xmp::SUBLOCATION, 'Old Faithful'],
            'latitude, minutes' => [['exif:GPSLatitude' => '46,53.90352000N'], Xmp::LATITUDE, 46.898392],
            'latitude, seconds, south' => [['exif:GPSLatitude' => '10,30,36S'], Xmp::LATITUDE, -10.51],
            'latitude, lower case, spaces' => [['exif:GPSLatitude' => '10, 30.6 s'], Xmp::LATITUDE, -10.51],
            'latitude, decimal' => [['exif:GPSLatitude' => '-12.5'], Xmp::LATITUDE, -12.5],
            'latitude, east' => [['exif:GPSLatitude' => '10,30E'], Xmp::LATITUDE, null],
            'latitude, garbage' => [['exif:GPSLatitude' => 'north'], Xmp::LATITUDE, null],
            'latitude, empty' => [['exif:GPSLatitude' => ''], Xmp::LATITUDE, null],
            'latitude, pole' => [['exif:GPSLatitude' => '90,0S'], Xmp::LATITUDE, -90.0],
            'latitude, beyond the pole' => [['exif:GPSLatitude' => '91,0N'], Xmp::LATITUDE, null],
            'latitude, decimal beyond the pole' => [['exif:GPSLatitude' => '-90.5'], Xmp::LATITUDE, null],
            'latitude, overflow' => [['exif:GPSLatitude' => '1e309'], Xmp::LATITUDE, null],
            'latitude, 60 minutes' => [['exif:GPSLatitude' => '10,60N'], Xmp::LATITUDE, null],
            'latitude, 60 seconds' => [['exif:GPSLatitude' => '10,30,60N'], Xmp::LATITUDE, null],
            'longitude, west' => [['exif:GPSLongitude' => '110,50.718W'], Xmp::LONGITUDE, -110.8453],
            'longitude, north' => [['exif:GPSLongitude' => '110,50.718N'], Xmp::LONGITUDE, null],
            'longitude, antimeridian' => [['exif:GPSLongitude' => '-180'], Xmp::LONGITUDE, -180.0],
            'longitude, beyond the antimeridian' => [['exif:GPSLongitude' => '180,0.5E'], Xmp::LONGITUDE, null],
            'altitude' => [['exif:GPSAltitude' => '1633/1'], Xmp::ALTITUDE, 1633.0],
            'altitude, below sea level' => [['exif:GPSAltitude' => '43/2', 'exif:GPSAltitudeRef' => '1'], Xmp::ALTITUDE, -21.5],
            'altitude, invalid' => [['exif:GPSAltitude' => '1/0'], Xmp::ALTITUDE, null],
            'altitude, overflow' => [['exif:GPSAltitude' => '1e308/1e-300'], Xmp::ALTITUDE, null],
            'make' => [['tiff:Make' => 'Canon'], Xmp::MAKE, 'Canon'],
            'camera' => [['tiff:Model' => 'EOS R5'], Xmp::CAMERA, 'EOS R5'],
            'lens' => [['aux:Lens' => 'RF 50mm', 'exifEX:LensModel' => 'other'], Xmp::LENS, 'RF 50mm'],
            'lens, exifEX' => [['exifEX:LensModel' => 'RF 50mm'], Xmp::LENS, 'RF 50mm'],
            'software, creator tool' => [['xmp:CreatorTool' => 'darktable 4.6'], Xmp::SOFTWARE, 'darktable 4.6'],
            'aperture' => [['exif:FNumber' => '28/10'], Xmp::APERTURE, 'f/2.8'],
            'aperture, zero' => [['exif:FNumber' => '0/1'], Xmp::APERTURE, null],
            'aperture, overflow' => [['exif:FNumber' => '1e309'], Xmp::APERTURE, null],
            'exposure, short' => [['exif:ExposureTime' => '1/250'], Xmp::EXPOSURE, '1/250'],
            'exposure, long' => [['exif:ExposureTime' => '5/2'], Xmp::EXPOSURE, '2.5'],
            'exposure, whole seconds' => [['exif:ExposureTime' => '2'], Xmp::EXPOSURE, '2'],
            'exposure, invalid' => [['exif:ExposureTime' => 'fast'], Xmp::EXPOSURE, null],
            'exposure, overflow' => [['exif:ExposureTime' => '1e309'], Xmp::EXPOSURE, null],
            'exposure, too short to print' => [['exif:ExposureTime' => '1/1e19'], Xmp::EXPOSURE, null],
            'exposure, subnormal' => [['exif:ExposureTime' => '1e-309'], Xmp::EXPOSURE, null],
            'iso, sequence' => [['exif:ISOSpeedRatings' => ['400', '800']], Xmp::ISO, '400'],
            'iso, exifEX' => [['exifEX:PhotographicSensitivity' => '1600'], Xmp::ISO, '1600'],
            'iso, invalid then exifEX' => [
                ['exif:ISOSpeedRatings' => ['auto'], 'exifEX:PhotographicSensitivity' => '1600'], Xmp::ISO, '1600',
            ],
            'focal length' => [['exif:FocalLength' => '17/4'], Xmp::FOCAL_LENGTH, '4.25'],
            'focal length, negative' => [['exif:FocalLength' => '-5'], Xmp::FOCAL_LENGTH, null],
            'projection type' => [['GPano:ProjectionType' => 'Equirectangular'], Xmp::PROJECTIONTYPE, 'equirectangular'],
            'panorama viewer' => [['GPano:UsePanoramaViewer' => 'False'], Xmp::USEPANORAMAVIEWER, false],
            'panorama width' => [['GPano:FullPanoWidthPixels' => '8000'], Xmp::FULLPANOWIDTHPIXELS, 8000],
            'panorama height, invalid' => [['GPano:FullPanoHeightPixels' => 'wide'], Xmp::FULLPANOHEIGHTPIXELS, null],
            'cropped area' => [['GPano:CroppedAreaLeftPixels' => '10'], Xmp::CROPPEDAREALEFTPIXELS, 10],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     */
    #[Group('xmp')]
    #[DataProvider('fields')]
    public function testField(array $properties, string $field, mixed $expected): void
    {
        $data = $this->mapper->mapRawData($properties);

        $this->assertSame($expected, $data[$field] ?? null);
    }

    /**
     * @return array<string, array{array<string, mixed>, string|null}>
     */
    public static function dates(): array
    {
        return [
            'full, with zone' => [['exif:DateTimeOriginal' => '2011-08-17T16:39:37+08:00'], '2011-08-17T16:39:37+08:00'],
            'utc' => [['exif:DateTimeOriginal' => '2011-08-17T16:39:37Z'], '2011-08-17T16:39:37+00:00'],
            'no zone' => [['exif:DateTimeOriginal' => '2011-08-17T16:39:37'], '2011-08-17T16:39:37+02:00'],
            'minutes' => [['exif:DateTimeOriginal' => '2011-08-17T16:39'], '2011-08-17T16:39:00+02:00'],
            'day' => [['photoshop:DateCreated' => '2004-02-10'], '2004-02-10T00:00:00+01:00'],
            'month' => [['photoshop:DateCreated' => '2004-02'], '2004-02-01T00:00:00+01:00'],
            'year' => [['photoshop:DateCreated' => '2004'], '2004-01-01T00:00:00+01:00'],
            'exif format' => [['exif:DateTimeOriginal' => '2011:08:17 16:39:37'], '2011-08-17T16:39:37+02:00'],
            'invalid day' => [['exif:DateTimeOriginal' => '2011-02-30'], null],
            'zero' => [['exif:DateTimeOriginal' => '0000-00-00T00:00:00'], null],
            'garbage' => [['exif:DateTimeOriginal' => 'yesterday'], null],
            'priority' => [
                [
                    'xmp:CreateDate' => '2003-01-01',
                    'photoshop:DateCreated' => '2002-01-01',
                    'exif:DateTimeOriginal' => '2001-01-01',
                ],
                '2001-01-01T00:00:00+01:00',
            ],
            'invalid falls back' => [
                ['exif:DateTimeOriginal' => 'never', 'xmp:CreateDate' => '2003-01-01'],
                '2003-01-01T00:00:00+01:00',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     */
    #[Group('xmp')]
    #[DataProvider('dates')]
    public function testCreationDate(array $properties, ?string $expected): void
    {
        $date = $this->mapper->mapRawData($properties)[Xmp::CREATION_DATE] ?? null;

        $this->assertSame($expected, $date?->format('c'));
    }

    #[Group('xmp')]
    public function testGpsNeedsBothCoordinates(): void
    {
        $data = $this->mapper->mapRawData(['exif:GPSLatitude' => '10,30N']);

        $this->assertArrayNotHasKey(Xmp::GPS, $data);
    }

    #[Group('xmp')]
    public function testUnknownPropertiesAreIgnored(): void
    {
        $this->assertSame([], $this->mapper->mapRawData(['crs:Exposure2012' => '+0.47', 'acme:Score' => '7']));
    }
}
