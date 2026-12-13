<?php

use PHPExif\Adapter\ImageMagick;
use PHPExif\Exif;
use PHPUnit\Framework\Attributes\Group;

class ImageMagickTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var ImageMagick
     */
    protected ImageMagick $adapter;

    public function setUp(): void
    {
        $this->adapter = new ImageMagick();
    }

    #[Group('ImageMagick')]
    public function testGetExifFromFile()
    {
        $file = PHPEXIF_TEST_ROOT . '/files/morning_glory_pool_500.jpg';
        $result = $this->adapter->getExifFromFile($file);
        $this->assertInstanceOf(Exif::class, $result);
        $this->assertIsArray($result->rawData);
        $this->assertNotEmpty($result->rawData);
    }

    #[Group('ImageMagick')]
    public function testGetEmptyIptcData()
    {
        $result = $this->adapter->getIptcData("");

        $this->assertEquals([], $result);
    }

    /**
     * Reads the XMP-GPano tags of a photo sphere. ExiftoolTest asserts the
     * same values, so both adapters return identical getter values.
     */
    #[Group('ImageMagick')]
    public function testGetPanoramaDataFromFile()
    {
        if (!extension_loaded('imagick')) {
            $this->markTestSkipped('The imagick extension is not available.');
        }
        $file = PHPEXIF_TEST_ROOT . '/files/gpano.jpg';
        $result = $this->adapter->getExifFromFile($file);

        $this->assertSame('equirectangular', $result->projectionType);
        $this->assertSame(true, $result->usePanoramaViewer);
        $this->assertSame(8000, $result->fullPanoWidthPixels);
        $this->assertSame(4000, $result->fullPanoHeightPixels);
        $this->assertSame(1000, $result->croppedAreaLeftPixels);
        $this->assertSame(1000, $result->croppedAreaTopPixels);
        $this->assertSame(6000, $result->croppedAreaImageWidthPixels);
        $this->assertSame(2000, $result->croppedAreaImageHeightPixels);
    }

    /**
     * gpano.jpg carries ExposureCompensation -2/3 EV and manual white balance.
     * The Native, Exiftool and ImageMagick adapter tests assert the same values.
     */
    #[Group('ImageMagick')]
    public function testGetExposureBiasAndWhiteBalanceFromFile()
    {
        if (!extension_loaded('imagick')) {
            $this->markTestSkipped('The imagick extension is not available.');
        }
        $result = $this->adapter->getExifFromFile(PHPEXIF_TEST_ROOT . '/files/gpano.jpg');

        $this->assertSame(-0.67, $result->exposureBias);
        $this->assertSame(1, $result->whiteBalance);
    }

    /**
     * The colour temperature is only read by the exiftool adapter,
     * even though gpano.jpg carries XMP-crs:ColorTemperature 5500.
     */
    #[Group('ImageMagick')]
    public function testGetWhiteBalanceTemperatureIsNotAvailable()
    {
        if (!extension_loaded('imagick')) {
            $this->markTestSkipped('The imagick extension is not available.');
        }
        $result = $this->adapter->getExifFromFile(PHPEXIF_TEST_ROOT . '/files/gpano.jpg');

        $this->assertNull($result->whiteBalanceTemperature);
    }
}
