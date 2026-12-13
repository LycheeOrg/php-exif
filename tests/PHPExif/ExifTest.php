<?php

use PHPExif\Exif;
use PHPExif\Xmp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

class ExifTest extends \PHPUnit\Framework\TestCase
{
    #[Group('exif')]
    public function testFieldsAreTheProperties()
    {
        $properties = array_map(
            static fn (ReflectionProperty $property): string => $property->getName(),
            (new ReflectionClass(Exif::class))->getProperties()
        );
        $properties = array_values(array_diff($properties, ['rawData', 'xmp']));

        sort($properties);
        $fields = Exif::FIELDS;
        sort($fields);
        $this->assertSame($properties, $fields);
    }

    #[Group('exif')]
    public function testConstantsAreTheFields()
    {
        $constants = (new ReflectionClass(Exif::class))->getConstants();
        unset($constants['FIELDS']);

        $this->assertEqualsCanonicalizing(Exif::FIELDS, array_values($constants));
    }

    #[Group('exif')]
    public function testEmpty()
    {
        $exif = new Exif();

        foreach (Exif::FIELDS as $field) {
            $this->assertNull($exif->{$field}, $field);
        }
        $this->assertSame([], $exif->toArray());
        $this->assertSame([], $exif->rawData);
        $this->assertNull($exif->xmp);
        $this->assertNull($exif->exposureSeconds());
    }

    #[Group('exif')]
    public function testIsReadonly()
    {
        $exif = new Exif(title: 'Morning Glory Pool');

        $this->expectException(Error::class);
        $exif->title = 'Other';
    }

    /**
     * A value of each type, as mapped, and as it is stored.
     *
     * @return array<string, array{string, mixed, mixed}>
     */
    public static function providerFields()
    {
        $date = new DateTime('2011-06-07 20:01:50');

        return array(
            'string' => array(Exif::TITLE, 'Morning Glory Pool', 'Morning Glory Pool'),
            'string from an int' => array(Exif::WIDTH, 500, '500'),
            'string from a float' => array(Exif::FOCAL_LENGTH, 18.5, '18.5'),
            'int' => array(Exif::FILESIZE, 27852365, 27852365),
            'int from a numeric string' => array(Exif::FILESIZE, '27852365', 27852365),
            'float' => array(Exif::EXPOSURE_BIAS, -0.67, -0.67),
            'float from a numeric string' => array(Exif::ALTITUDE, '8848', 8848.0),
            'float from an int' => array(Exif::LATITUDE, 40, 40.0),
            'bool' => array(Exif::USEPANORAMAVIEWER, false, false),
            'date' => array(Exif::CREATION_DATE, $date, $date),
            'keywords' => array(Exif::KEYWORDS, array('18-200', 'D90', 'USA'), array('18-200', 'D90', 'USA')),
            'single keyword' => array(Exif::KEYWORDS, 'Yellowstone', array('Yellowstone')),
            'numeric keyword' => array(Exif::KEYWORDS, array('a', 2020, null, array('b')), array('a', '2020')),
            'software is trimmed' => array(Exif::SOFTWARE, " Adobe Photoshop Lightroom \n", 'Adobe Photoshop Lightroom'),
        );
    }

    #[Group('exif')]
    #[DataProvider('providerFields')]
    public function testFromArray(string $field, mixed $value, mixed $expected)
    {
        $exif = Exif::fromArray(array($field => $value));

        $this->assertSame($expected, $exif->{$field});
        $this->assertSame(array($field => $expected), $exif->toArray());
    }

    /**
     * Values that a field cannot hold: they are left out.
     *
     * @return array<string, array{string, mixed}>
     */
    public static function providerValuesLeftOut()
    {
        return array(
            'null' => array(Exif::TITLE, null),
            'empty string' => array(Exif::TITLE, ''),
            'array for a string' => array(Exif::TITLE, array('a')),
            'bool for a string' => array(Exif::TITLE, true),
            'text for an int' => array(Exif::FILESIZE, 'big'),
            'text for a float' => array(Exif::LATITUDE, 'north'),
            'int for a bool' => array(Exif::USEPANORAMAVIEWER, 1),
            'string for a date' => array(Exif::CREATION_DATE, '2011-06-07'),
            'no keyword' => array(Exif::KEYWORDS, array()),
            'blank software' => array(Exif::SOFTWARE, '   '),
        );
    }

