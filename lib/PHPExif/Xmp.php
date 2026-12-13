<?php

namespace PHPExif;

use DateTime;
use PHPExif\Hydrator\CastsFields;
use PHPExif\Xmp\LightroomEdit;

/**
 * XMP metadata of a file: the packet embedded in it and, if the reader was
 * asked to, its sidecar (`photo.jpg.xmp` or `photo.xmp`).
 *
 * Fields that also exist in {@see Exif} have the same name and type, so the
 * reader can fill the gaps of the EXIF data with them ({@see EXIF_FIELDS}).
 * The XMP-only fields are the rating, the colour label and the hierarchical
 * keywords; the Lightroom (Camera Raw) develop settings are in
 * {@see $lightroomEdit}, and every property in {@see $rawData}.
 *
 * A field is null when the XMP does not have it.
 *
 * @category    PHPExif
 * @package     Xmp
 *
 * @phpstan-import-type XmpValue from \PHPExif\Xmp\XmpParser
 */
final readonly class Xmp
{
    use CastsFields;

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
     * Every field: the constants above, which are the names of the properties.
     *
     * @var list<string>
     */
    public const FIELDS = [
        ...self::EXIF_FIELDS,
        self::HIERARCHICAL_KEYWORDS,
        self::LABEL,
        self::RATING,
    ];

    /**
     * The Lightroom / Camera Raw develop settings (crs namespace), null if the XMP holds none
     */
    public ?LightroomEdit $lightroomEdit;

    /**
     * Pass the fields as named arguments; {@see fromArray()} takes them as an array.
     *
     * @param list<string>|null $keywords
     * @param list<string>|null $hierarchicalKeywords
     * @param array<string, XmpValue> $rawData
     */
    public function __construct(
        /** dc:title */
        public ?string $title = null,
        /** dc:description */
        public ?string $description = null,
        /** dc:subject */
        public ?array $keywords = null,
        /** lr:hierarchicalSubject, levels separated by "|": "Places|France|Paris" */
        public ?array $hierarchicalKeywords = null,
        /** dc:creator, comma-separated */
        public ?string $author = null,
        /** dc:rights */
        public ?string $copyright = null,
        /** xmp:Rating: 1 to 5 stars, 0 for unrated, -1 for rejected */
        public ?int $rating = null,
        /** xmp:Label, the colour label, e.g. "Red" */
        public ?string $label = null,
        /** photoshop:Headline */
        public ?string $headline = null,
        /** photoshop:Credit */
        public ?string $credit = null,
        /** photoshop:Source */
        public ?string $source = null,
        /** photoshop:AuthorsPosition, the job title of the creator */
        public ?string $jobTitle = null,
        /** photoshop:City */
        public ?string $city = null,
        /** photoshop:State, the state or province */
        public ?string $state = null,
        /** photoshop:Country */
        public ?string $country = null,
        /** Iptc4xmpCore:Location */
        public ?string $sublocation = null,
        /** exif:DateTimeOriginal, else photoshop:DateCreated, else xmp:CreateDate */
        public ?DateTime $creationDate = null,
        /** exif:GPSLatitude, in signed decimal degrees */
        public ?float $latitude = null,
        /** exif:GPSLongitude, in signed decimal degrees */
        public ?float $longitude = null,
        /** exif:GPSAltitude, in meters, negative below sea level */
        public ?float $altitude = null,
        /** "latitude,longitude" */
        public ?string $gps = null,
        /** tiff:Make */
        public ?string $make = null,
        /** tiff:Model */
        public ?string $camera = null,
        /** aux:Lens, else exifEX:LensModel */
        public ?string $lens = null,
        /** tiff:Software, else xmp:CreatorTool */
        public ?string $software = null,
        /** exif:FNumber, e.g. "f/3.5" */
        public ?string $aperture = null,
        /** exif:ExposureTime, e.g. "1/2000" */
        public ?string $exposure = null,
        /** exif:ISOSpeedRatings, else exifEX:PhotographicSensitivity */
        public ?string $iso = null,
        /** exif:FocalLength, in millimeters */
        public ?string $focalLength = null,
        /** GPano:ProjectionType, lower-cased */
        public ?string $projectionType = null,
        /** GPano:UsePanoramaViewer */
        public ?bool $usePanoramaViewer = null,
        /** GPano:FullPanoWidthPixels */
        public ?int $fullPanoWidthPixels = null,
        /** GPano:FullPanoHeightPixels */
        public ?int $fullPanoHeightPixels = null,
        /** GPano:CroppedAreaLeftPixels, left edge of the image in the full panorama */
        public ?int $croppedAreaLeftPixels = null,
        /** GPano:CroppedAreaTopPixels, top edge of the image in the full panorama */
        public ?int $croppedAreaTopPixels = null,
        /** GPano:CroppedAreaImageWidthPixels, width of the image in the full panorama */
        public ?int $croppedAreaImageWidthPixels = null,
        /** GPano:CroppedAreaImageHeightPixels, height of the image in the full panorama */
        public ?int $croppedAreaImageHeightPixels = null,
        /**
         * Every XMP property, keyed by qualified name ("dc:title").
         *
         * A simple value is a string; an rdf:Bag or rdf:Seq a list; a language
         * alternative an array keyed by language ("x-default"); a structure an
         * array keyed by qualified field name. See {@see \PHPExif\Xmp\XmpParser}.
         */
        public array $rawData = [],
    ) {
        $this->lightroomEdit = LightroomEdit::fromXmpProperties($rawData);
    }

    /**
     * Builds the metadata from data keyed by field (the constants of this
     * class), as {@see \PHPExif\Mapper\Xmp} maps it. Values that are
     * missing, empty or of another type than their field are left out, and
     * so are keys that are not fields.
     *
     * @param array<array-key, mixed> $data
     * @param array<string, XmpValue> $rawData
     */
    public static function fromArray(array $data, array $rawData = []): self
    {
        return new self(
            title: self::asString($data, self::TITLE),
            description: self::asString($data, self::DESCRIPTION),
            keywords: self::asList($data, self::KEYWORDS),
            hierarchicalKeywords: self::asList($data, self::HIERARCHICAL_KEYWORDS),
            author: self::asString($data, self::AUTHOR),
            copyright: self::asString($data, self::COPYRIGHT),
            rating: self::asInt($data, self::RATING),
            label: self::asString($data, self::LABEL),
            headline: self::asString($data, self::HEADLINE),
            credit: self::asString($data, self::CREDIT),
            source: self::asString($data, self::SOURCE),
            jobTitle: self::asString($data, self::JOB_TITLE),
            city: self::asString($data, self::CITY),
            state: self::asString($data, self::STATE),
            country: self::asString($data, self::COUNTRY),
            sublocation: self::asString($data, self::SUBLOCATION),
            creationDate: self::asDate($data, self::CREATION_DATE),
            latitude: self::asFloat($data, self::LATITUDE),
            longitude: self::asFloat($data, self::LONGITUDE),
            altitude: self::asFloat($data, self::ALTITUDE),
            gps: self::asString($data, self::GPS),
            make: self::asString($data, self::MAKE),
            camera: self::asString($data, self::CAMERA),
            lens: self::asString($data, self::LENS),
            software: self::asString($data, self::SOFTWARE),
            aperture: self::asString($data, self::APERTURE),
            exposure: self::asString($data, self::EXPOSURE),
            iso: self::asString($data, self::ISO),
            focalLength: self::asString($data, self::FOCAL_LENGTH),
            projectionType: self::asString($data, self::PROJECTIONTYPE),
            usePanoramaViewer: self::asBool($data, self::USEPANORAMAVIEWER),
            fullPanoWidthPixels: self::asInt($data, self::FULLPANOWIDTHPIXELS),
            fullPanoHeightPixels: self::asInt($data, self::FULLPANOHEIGHTPIXELS),
            croppedAreaLeftPixels: self::asInt($data, self::CROPPEDAREALEFTPIXELS),
            croppedAreaTopPixels: self::asInt($data, self::CROPPEDAREATOPPIXELS),
            croppedAreaImageWidthPixels: self::asInt($data, self::CROPPEDAREAIMAGEWIDTHPIXELS),
            croppedAreaImageHeightPixels: self::asInt($data, self::CROPPEDAREAIMAGEHEIGHTPIXELS),
            rawData: $rawData,
        );
    }

    /**
     * Returns the fields that have a value, keyed by field. Neither the raw
     * data nor the Lightroom edit are included.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $fields = [];
        foreach (self::FIELDS as $field) {
            $value = $this->{$field};
            if ($value !== null) {
                $fields[$field] = $value;
            }
        }

        return $fields;
    }
}
