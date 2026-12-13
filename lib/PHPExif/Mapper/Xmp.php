<?php

namespace PHPExif\Mapper;

use PHPExif\Xmp as XmpFields;
use Safe\DateTime;

use function Safe\preg_match;
use function Safe\preg_replace;

/**
 * PHP Exif XMP Mapper
 *
 * Maps the properties of an XMP packet, as {@see \PHPExif\Xmp\XmpParser}
 * returns them, to the fields of the \PHPExif\Xmp class.
 *
 * @category    PHPExif
 * @package     Mapper
 */
class Xmp extends AbstractMapper
{
    public const TITLE                        = 'dc:title';
    public const DESCRIPTION                  = 'dc:description';
    public const SUBJECT                      = 'dc:subject';
    public const CREATOR                      = 'dc:creator';
    public const RIGHTS                       = 'dc:rights';
    public const RATING                       = 'xmp:Rating';
    public const LABEL                        = 'xmp:Label';
    public const CREATEDATE                   = 'xmp:CreateDate';
    public const CREATORTOOL                  = 'xmp:CreatorTool';
    public const HIERARCHICALSUBJECT          = 'lr:hierarchicalSubject';
    public const HEADLINE                     = 'photoshop:Headline';
    public const CREDIT                       = 'photoshop:Credit';
    public const SOURCE                       = 'photoshop:Source';
    public const AUTHORSPOSITION              = 'photoshop:AuthorsPosition';
    public const CITY                         = 'photoshop:City';
    public const STATE                        = 'photoshop:State';
    public const COUNTRY                      = 'photoshop:Country';
    public const DATECREATED                  = 'photoshop:DateCreated';
    public const LOCATION                     = 'Iptc4xmpCore:Location';
    public const DATETIMEORIGINAL             = 'exif:DateTimeOriginal';
    public const GPSLATITUDE                  = 'exif:GPSLatitude';
    public const GPSLONGITUDE                 = 'exif:GPSLongitude';
    public const GPSALTITUDE                  = 'exif:GPSAltitude';
    public const GPSALTITUDEREF               = 'exif:GPSAltitudeRef';
    public const FNUMBER                      = 'exif:FNumber';
    public const EXPOSURETIME                 = 'exif:ExposureTime';
    public const ISOSPEEDRATINGS              = 'exif:ISOSpeedRatings';
    public const FOCALLENGTH                  = 'exif:FocalLength';
    public const PHOTOGRAPHICSENSITIVITY      = 'exifEX:PhotographicSensitivity';
    public const LENSMODEL                    = 'exifEX:LensModel';
    public const LENS                         = 'aux:Lens';
    public const MAKE                         = 'tiff:Make';
    public const MODEL                        = 'tiff:Model';
    public const SOFTWARE                     = 'tiff:Software';
    public const PROJECTIONTYPE               = 'GPano:ProjectionType';
    public const USEPANORAMAVIEWER            = 'GPano:UsePanoramaViewer';
    public const FULLPANOWIDTHPIXELS          = 'GPano:FullPanoWidthPixels';
    public const FULLPANOHEIGHTPIXELS         = 'GPano:FullPanoHeightPixels';
    public const CROPPEDAREALEFTPIXELS        = 'GPano:CroppedAreaLeftPixels';
    public const CROPPEDAREATOPPIXELS         = 'GPano:CroppedAreaTopPixels';
    public const CROPPEDAREAIMAGEWIDTHPIXELS  = 'GPano:CroppedAreaImageWidthPixels';
    public const CROPPEDAREAIMAGEHEIGHTPIXELS = 'GPano:CroppedAreaImageHeightPixels';

    /**
     * Lowest and highest xmp:Rating: -1 is "rejected", 0 "unrated".
     */
    public const RATING_MIN = -1;
    public const RATING_MAX = 5;

    /**
     * ISO 8601 as XMP uses it: a year, optionally followed by month, day,
     * time (minutes, optionally seconds and fraction) and time zone.
     */
    private const DATE = '/^(\d{4})(?:-(\d{2})(?:-(\d{2})' .
        '(?:T(\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?)(Z|[+-]\d{2}:\d{2})?)?)?)?$/';

    /**
     * An XMP GPSCoordinate: "DDD,MM,SSk" or "DDD,MM.mmk", k being N, S, E or W.
     */
    private const COORDINATE = '/^(\d{1,3}),(\d{1,2}(?:\.\d+)?)(?:,(\d{1,2}(?:\.\d+)?))?([NSEW])$/i';