    #[Group('exif')]
    #[DataProvider('providerValuesLeftOut')]
    public function testFromArrayLeavesOutValuesOfAnotherType(string $field, mixed $value)
    {
        $exif = Exif::fromArray(array($field => $value));

        $this->assertNull($exif->{$field});
        $this->assertSame(array(), $exif->toArray());
    }

    #[Group('exif')]
    public function testFromArrayIgnoresUnknownKeys()
    {
        $exif = Exif::fromArray(array(Exif::TITLE => 'Title', 'rating' => 3, 'rawData' => array('foo'), 0 => 'bar'));

        $this->assertSame(array(Exif::TITLE => 'Title'), $exif->toArray());
        $this->assertSame(array(), $exif->rawData);
    }

    #[Group('exif')]
    public function testFromArrayKeepsRawDataAndXmp()
    {
        $xmp = new Xmp(rating: 3);
        $exif = Exif::fromArray(array(Exif::TITLE => 'Title'), array('Title' => 'Title'), $xmp);

        $this->assertSame(array('Title' => 'Title'), $exif->rawData);
        $this->assertSame($xmp, $exif->xmp);
    }

    #[Group('exif')]
    public function testEveryFieldRoundTrips()
    {
        $values = array(
            'string' => 'foo',
            'int' => 1234,
            'float' => 1.2345,
            'bool' => false,
            'array' => array('foo'),
            DateTime::class => new DateTime(),
        );
        $data = array();
        foreach ((new ReflectionClass(Exif::class))->getConstructor()->getParameters() as $parameter) {
            if (in_array($parameter->getName(), Exif::FIELDS, true)) {
                $data[$parameter->getName()] = $values[$parameter->getType()->getName()];
            }
        }

        $exif = Exif::fromArray($data);
        $array = $exif->toArray();

        $this->assertCount(count(Exif::FIELDS), $data);
        // toArray() lists the fields in the order of FIELDS
        $this->assertSame(Exif::FIELDS, array_keys($array));
        ksort($data);
        ksort($array);
        $this->assertSame($data, $array);
        foreach ($data as $field => $value) {
            $this->assertSame($value, $exif->{$field}, $field);
        }
    }

    #[Group('exif')]
    public function testWith()
    {
        $xmp = new Xmp(rating: 3);
        $exif = Exif::fromArray(array(Exif::TITLE => 'Title', Exif::ISO => '200'), array('ISO' => 200), $xmp);

        $changed = $exif->with(array(Exif::ISO => 400, Exif::KEYWORDS => 'Yellowstone', Exif::TITLE => null));

        $this->assertNotSame($exif, $changed);
        $this->assertSame(array(Exif::ISO => '400', Exif::KEYWORDS => array('Yellowstone')), $changed->toArray());
        $this->assertSame(array('ISO' => 200), $changed->rawData);
        $this->assertSame($xmp, $changed->xmp);
        // The original is left as it was.
        $this->assertSame(array(Exif::ISO => '200', Exif::TITLE => 'Title'), $exif->toArray());
    }

    #[Group('exif')]
    public function testWithRejectsUnknownFields()
    {
        try {
            (new Exif())->with(array('titel' => 'Title', 'xmp' => null));
            $this->fail('No exception for unknown fields');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Not an Exif field: titel, xmp', $exception->getMessage());
        }
    }

    #[Group('exif')]
    public function testWithXmp()
    {
        $xmp = new Xmp(rating: 3);
        $exif = Exif::fromArray(array(Exif::TITLE => 'Title'), array('Title' => 'Title'));

        $changed = $exif->withXmp($xmp);

        $this->assertSame($xmp, $changed->xmp);
        $this->assertSame(array(Exif::TITLE => 'Title'), $changed->toArray());
        $this->assertSame(array('Title' => 'Title'), $changed->rawData);
        $this->assertNull($exif->xmp);
        $this->assertNull($changed->withXmp(null)->xmp);
    }

    /**
     * @return array<string, array{string, float|null}>
     */
    public static function providerExposureSeconds()
    {
        return array(
            'fraction' => array('1/300', 1 / 300),
            'decimal' => array('0.0025', 0.0025),
            'seconds' => array('2', 2.0),
            'decimal fraction' => array('10/2.5', 4.0),
            'zero denominator' => array('1/0', null),
            'text' => array('fast', null),
            'text fraction' => array('a/b', null),
        );
    }

