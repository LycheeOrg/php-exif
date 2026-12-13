<?php

namespace PHPExif;

use DateTime;
use PHPExif\Xmp\LightroomEdit;

/**
 * XMP metadata of a file: the packet embedded in it and, if the reader was
 * asked to, its sidecar (`photo.jpg.xmp` or `photo.xmp`).
 *
 * Fields that also exist in {@see Exif} use the same keys and types, so the
 * reader can fill the gaps of the EXIF data with them. The XMP-only fields
 * are the rating, the colour label and the hierarchical keywords; the
 * Lightroom (Camera Raw) develop settings are given by
 * {@see getLightroomEdit()}, and every property by {@see getRawData()}.
 *
 * @category    PHPExif
 * @package     Xmp
 *
 * @phpstan-import-type XmpValue from \PHPExif\Xmp\XmpParser
 *
 * Mapped data, keyed by the constants below.
 * @phpstan-type XmpData array{
 *     title?: string,
 *     description?: string,
 *     keywords?: list<string>,
 *     hierarchicalKeywords?: list<string>,
 *     author?: string,
 *     copyright?: string,
 *     rating?: int,
 *     label?: string,
 *     headline?: string,
 *     credit?: string,
 *     source?: string,
 *     jobTitle?: string,
 *     city?: string,
 *     state?: string,
 *     country?: string,
 *     Sublocation?: string,
 *     creationdate?: DateTime,
 *     latitude?: float,
 *     longitude?: float,
 *     altitude?: float,
 *     gps?: string,
 *     make?: string,
 *     camera?: string,
 *     lens?: string,
 *     software?: string,
 *     aperture?: string,
 *     exposure?: string,
 *     iso?: string,
 *     focalLength?: string,
 *     ProjectionType?: string,
 *     UsePanoramaViewer?: bool,
 *     FullPanoWidthPixels?: int,
 *     FullPanoHeightPixels?: int,
 *     CroppedAreaLeftPixels?: int,
 *     CroppedAreaTopPixels?: int,
 *     CroppedAreaImageWidthPixels?: int,
 *     CroppedAreaImageHeightPixels?: int,
 * }
 */
class Xmp
{
    public const ALTITUDE                     = Exif::ALTITUDE;
    public const APERTURE                     = Exif::APERTURE;
    public const AUTHOR                       = Exif::AUTHOR;
    public const CAMERA                       = Exif::CAMERA;
    public const CITY                         = Exif::CITY;
    public const COPYRIGHT                    = Exif::COPYRIGHT;
    public const COUNTRY                      = Exif::COUNTRY;
    public const CREATION_DATE                = Exif::CREATION_DATE;
    public const CREDIT                       = Exif::CREDIT;
    public const CROPPEDAREAIMAGEHEIGHTPIXELS = Exif::CROPPEDAREAIMAGEHEIGHTPIXELS;
    public const CROPPEDAREAIMAGEWIDTHPIXELS  = Exif::CROPPEDAREAIMAGEWIDTHPIXELS;
    public const CROPPEDAREALEFTPIXELS        = Exif::CROPPEDAREALEFTPIXELS;
    public const CROPPEDAREATOPPIXELS         = Exif::CROPPEDAREATOPPIXELS;
    public const DESCRIPTION                  = Exif::DESCRIPTION;
    public const EXPOSURE                     = Exif::EXPOSURE;
    public const FOCAL_LENGTH                 = Exif::FOCAL_LENGTH;
    public const FULLPANOHEIGHTPIXELS         = Exif::FULLPANOHEIGHTPIXELS;
    public const FULLPANOWIDTHPIXELS          = Exif::FULLPANOWIDTHPIXELS;
    public const GPS                          = Exif::GPS;
    public const HEADLINE                     = Exif::HEADLINE;
    public const HIERARCHICAL_KEYWORDS        = 'hierarchicalKeywords';
    public const ISO                          = Exif::ISO;
    public const JOB_TITLE                    = Exif::JOB_TITLE;
    public const KEYWORDS                     = Exif::KEYWORDS;
    public const LABEL                        = 'label';
    public const LATITUDE                     = Exif::LATITUDE;
    public const LENS                         = Exif::LENS;
    public const LONGITUDE                    = Exif::LONGITUDE;
    public const MAKE                         = Exif::MAKE;
    public const PROJECTIONTYPE               = Exif::PROJECTIONTYPE;
    public const RATING                       = 'rating';
    public const SOFTWARE                     = Exif::SOFTWARE;
    public const SOURCE                       = Exif::SOURCE;
    public const STATE                        = Exif::STATE;
    public const SUBLOCATION                  = Exif::SUBLOCATION;
    public const TITLE                        = Exif::TITLE;
    public const USEPANORAMAVIEWER            = Exif::USEPANORAMAVIEWER;