    /**
     * The properties each field of \PHPExif\Xmp is read from, by priority:
     * the first one holding a valid value wins.
     *
     * @var array<string, list<string>>
     */
    protected array $map = array(
        XmpFields::TITLE                        => [self::TITLE],
        XmpFields::DESCRIPTION                  => [self::DESCRIPTION],
        XmpFields::KEYWORDS                     => [self::SUBJECT],
        XmpFields::HIERARCHICAL_KEYWORDS        => [self::HIERARCHICALSUBJECT],
        XmpFields::AUTHOR                       => [self::CREATOR],
        XmpFields::COPYRIGHT                    => [self::RIGHTS],
        XmpFields::RATING                       => [self::RATING],
        XmpFields::LABEL                        => [self::LABEL],
        XmpFields::HEADLINE                     => [self::HEADLINE],
        XmpFields::CREDIT                       => [self::CREDIT],
        XmpFields::SOURCE                       => [self::SOURCE],
        XmpFields::JOB_TITLE                    => [self::AUTHORSPOSITION],
        XmpFields::CITY                         => [self::CITY],
        XmpFields::STATE                        => [self::STATE],
        XmpFields::COUNTRY                      => [self::COUNTRY],
        XmpFields::SUBLOCATION                  => [self::LOCATION],
        XmpFields::CREATION_DATE                => [self::DATETIMEORIGINAL, self::DATECREATED, self::CREATEDATE],
        XmpFields::LATITUDE                     => [self::GPSLATITUDE],
        XmpFields::LONGITUDE                    => [self::GPSLONGITUDE],
        XmpFields::ALTITUDE                     => [self::GPSALTITUDE],
        XmpFields::MAKE                         => [self::MAKE],
        XmpFields::CAMERA                       => [self::MODEL],
        XmpFields::LENS                         => [self::LENS, self::LENSMODEL],
        XmpFields::SOFTWARE                     => [self::SOFTWARE, self::CREATORTOOL],
        XmpFields::APERTURE                     => [self::FNUMBER],
        XmpFields::EXPOSURE                     => [self::EXPOSURETIME],
        XmpFields::ISO                          => [self::ISOSPEEDRATINGS, self::PHOTOGRAPHICSENSITIVITY],
        XmpFields::FOCAL_LENGTH                 => [self::FOCALLENGTH],
        XmpFields::PROJECTIONTYPE               => [self::PROJECTIONTYPE],
        XmpFields::USEPANORAMAVIEWER            => [self::USEPANORAMAVIEWER],
        XmpFields::FULLPANOWIDTHPIXELS          => [self::FULLPANOWIDTHPIXELS],
        XmpFields::FULLPANOHEIGHTPIXELS         => [self::FULLPANOHEIGHTPIXELS],
        XmpFields::CROPPEDAREALEFTPIXELS        => [self::CROPPEDAREALEFTPIXELS],
        XmpFields::CROPPEDAREATOPPIXELS         => [self::CROPPEDAREATOPPIXELS],
        XmpFields::CROPPEDAREAIMAGEWIDTHPIXELS  => [self::CROPPEDAREAIMAGEWIDTHPIXELS],
        XmpFields::CROPPEDAREAIMAGEHEIGHTPIXELS => [self::CROPPEDAREAIMAGEHEIGHTPIXELS],
    );

    /**
     * Maps the array of raw source data to the correct
     * fields for the \PHPExif\Xmp class
     *
     * @param array $data
     * @return array
     */
    public function mapRawData(array $data): array
    {
        $mappedData = [];
        foreach ($this->map as $field => $properties) {
            foreach ($properties as $property) {
                if (!array_key_exists($property, $data)) {
                    continue;
                }
                $value = $this->normalize($property, $data[$property], $data);
                if ($value !== null) {
                    $mappedData[$field] = $value;
                    break;
                }
            }
        }

        // add GPS coordinates, if available
        $latitude = $this->normalizeString($mappedData[XmpFields::LATITUDE] ?? null);
        $longitude = $this->normalizeString($mappedData[XmpFields::LONGITUDE] ?? null);
        if ($latitude !== null && $longitude !== null) {
            $mappedData[XmpFields::GPS] = sprintf('%s,%s', $latitude, $longitude);
        }

        return $mappedData;
    }