    #[Group('exif')]
    #[DataProvider('providerExposureSeconds')]
    public function testExposureSeconds(string $exposure, ?float $expected)
    {
        $this->assertSame($expected, (new Exif(exposure: $exposure))->exposureSeconds());
    }

    /**
     * Test that the values returned by different adapters are equal
     */
    #[Group('consistency')]
    public function testAdapterConsistency()
    {
        $testfiles = array(
            PHPEXIF_TEST_ROOT . '/files/morning_glory_pool_500.jpg',
            PHPEXIF_TEST_ROOT . '/files/dsc_5794.jpg',
            PHPEXIF_TEST_ROOT . '/files/dsc_0003.jpg',
            PHPEXIF_TEST_ROOT . '/files/mongolia.jpeg',
            PHPEXIF_TEST_ROOT . '/files/utf8.jpg',
        );

        $adapter_exiftool = new \PHPExif\Adapter\Exiftool();
        $adapter_imagemagick = new \PHPExif\Adapter\ImageMagick();
        $adapter_native = new \PHPExif\Adapter\Native();

        // Fields some adapters do not read, or read from other tags:
        // only exiftool reads the colour temperature (maker notes), and the
        // focus distance comes from different tags for native and exiftool.
        $skipped = array(Exif::COLORSPACE, Exif::WHITE_BALANCE_TEMPERATURE, Exif::FOCUS_DISTANCE);

        foreach ($testfiles as $file) {
            $result_native = $adapter_native->getExifFromFile($file)->toArray();
            $result_exiftool = $adapter_exiftool->getExifFromFile($file)->toArray();
            $result_imagemagick = $adapter_imagemagick->getExifFromFile($file)->toArray();

            foreach (Exif::FIELDS as $field) {
                if (
                    in_array($field, $skipped, true) ||
                    ($field === Exif::LENS && $file === PHPEXIF_TEST_ROOT . '/files/dsc_5794.jpg') ||
                    ($file === PHPEXIF_TEST_ROOT . '/files/mongolia.jpeg' && in_array($field, array(Exif::KEYWORDS, Exif::LENS), true)) ||
                    ($file === PHPEXIF_TEST_ROOT . '/files/utf8.jpg' && in_array($field, array(Exif::AUTHOR, Exif::DESCRIPTION), true))
                ) {
                    continue;
                }
                $native = $result_native[$field] ?? null;
                $exiftool = $result_exiftool[$field] ?? null;
                $imagemagick = $result_imagemagick[$field] ?? null;
                $this->assertEquals(
                    $native,
                    $exiftool,
                    'Adapter difference detected native/exiftool in field "' . $field . '" on image "' . basename($file) . '"'
                );

                if (basename($file) === 'dsc_0003.jpg'
                    && in_array($field, array(Exif::GPS, Exif::LONGITUDE, Exif::LATITUDE), true)
                    && in_array($native, array('1,1', 1.0), true)
                    && in_array($imagemagick, array('1.017917240991,1.075044832787', 1.017917240991, 1.075044832787), true)) {
                    // Skip that test...
                    // Something is going wrong here, no clue what.
                    // Suspect it is on php-imagick side.
                    continue;
                }
                $this->assertEquals(
                    $native,
                    $imagemagick,
                    'Adapter difference detected native/imagemagick in field "' . $field . '" on image "' . basename($file) . '"'
                );
            }
        }

        // Native adapter does not support PNG files so we can't use it in
        // this case.
        $testfiles = array(
            PHPEXIF_TEST_ROOT . '/files/1945c1.png'
        );

        foreach ($testfiles as $file) {
            $result_exiftool = $adapter_exiftool->getExifFromFile($file)->toArray();
            $result_imagemagick = $adapter_imagemagick->getExifFromFile($file)->toArray();

            foreach (Exif::FIELDS as $field) {
                if (in_array($field, $skipped, true)) {
                    continue;
                }
                $this->assertEquals(
                    $result_exiftool[$field] ?? null,
                    $result_imagemagick[$field] ?? null,
                    'Adapter difference detected exiftool/imagemagick in field "' . $field . '" on image "' . basename($file) . '"'
                );
            }
        }

        // Test for .avif type image for Native adapter
        $file = PHPEXIF_TEST_ROOT . '/files/fox.profile0.10bpc.yuv420.avif';
        $result_native = $adapter_native->getExifFromFile($file);

        $this->assertEquals(basename($file), $result_native->fileName);
        $this->assertEquals('image/avif', $result_native->mimeType);
        $this->assertIsNumeric($result_native->width);
    }
}
