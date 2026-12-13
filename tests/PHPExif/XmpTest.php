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
     * @return array<string, array{string, mixed}>
     */
    public static function fields(): array
    {
        return [
            'title' => [Xmp::TITLE, 'Title'],
            'description' => [Xmp::DESCRIPTION, 'Text'],
            'keywords' => [Xmp::KEYWORDS, ['a', 'b']],
            'hierarchical keywords' => [Xmp::HIERARCHICAL_KEYWORDS, ['a|b']],
            'author' => [Xmp::AUTHOR, 'Jane'],
            'copyright' => [Xmp::COPYRIGHT, '© Jane'],
            'rating' => [Xmp::RATING, 4],
            'label' => [Xmp::LABEL, 'Red'],
            'headline' => [Xmp::HEADLINE, 'News'],
            'credit' => [Xmp::CREDIT, 'Agency'],
            'source' => [Xmp::SOURCE, 'Source'],
            'job title' => [Xmp::JOB_TITLE, 'Staff'],
            'city' => [Xmp::CITY, 'Paris'],
            'state' => [Xmp::STATE, 'IDF'],
            'country' => [Xmp::COUNTRY, 'France'],
            'sublocation' => [Xmp::SUBLOCATION, 'Louvre'],
            'creation date' => [Xmp::CREATION_DATE, new DateTime('2020-01-01')],
            'latitude' => [Xmp::LATITUDE, 48.86],
            'longitude' => [Xmp::LONGITUDE, 2.33],
            'altitude' => [Xmp::ALTITUDE, 35.0],
            'gps' => [Xmp::GPS, '48.86,2.33'],
            'make' => [Xmp::MAKE, 'Canon'],
            'camera' => [Xmp::CAMERA, 'EOS R5'],
            'lens' => [Xmp::LENS, 'RF 50mm'],
            'software' => [Xmp::SOFTWARE, 'Lightroom'],
            'aperture' => [Xmp::APERTURE, 'f/2.8'],
            'exposure' => [Xmp::EXPOSURE, '1/250'],
            'iso' => [Xmp::ISO, '400'],
            'focal length' => [Xmp::FOCAL_LENGTH, '50'],
            'projection type' => [Xmp::PROJECTIONTYPE, 'equirectangular'],
            'use panorama viewer' => [Xmp::USEPANORAMAVIEWER, false],
            'full pano width' => [Xmp::FULLPANOWIDTHPIXELS, 8000],
            'full pano height' => [Xmp::FULLPANOHEIGHTPIXELS, 4000],
            'cropped area left' => [Xmp::CROPPEDAREALEFTPIXELS, 10],
            'cropped area top' => [Xmp::CROPPEDAREATOPPIXELS, 20],
            'cropped area width' => [Xmp::CROPPEDAREAIMAGEWIDTHPIXELS, 6000],
            'cropped area height' => [Xmp::CROPPEDAREAIMAGEHEIGHTPIXELS, 2000],
        ];
    }

    #[Group('xmp')]
    #[DataProvider('fields')]
    public function testField(string $field, mixed $value): void
    {
        $this->assertNull((new Xmp())->{$field});
        $xmp = Xmp::fromArray([$field => $value]);
        $this->assertSame($value, $xmp->{$field});
        $this->assertSame([$field => $value], $xmp->toArray());
    }

    #[Group('xmp')]
    public function testEveryFieldIsCovered(): void
    {
        $this->assertEqualsCanonicalizing(Xmp::FIELDS, array_column(self::fields(), 0));
    }

    #[Group('xmp')]
    public function testFromArrayLeavesOutUnknownKeysAndValuesOfAnotherType(): void
    {
        $xmp = Xmp::fromArray(
            [Xmp::TITLE => '', Xmp::RATING => 'five', Xmp::KEYWORDS => 'single', 'focusDistance' => '3m'],
            ['dc:subject' => ['single']]
        );

        $this->assertSame([Xmp::KEYWORDS => ['single']], $xmp->toArray());
        $this->assertSame(['dc:subject' => ['single']], $xmp->rawData);
    }

    #[Group('xmp')]
    public function testLightroomEdit(): void
    {
        $this->assertNull((new Xmp(rawData: ['xmp:Rating' => '3']))->lightroomEdit);

        $edit = (new Xmp(rawData: ['crs:Exposure2012' => '+1.00']))->lightroomEdit;
        $this->assertInstanceOf(LightroomEdit::class, $edit);
        $this->assertSame(1.0, $edit->exposure);
    }

    #[Group('xmp')]
    public function testExifFieldsExistInExif(): void
    {
        $exif = new ReflectionClass(Exif::class);
        $xmp = new ReflectionClass(Xmp::class);
        foreach (Xmp::EXIF_FIELDS as $field) {
            $this->assertContains($field, Exif::FIELDS, $field);
            $this->assertSame(
                (string) $xmp->getProperty($field)->getType(),
                (string) $exif->getProperty($field)->getType(),
                'Exif and Xmp types differ for ' . $field
            );
        }
    }

    #[Group('xmp')]
    public function testIsReadonly(): void
    {
        $xmp = new Xmp(rating: 3);

        $this->expectException(Error::class);
        $xmp->rating = 5;
    }
}