    /**
     * @param string $property qualified name of the XMP property
     * @param mixed  $value    its value
     * @param array  $data     every property, for values that depend on another one
     * @return mixed null if the value is not valid for its field
     */
    protected function normalize(string $property, mixed $value, array $data): mixed
    {
        return match ($property) {
            self::SUBJECT, self::HIERARCHICALSUBJECT => $this->normalizeList($value),
            self::CREATOR => $this->normalizeCreators($value),
            self::RATING => $this->normalizeRating($value),
            self::DATETIMEORIGINAL, self::DATECREATED, self::CREATEDATE => $this->normalizeDate($value),
            self::GPSLATITUDE => $this->normalizeCoordinate($value, 'N', 'S', 90),
            self::GPSLONGITUDE => $this->normalizeCoordinate($value, 'E', 'W', 180),
            self::GPSALTITUDE => $this->normalizeAltitude($value, $data[self::GPSALTITUDEREF] ?? null),
            self::FNUMBER => $this->normalizeAperture($value),
            self::EXPOSURETIME => $this->normalizeExposureTime($value),
            self::ISOSPEEDRATINGS, self::PHOTOGRAPHICSENSITIVITY => $this->normalizeIso($value),
            self::FOCALLENGTH => $this->normalizeFocalLength($value),
            self::PROJECTIONTYPE => $this->normalizeProjectionType($value),
            self::USEPANORAMAVIEWER => $this->normalizeBool($value),
            self::FULLPANOWIDTHPIXELS,
            self::FULLPANOHEIGHTPIXELS,
            self::CROPPEDAREALEFTPIXELS,
            self::CROPPEDAREATOPPIXELS,
            self::CROPPEDAREAIMAGEWIDTHPIXELS,
            self::CROPPEDAREAIMAGEHEIGHTPIXELS => $this->normalizeInt($value),
            default => $this->normalizeText($value),
        };
    }

    /**
     * Normalize a text: a simple value or a language alternative,
     * of which the default ("x-default") or else the first language is taken.
     *
     * @param mixed $value
     * @return string|null null if there is no text
     */
    protected function normalizeText(mixed $value): ?string
    {
        $value = $this->unqualified($value);
        if (is_array($value)) {
            $value = $this->unqualified($value['x-default'] ?? reset($value));
        }
        $text = $this->normalizeString($value);
        if ($text === null) {
            return null;
        }
        $text = trim($text);

        return $text === '' ? null : $text;
    }

    /**
     * @param mixed $value an rdf:Bag or rdf:Seq, or a single value
     * @return list<string>|null null if there is no item
     */
    protected function normalizeList(mixed $value): ?array
    {
        $value = $this->unqualified($value);
        $value = is_array($value) ? array_map($this->unqualified(...), $value) : $value;
        $items = [];
        foreach ($this->normalizeKeywords($value) as $item) {
            $item = trim($item);
            if ($item !== '') {
                $items[] = $item;
            }
        }
        $items = array_values(array_unique($items));

        return $items === [] ? null : $items;
    }

    /**
     * The value of a property written with qualifiers: `rdf:value` holds it,
     * the other fields (`xmp:Label`…) qualify it.
     *
     * @param mixed $value
     * @return mixed the value itself if it has no qualifier
     */
    private function unqualified(mixed $value): mixed
    {
        return is_array($value) && array_key_exists('rdf:value', $value) ? $value['rdf:value'] : $value;
    }

    /**
     * @param mixed $value the rdf:Seq of dc:creator
     * @return string|null the creators, comma-separated
     */
    protected function normalizeCreators(mixed $value): ?string
    {
        $creators = $this->normalizeList($value);

        return $creators === null ? null : implode(', ', $creators);
    }

    /**
     * @param mixed $value
     * @return int|null null if not a number from -1 (rejected) to 5
     */
    protected function normalizeRating(mixed $value): ?int
    {
        $value = $this->normalizeText($value);
        if ($value === null || !is_numeric($value)) {
            return null;
        }
        $rating = (int) round((float) $value);

        return $rating >= self::RATING_MIN && $rating <= self::RATING_MAX ? $rating : null;
    }

