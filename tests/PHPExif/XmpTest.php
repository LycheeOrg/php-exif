<?php

use PHPExif\Exif;
use PHPExif\Xmp;
use PHPExif\Xmp\LightroomEdit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class XmpTest extends TestCase
{
    /**
     * @return array<string, array{string, string, mixed}>
     */
    public static function getters(): array
    {
        return [
            'title' => ['getTitle', Xmp::TITLE, 'Title'],
            'description' => ['getDescription', Xmp::DESCRIPTION, 'Text'],
            'keywords' => ['getKeywords', Xmp::KEYWORDS, ['a', 'b']],
            'hierarchical keywords' => ['getHierarchicalKeywords', Xmp::HIERARCHICAL_KEYWORDS, ['a|b']],
            'author' => ['getAuthor', Xmp::AUTHOR, 'Jane'],
            'copyright' => ['getCopyright', Xmp::COPYRIGHT, '© Jane'],
            'rating' => ['getRating', Xmp::RATING, 4],
            'label' => ['getLabel', Xmp::LABEL, 'Red'],
            'headline' => ['getHeadline', Xmp::HEADLINE, 'News'],
            'credit' => ['getCredit', Xmp::CREDIT, 'Agency'],
            'source' => ['getSource', Xmp::SOURCE, 'Source'],
            'job title' => ['getJobtitle', Xmp::JOB_TITLE, 'Staff'],
            'city' => ['getCity', Xmp::CITY, 'Paris'],
            'state' => ['getState', Xmp::STATE, 'IDF'],
            'country' => ['getCountry', Xmp::COUNTRY, 'France'],
            'sublocation' => ['getSublocation', Xmp::SUBLOCATION, 'Louvre'],
            'creation date' => ['getCreationDate', Xmp::CREATION_DATE, new DateTime('2020-01-01')],
            'latitude' => ['getLatitude', Xmp::LATITUDE, 48.86],
            'longitude' => ['getLongitude', Xmp::LONGITUDE, 2.33],
            'altitude' => ['getAltitude', Xmp::ALTITUDE, 35.0],
            'gps' => ['getGPS', Xmp::GPS, '48.86,2.33'],
            'make' => ['getMake', Xmp::MAKE, 'Canon'],
            'camera' => ['getCamera', Xmp::CAMERA, 'EOS R5'],
            'lens' => ['getLens', Xmp::LENS, 'RF 50mm'],
            'software' => ['getSoftware', Xmp::SOFTWARE, 'Lightroom'],
            'aperture' => ['getAperture', Xmp::APERTURE, 'f/2.8'],
            'exposure' => ['getExposure', Xmp::EXPOSURE, '1/250'],
            'iso' => ['getIso', Xmp::ISO, '400'],
            'focal length' => ['getFocalLength', Xmp::FOCAL_LENGTH, '50'],
            'projection type' => ['getProjectionType', Xmp::PROJECTIONTYPE, 'equirectangular'],
            'full pano width' => ['getFullPanoWidthPixels', Xmp::FULLPANOWIDTHPIXELS, 8000],
            'full pano height' => ['getFullPanoHeightPixels', Xmp::FULLPANOHEIGHTPIXELS, 4000],
            'cropped area left' => ['getCroppedAreaLeftPixels', Xmp::CROPPEDAREALEFTPIXELS, 10],
            'cropped area top' => ['getCroppedAreaTopPixels', Xmp::CROPPEDAREATOPPIXELS, 20],
            'cropped area width' => ['getCroppedAreaImageWidthPixels', Xmp::CROPPEDAREAIMAGEWIDTHPIXELS, 6000],
            'cropped area height' => ['getCroppedAreaImageHeightPixels', Xmp::CROPPEDAREAIMAGEHEIGHTPIXELS, 2000],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('getters')]
    public function testGetter(string $getter, string $field, mixed $value): void
    {
        $this->assertFalse((new Xmp())->$getter());
        $this->assertSame($value, (new Xmp([$field => $value]))->$getter());
    }

    #[Group('xmp')]
    public function testUsePanoramaViewer(): void
    {
        $this->assertNull((new Xmp())->getUsePanoramaViewer());
        $this->assertFalse((new Xmp([Xmp::USEPANORAMAVIEWER => false]))->getUsePanoramaViewer());
    }

    #[Group('xmp')]
    public function testData(): void
    {
        $xmp = new Xmp([Xmp::TITLE => 'a'], ['dc:title' => ['x-default' => 'a']]);

        $this->assertSame([Xmp::TITLE => 'a'], $xmp->getData());
        $this->assertSame(['dc:title' => ['x-default' => 'a']], $xmp->getRawData());
        $this->assertSame($xmp, $xmp->setData([Xmp::RATING => 3])->setRawData(['xmp:Rating' => '3']));
        $this->assertSame([Xmp::RATING => 3], $xmp->getData());
        $this->assertSame(['xmp:Rating' => '3'], $xmp->getRawData());
    }

    #[Group('xmp')]
    public function testLightroomEdit(): void
    {
        $this->assertFalse((new Xmp([], ['xmp:Rating' => '3']))->getLightroomEdit());

        $edit = (new Xmp([], ['crs:Exposure2012' => '+1.00']))->getLightroomEdit();
        $this->assertInstanceOf(LightroomEdit::class, $edit);
        $this->assertSame(1.0, $edit->getExposure());
    }

    #[Group('xmp')]
    public function testExifFieldsExistInExif(): void
    {
        $exifFields = (new ReflectionClass(Exif::class))->getConstants();
        foreach (Xmp::EXIF_FIELDS as $field) {
            $this->assertContains($field, $exifFields, $field);
            $this->assertTrue(method_exists(Exif::class, 'set' . $field), 'Exif has no setter for ' . $field);
        }
    }
}
