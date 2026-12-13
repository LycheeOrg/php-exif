<?php

namespace PHPExif;

use DateTime;
use PHPExif\Hydrator\CastsFields;

/**
 * The metadata of an image or video, as read by {@see \PHPExif\Reader\Reader}.
 *
 * A field is null when the file does not have it. Build one with
 * {@see fromArray()} from data keyed by the constants below (which are the
 * names of the properties), and derive a changed copy with {@see with()}.
 *
 * @category    PHPExif
 * @package     Exif
 */
final readonly class Exif
{
    use CastsFields;

    public const ALTITUDE                     = 'altitude';
    public const APERTURE                     = 'aperture';
    public const AUTHOR                       = 'author';
    public const CAMERA                       = 'camera';
    public const CAPTION                      = 'caption';
    public const CITY                         = 'city';
    public const COLORSPACE                   = 'colorSpace';
    public const CONTENTIDENTIFIER            = 'contentIdentifier';
    public const COPYRIGHT                    = 'copyright';
    public const COUNTRY                      = 'country';
    public const CREATION_DATE                = 'creationDate';
    public const CREDIT                       = 'credit';
    public const CROPPEDAREAIMAGEHEIGHTPIXELS = 'croppedAreaImageHeightPixels';
    public const CROPPEDAREAIMAGEWIDTHPIXELS  = 'croppedAreaImageWidthPixels';
    public const CROPPEDAREALEFTPIXELS        = 'croppedAreaLeftPixels';
    public const CROPPEDAREATOPPIXELS         = 'croppedAreaTopPixels';
    public const DESCRIPTION                  = 'description';
    public const DURATION                     = 'duration';
    public const EXPOSURE                     = 'exposure';
    public const EXPOSURE_BIAS                = 'exposureBias';
    public const FILESIZE                     = 'fileSize';
    public const FILENAME                     = 'fileName';
    public const FOCAL_LENGTH                 = 'focalLength';
    public const FOCUS_DISTANCE               = 'focusDistance';
    public const FRAMERATE                    = 'framerate';
    public const FULLPANOHEIGHTPIXELS         = 'fullPanoHeightPixels';
    public const FULLPANOWIDTHPIXELS          = 'fullPanoWidthPixels';
    public const GPS                          = 'gps';
    public const HEADLINE                     = 'headline';
    public const HEIGHT                       = 'height';
    public const HORIZONTAL_RESOLUTION        = 'horizontalResolution';
    public const IMGDIRECTION                 = 'imgDirection';
    public const ISO                          = 'iso';
    public const JOB_TITLE                    = 'jobTitle';
    public const KEYWORDS                     = 'keywords';
    public const LATITUDE                     = 'latitude';
    public const LENS                         = 'lens';
    public const LONGITUDE                    = 'longitude';
    public const MAKE                         = 'make';
    public const MICROVIDEOOFFSET             = 'microVideoOffset';
    public const MIMETYPE                     = 'mimeType';
    public const ORIENTATION                  = 'orientation';
    public const PROJECTIONTYPE               = 'projectionType';
    public const SOFTWARE                     = 'software';
    public const SOURCE                       = 'source';
    public const STATE                        = 'state';
    public const SUBLOCATION                  = 'sublocation';
    public const TITLE                        = 'title';
    public const USEPANORAMAVIEWER            = 'usePanoramaViewer';
    public const VERTICAL_RESOLUTION          = 'verticalResolution';
    public const WHITE_BALANCE                = 'whiteBalance';
    public const WHITE_BALANCE_TEMPERATURE    = 'whiteBalanceTemperature';
    public const WIDTH                        = 'width';

    /**
     * Every field: the constants above, which are the names of the properties.
     *
     * @var list<string>
     */
    public const FIELDS = [
        self::ALTITUDE,
        self::APERTURE,
        self::AUTHOR,
        self::CAMERA,
        self::CAPTION,
        self::CITY,
        self::COLORSPACE,
        self::CONTENTIDENTIFIER,
        self::COPYRIGHT,
        self::COUNTRY,
        self::CREATION_DATE,
        self::CREDIT,
        self::CROPPEDAREAIMAGEHEIGHTPIXELS,
        self::CROPPEDAREAIMAGEWIDTHPIXELS,
        self::CROPPEDAREALEFTPIXELS,
        self::CROPPEDAREATOPPIXELS,
        self::DESCRIPTION,
        self::DURATION,
        self::EXPOSURE,
        self::EXPOSURE_BIAS,
        self::FILESIZE,
        self::FILENAME,
        self::FOCAL_LENGTH,
        self::FOCUS_DISTANCE,
        self::FRAMERATE,
        self::FULLPANOHEIGHTPIXELS,
        self::FULLPANOWIDTHPIXELS,
        self::GPS,
        self::HEADLINE,
        self::HEIGHT,
        self::HORIZONTAL_RESOLUTION,
        self::IMGDIRECTION,
        self::ISO,
        self::JOB_TITLE,
        self::KEYWORDS,
        self::LATITUDE,
        self::LENS,
        self::LONGITUDE,
        self::MAKE,
        self::MICROVIDEOOFFSET,
        self::MIMETYPE,
        self::ORIENTATION,
        self::PROJECTIONTYPE,
        self::SOFTWARE,
        self::SOURCE,
        self::STATE,
        self::SUBLOCATION,
        self::TITLE,
        self::USEPANORAMAVIEWER,
        self::VERTICAL_RESOLUTION,
        self::WHITE_BALANCE,
        self::WHITE_BALANCE_TEMPERATURE,
        self::WIDTH,
    ];

    /**
     * Pass the fields as named arguments; {@see fromArray()} takes them as an array.
     *
     * @param list<string>|null $keywords
     * @param array<array-key, mixed> $rawData
     */
    public function __construct(
        // File
        public ?string $fileName = null,
        /** Size in bytes */
        public ?int $fileSize = null,
        public ?string $mimeType = null,
        // Image
        /** Width in pixels */
        public ?string $width = null,
        /** Height in pixels */
        public ?string $height = null,
        /** EXIF orientation, 1 to 8 */
        public ?string $orientation = null,
        public ?string $colorSpace = null,
        /** Horizontal resolution in DPI */
        public ?string $horizontalResolution = null,
        /** Vertical resolution in DPI */
        public ?string $verticalResolution = null,
        // Camera
        public ?string $make = null,
        /** Camera model */
        public ?string $camera = null,
        public ?string $lens = null,
        public ?string $software = null,
        // Exposure
        /** F-number, e.g. "f/8.0" */
        public ?string $aperture = null,
        /** Exposure time, e.g. "1/320" */
        public ?string $exposure = null,
        /** Exposure compensation in EV, e.g. -0.67 for -2/3 EV */
        public ?float $exposureBias = null,
        public ?string $iso = null,
        /** Focal length in mm */
        public ?string $focalLength = null,
        /** Distance to the subject the lens was focused on, e.g. "7.94m" (not the focal length) */
        public ?string $focusDistance = null,
        /** EXIF white balance mode: 0 = auto, 1 = manual */
        public ?int $whiteBalance = null,
        /**
         * White balance colour temperature in Kelvin. Only the exiftool adapter
         * provides it, as it comes from the maker notes (or Lightroom's XMP-crs data).
         */
        public ?int $whiteBalanceTemperature = null,
        public ?DateTime $creationDate = null,
        // Description
        public ?string $title = null,
        public ?string $headline = null,
        public ?string $description = null,
        public ?string $caption = null,
        public ?array $keywords = null,
        public ?string $author = null,
        public ?string $jobTitle = null,
        public ?string $credit = null,
        public ?string $source = null,
        public ?string $copyright = null,
        // Location
        public ?string $sublocation = null,
        public ?string $city = null,
        public ?string $state = null,
        public ?string $country = null,
        /** Latitude in signed decimal degrees */
        public ?float $latitude = null,
        /** Longitude in signed decimal degrees */
        public ?float $longitude = null,
        /** Altitude in meters, negative below sea level */
        public ?float $altitude = null,
        /** "latitude,longitude" */
        public ?string $gps = null,
        /** Direction the camera was pointing to, in degrees */
        public ?float $imgDirection = null,
        // Video and live photos
        public ?string $duration = null,
        public ?string $framerate = null,
        /** Apple live photo identifier, shared by the photo and its video */
        public ?string $contentIdentifier = null,
        /** Google Motion Photo: length in bytes of the video at the end of the file */
        public ?string $microVideoOffset = null,
        // Panorama (XMP-GPano)
        /** Lower-cased, e.g. "equirectangular" for a photo sphere */
        public ?string $projectionType = null,
        public ?bool $usePanoramaViewer = null,
        public ?int $fullPanoWidthPixels = null,
        public ?int $fullPanoHeightPixels = null,
        public ?int $croppedAreaLeftPixels = null,
        public ?int $croppedAreaTopPixels = null,
        public ?int $croppedAreaImageWidthPixels = null,
        public ?int $croppedAreaImageHeightPixels = null,
        /** The data as the adapter read it */
        public array $rawData = [],
        /** The XMP metadata of the file (title, keywords, rating, Lightroom edit…), set by the reader */
        public ?Xmp $xmp = null,
    ) {
    }

    /**
     * Builds the metadata from data keyed by field (the constants of this class).
     *
     * Numbers and numeric strings are converted to the type of their field.
     * Values that are missing, empty or of another type are left out, and so
     * are keys that are not fields. A single keyword is turned into a list,
     * and the software is trimmed.
     *
     * @param array<array-key, mixed> $data
     * @param array<array-key, mixed> $rawData
     */
    public static function fromArray(array $data, array $rawData = [], ?Xmp $xmp = null): self
    {
        $software = trim(self::asString($data, self::SOFTWARE) ?? '');

        return new self(
            fileName: self::asString($data, self::FILENAME),
            fileSize: self::asInt($data, self::FILESIZE),
            mimeType: self::asString($data, self::MIMETYPE),
            width: self::asString($data, self::WIDTH),
            height: self::asString($data, self::HEIGHT),
            orientation: self::asString($data, self::ORIENTATION),
            colorSpace: self::asString($data, self::COLORSPACE),
            horizontalResolution: self::asString($data, self::HORIZONTAL_RESOLUTION),
            verticalResolution: self::asString($data, self::VERTICAL_RESOLUTION),
            make: self::asString($data, self::MAKE),
            camera: self::asString($data, self::CAMERA),
            lens: self::asString($data, self::LENS),
            software: $software === '' ? null : $software,
            aperture: self::asString($data, self::APERTURE),
            exposure: self::asString($data, self::EXPOSURE),
            exposureBias: self::asFloat($data, self::EXPOSURE_BIAS),
            iso: self::asString($data, self::ISO),
            focalLength: self::asString($data, self::FOCAL_LENGTH),
            focusDistance: self::asString($data, self::FOCUS_DISTANCE),
            whiteBalance: self::asInt($data, self::WHITE_BALANCE),
            whiteBalanceTemperature: self::asInt($data, self::WHITE_BALANCE_TEMPERATURE),
            creationDate: self::asDate($data, self::CREATION_DATE),
            title: self::asString($data, self::TITLE),
            headline: self::asString($data, self::HEADLINE),
            description: self::asString($data, self::DESCRIPTION),
            caption: self::asString($data, self::CAPTION),
            keywords: self::asList($data, self::KEYWORDS),
            author: self::asString($data, self::AUTHOR),
            jobTitle: self::asString($data, self::JOB_TITLE),
            credit: self::asString($data, self::CREDIT),
            source: self::asString($data, self::SOURCE),
            copyright: self::asString($data, self::COPYRIGHT),
            sublocation: self::asString($data, self::SUBLOCATION),
            city: self::asString($data, self::CITY),
            state: self::asString($data, self::STATE),
            country: self::asString($data, self::COUNTRY),
            latitude: self::asFloat($data, self::LATITUDE),
            longitude: self::asFloat($data, self::LONGITUDE),
            altitude: self::asFloat($data, self::ALTITUDE),
            gps: self::asString($data, self::GPS),
            imgDirection: self::asFloat($data, self::IMGDIRECTION),
            duration: self::asString($data, self::DURATION),
            framerate: self::asString($data, self::FRAMERATE),
            contentIdentifier: self::asString($data, self::CONTENTIDENTIFIER),
            microVideoOffset: self::asString($data, self::MICROVIDEOOFFSET),
            projectionType: self::asString($data, self::PROJECTIONTYPE),
            usePanoramaViewer: self::asBool($data, self::USEPANORAMAVIEWER),
            fullPanoWidthPixels: self::asInt($data, self::FULLPANOWIDTHPIXELS),
            fullPanoHeightPixels: self::asInt($data, self::FULLPANOHEIGHTPIXELS),
            croppedAreaLeftPixels: self::asInt($data, self::CROPPEDAREALEFTPIXELS),
            croppedAreaTopPixels: self::asInt($data, self::CROPPEDAREATOPPIXELS),
            croppedAreaImageWidthPixels: self::asInt($data, self::CROPPEDAREAIMAGEWIDTHPIXELS),
            croppedAreaImageHeightPixels: self::asInt($data, self::CROPPEDAREAIMAGEHEIGHTPIXELS),
            rawData: $rawData,
            xmp: $xmp,
        );
    }

    /**
     * Returns a copy with the given fields changed.
     *
     * @param array<string, mixed> $changes new values keyed by field; null removes a value
     * @throws \InvalidArgumentException if a key is not a field
     */
    public function with(array $changes): self
    {
        $unknown = array_diff(array_keys($changes), self::FIELDS);
        if ($unknown !== []) {
            throw new \InvalidArgumentException('Not an Exif field: ' . implode(', ', $unknown));
        }

        return self::fromArray(array_replace($this->toArray(), $changes), $this->rawData, $this->xmp);
    }

    /**
     * Returns a copy with the given XMP metadata.
     */
    public function withXmp(?Xmp $xmp): self
    {
        return self::fromArray($this->toArray(), $this->rawData, $xmp);
    }

    /**
     * Returns the fields that have a value, keyed by field. Neither the raw data nor the XMP are included.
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

    /**
     * Returns the exposure time in seconds, e.g. 0.003125 for "1/320"
     *
     * @return float|null null if there is no exposure time, or it is not a number or a fraction
     */
    public function exposureSeconds(): ?float
    {
        if ($this->exposure === null) {
            return null;
        }
        if (is_numeric($this->exposure)) {
            return (float) $this->exposure;
        }

        $parts = explode('/', $this->exposure, 2);
        if (count($parts) !== 2 || !is_numeric($parts[0]) || !is_numeric($parts[1]) || (float) $parts[1] === 0.0) {
            return null;
        }

        return (float) $parts[0] / (float) $parts[1];
    }
}