    /**
     * Normalize an XMP date. A date without time zone is read in the
     * default time zone, like the other mappers do; a partial date
     * ("2004", "2004-02") is taken as its first day.
     * The EXIF format ("2004:02:10 17:01:26"), which some writers
     * wrongly put in XMP, is accepted too.
     *
     * @param mixed $value
     * @return DateTime|null null if not a valid date
     */
    protected function normalizeDate(mixed $value): ?DateTime
    {
        $value = $this->normalizeText($value);
        if ($value === null) {
            return null;
        }
        $value = preg_replace('/^(\d{4}):(\d{2}):(\d{2}) /', '$1-$2-$3T', $value);
        if (preg_match(self::DATE, $value, $matches) !== 1 || !isset($matches[1])) {
            return null;
        }

        $year = (int) $matches[1];
        $month = ($matches[2] ?? '') === '' ? 1 : (int) $matches[2];
        $day = ($matches[3] ?? '') === '' ? 1 : (int) $matches[3];
        if ($year === 0 || !checkdate($month, $day, $year)) {
            return null;
        }
        $time = ($matches[4] ?? '') === '' ? '00:00:00' : $matches[4];

        try {
            return new DateTime(sprintf('%04d-%02d-%02dT%s%s', $year, $month, $day, $time, $matches[5] ?? ''));
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * @param mixed  $value    an XMP GPSCoordinate, or a decimal number
     * @param string $positive reference letter of positive values: N or E
     * @param string $negative reference letter of negative values: S or W
     * @param int    $limit    largest number of degrees: 90 or 180
     * @return float|null signed decimal degrees; null if out of range,
     *                    or minutes or seconds are 60 or more
     */
    protected function normalizeCoordinate(mixed $value, string $positive, string $negative, int $limit): ?float
    {
        $value = $this->normalizeText($value);
        if ($value === null) {
            return null;
        }
        $value = str_replace(' ', '', $value);
        if (preg_match(self::COORDINATE, $value, $matches) === 1 && isset($matches[4])) {
            $reference = strtoupper($matches[4]);
            $minutes = (float) $matches[2];
            $seconds = (float) $matches[3];
            if (($reference !== $positive && $reference !== $negative) || $minutes >= 60 || $seconds >= 60) {
                return null;
            }
            $degrees = ($reference === $negative ? -1 : 1) * ((float) $matches[1] + $minutes / 60 + $seconds / 3600);
        } elseif (is_numeric($value)) {
            $degrees = (float) $value;
        } else {
            return null;
        }

        // abs() of an overflowing number ("1e309") is INF, which is out of range too.
        return abs($degrees) <= $limit ? round($degrees, self::ROUNDING_PRECISION) : null;
    }

    /**
     * @param mixed $value     a rational, in meters
     * @param mixed $reference exif:GPSAltitudeRef: 1 for below sea level
     */
    protected function normalizeAltitude(mixed $value, mixed $reference): ?float
    {
        $altitude = $this->normalizeRational($this->normalizeText($value));
        if ($altitude === null) {
            return null;
        }

        return $this->normalizeText($reference) === '1' ? -$altitude : $altitude;
    }

    protected function normalizeAperture(mixed $value): ?string
    {
        $fNumber = $this->normalizeRational($this->normalizeText($value));

        return $fNumber === null || $fNumber <= 0 ? null : sprintf('f/%01.1f', $fNumber);
    }

    protected function normalizeExposureTime(mixed $value): ?string
    {
        $seconds = $this->normalizeRational($this->normalizeText($value));
        // An exposure so short that its reciprocal is no integer could not be printed "1/n".
        if ($seconds === null || $seconds <= 0 || 1 / $seconds >= PHP_INT_MAX) {
            return null;
        }

        return $this->formatExposureTime($seconds);
    }

    /**
     * @param mixed $value an rdf:Seq of which the first item is the ISO speed, or the speed itself
     */
    protected function normalizeIso(mixed $value): ?string
    {
        $iso = $this->normalizeText(is_array($value) ? reset($value) : $value);

        return $iso !== null && ctype_digit($iso) ? $iso : null;
    }

    protected function normalizeFocalLength(mixed $value): ?string
    {
        $focalLength = $this->normalizeRational($this->normalizeText($value));

        return $focalLength === null || $focalLength <= 0 ? null : (string) round($focalLength, 2);
    }

    protected function normalizeProjectionType(mixed $value): ?string
    {
        $projection = $this->normalizeText($value);

        return $projection === null ? null : strtolower($projection);
    }
}