    /**
     * The fields that also exist in {@see Exif}, with the same type.
     *
     * @var list<string>
     */
    public const EXIF_FIELDS = [
        self::ALTITUDE,
        self::APERTURE,
        self::AUTHOR,
        self::CAMERA,
        self::CITY,
        self::COPYRIGHT,
        self::COUNTRY,
        self::CREATION_DATE,
        self::CREDIT,
        self::CROPPEDAREAIMAGEHEIGHTPIXELS,
        self::CROPPEDAREAIMAGEWIDTHPIXELS,
        self::CROPPEDAREALEFTPIXELS,
        self::CROPPEDAREATOPPIXELS,
        self::DESCRIPTION,
        self::EXPOSURE,
        self::FOCAL_LENGTH,
        self::FULLPANOHEIGHTPIXELS,
        self::FULLPANOWIDTHPIXELS,
        self::GPS,
        self::HEADLINE,
        self::ISO,
        self::JOB_TITLE,
        self::KEYWORDS,
        self::LATITUDE,
        self::LENS,
        self::LONGITUDE,
        self::MAKE,
        self::PROJECTIONTYPE,
        self::SOFTWARE,
        self::SOURCE,
        self::STATE,
        self::SUBLOCATION,
        self::TITLE,
        self::USEPANORAMAVIEWER,
    ];

    /**
     * The mapped XMP data
     *
     * @var XmpData
     */
    protected array $data = [];

    /**
     * Every XMP property, keyed by qualified name ("dc:title", "crs:Exposure2012")
     *
     * @var array<string, XmpValue>
     */
    protected array $rawData = [];

    /**
     * @param XmpData                 $data
     * @param array<string, XmpValue> $rawData
     */
    public function __construct(array $data = [], array $rawData = [])
    {
        $this->data = $data;
        $this->rawData = $rawData;
    }

    /**
     * Sets every XMP property, keyed by qualified name
     *
     * @param array<string, XmpValue> $data
     * @return Xmp Current instance for chaining
     */
    public function setRawData(array $data): Xmp
    {
        $this->rawData = $data;

        return $this;
    }

    /**
     * Returns every XMP property, keyed by qualified name ("dc:title").
     *
     * A simple value is a string; an rdf:Bag or rdf:Seq a list; a language
     * alternative an array keyed by language ("x-default"); a structure an
     * array keyed by qualified field name. See {@see \PHPExif\Xmp\XmpParser}.
     *
     * @return array<string, XmpValue>
     */
    public function getRawData(): array
    {
        return $this->rawData;
    }

    /**
     * Sets the mapped XMP data
     *
     * @param XmpData $data
     * @return Xmp Current instance for chaining
     */
    public function setData(array $data): Xmp
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Returns the mapped XMP data
     *
     * @return XmpData
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Returns the Lightroom / Camera Raw develop settings (crs namespace)
     *
     * @return LightroomEdit|false false if the XMP holds none
     */
    public function getLightroomEdit(): LightroomEdit|false
    {
        return LightroomEdit::fromXmpProperties($this->rawData) ?? false;
    }

    /**
     * Returns the title (dc:title)
     */
    public function getTitle(): string|false
    {
        return $this->data[self::TITLE] ?? false;
    }

    /**
     * Returns the description (dc:description)
     */
    public function getDescription(): string|false
    {
        return $this->data[self::DESCRIPTION] ?? false;
    }

    /**
     * Returns the keywords (dc:subject)
     *
     * @return list<string>|false
     */
    public function getKeywords(): array|false
    {
        return $this->data[self::KEYWORDS] ?? false;
    }

    /**
     * Returns the hierarchical keywords (lr:hierarchicalSubject), levels
     * separated by "|": "Places|France|Paris"
     *
     * @return list<string>|false
     */
    public function getHierarchicalKeywords(): array|false
    {
        return $this->data[self::HIERARCHICAL_KEYWORDS] ?? false;
    }

    /**
     * Returns the creators (dc:creator), comma-separated
     */
    public function getAuthor(): string|false
    {
        return $this->data[self::AUTHOR] ?? false;
    }

    /**
     * Returns the copyright notice (dc:rights)
     */
    public function getCopyright(): string|false
    {
        return $this->data[self::COPYRIGHT] ?? false;
    }

    /**
     * Returns the rating (xmp:Rating): 1 to 5 stars, 0 for unrated, -1 for rejected
     */
    public function getRating(): int|false
    {
        return $this->data[self::RATING] ?? false;
    }

    /**
     * Returns the colour label (xmp:Label), e.g. "Red"
     */
    public function getLabel(): string|false
    {
        return $this->data[self::LABEL] ?? false;
    }

    /**
     * Returns the headline (photoshop:Headline)
     */
    public function getHeadline(): string|false
    {
        return $this->data[self::HEADLINE] ?? false;
    }

    /**
     * Returns the credit line (photoshop:Credit)
     */
    public function getCredit(): string|false
    {
        return $this->data[self::CREDIT] ?? false;
    }

    /**
     * Returns the source (photoshop:Source)
     */
    public function getSource(): string|false
    {
        return $this->data[self::SOURCE] ?? false;
    }

    /**
     * Returns the job title of the creator (photoshop:AuthorsPosition)
     */
    public function getJobtitle(): string|false
    {
        return $this->data[self::JOB_TITLE] ?? false;
    }

    /**
     * Returns the city (photoshop:City)
     */
    public function getCity(): string|false
    {
        return $this->data[self::CITY] ?? false;
    }

    /**
     * Returns the state or province (photoshop:State)
     */
    public function getState(): string|false
    {
        return $this->data[self::STATE] ?? false;
    }

    /**
     * Returns the country (photoshop:Country)
     */
    public function getCountry(): string|false
    {
        return $this->data[self::COUNTRY] ?? false;
    }

    /**
     * Returns the sublocation (Iptc4xmpCore:Location)
     */
    public function getSublocation(): string|false
    {
        return $this->data[self::SUBLOCATION] ?? false;
    }

    /**
     * Returns the date the photo was taken: exif:DateTimeOriginal,
     * else photoshop:DateCreated, else xmp:CreateDate
     */
    public function getCreationDate(): DateTime|false
    {
        return $this->data[self::CREATION_DATE] ?? false;
    }

    /**
     * Returns the latitude in signed decimal degrees (exif:GPSLatitude)
     */
    public function getLatitude(): float|false
    {
        return $this->data[self::LATITUDE] ?? false;
    }

    /**
     * Returns the longitude in signed decimal degrees (exif:GPSLongitude)
     */
    public function getLongitude(): float|false
    {
        return $this->data[self::LONGITUDE] ?? false;
    }

    /**
     * Returns the altitude in meters, negative below sea level (exif:GPSAltitude)
     */
    public function getAltitude(): float|false
    {
        return $this->data[self::ALTITUDE] ?? false;
    }

    /**
     * Returns the GPS coordinates as "latitude,longitude"
     */
    public function getGPS(): string|false
    {
        return $this->data[self::GPS] ?? false;
    }

    /**
     * Returns the camera make (tiff:Make)
     */
    public function getMake(): string|false
    {
        return $this->data[self::MAKE] ?? false;
    }

    /**
     * Returns the camera model (tiff:Model)
     */
    public function getCamera(): string|false
    {
        return $this->data[self::CAMERA] ?? false;
    }

    /**
     * Returns the lens (aux:Lens, else exifEX:LensModel)
     */
    public function getLens(): string|false
    {
        return $this->data[self::LENS] ?? false;
    }

    /**
     * Returns the software (tiff:Software, else xmp:CreatorTool)
     */
    public function getSoftware(): string|false
    {
        return $this->data[self::SOFTWARE] ?? false;
    }

    /**
     * Returns the aperture, e.g. "f/3.5" (exif:FNumber)
     */
    public function getAperture(): string|false
    {
        return $this->data[self::APERTURE] ?? false;
    }

    /**
     * Returns the exposure time, e.g. "1/2000" (exif:ExposureTime)
     */
    public function getExposure(): string|false
    {
        return $this->data[self::EXPOSURE] ?? false;
    }

    /**
     * Returns the ISO speed (exif:ISOSpeedRatings, else exifEX:PhotographicSensitivity)
     */
    public function getIso(): string|false
    {
        return $this->data[self::ISO] ?? false;
    }

    /**
     * Returns the focal length in millimeters (exif:FocalLength)
     */
    public function getFocalLength(): string|false
    {
        return $this->data[self::FOCAL_LENGTH] ?? false;
    }

    /**
     * Returns the panorama projection type, lower-cased (GPano:ProjectionType)
     */
    public function getProjectionType(): string|false
    {
        return $this->data[self::PROJECTIONTYPE] ?? false;
    }

    /**
     * Returns whether the photo should be shown in a panorama viewer (GPano:UsePanoramaViewer)
     */
    public function getUsePanoramaViewer(): bool|null
    {
        return $this->data[self::USEPANORAMAVIEWER] ?? null;
    }

    /**
     * Returns the width of the full panorama in pixels (GPano:FullPanoWidthPixels)
     */
    public function getFullPanoWidthPixels(): int|false
    {
        return $this->data[self::FULLPANOWIDTHPIXELS] ?? false;
    }

    /**
     * Returns the height of the full panorama in pixels (GPano:FullPanoHeightPixels)
     */
    public function getFullPanoHeightPixels(): int|false
    {
        return $this->data[self::FULLPANOHEIGHTPIXELS] ?? false;
    }

    /**
     * Returns the left edge of the image in the full panorama, in pixels (GPano:CroppedAreaLeftPixels)
     */
    public function getCroppedAreaLeftPixels(): int|false
    {
        return $this->data[self::CROPPEDAREALEFTPIXELS] ?? false;
    }

    /**
     * Returns the top edge of the image in the full panorama, in pixels (GPano:CroppedAreaTopPixels)
     */
    public function getCroppedAreaTopPixels(): int|false
    {
        return $this->data[self::CROPPEDAREATOPPIXELS] ?? false;
    }

    /**
     * Returns the width of the image in the full panorama, in pixels (GPano:CroppedAreaImageWidthPixels)
     */
    public function getCroppedAreaImageWidthPixels(): int|false
    {
        return $this->data[self::CROPPEDAREAIMAGEWIDTHPIXELS] ?? false;
    }

    /**
     * Returns the height of the image in the full panorama, in pixels (GPano:CroppedAreaImageHeightPixels)
     */
    public function getCroppedAreaImageHeightPixels(): int|false
    {
        return $this->data[self::CROPPEDAREAIMAGEHEIGHTPIXELS] ?? false;
    }
}
