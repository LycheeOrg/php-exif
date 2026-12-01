<?php

namespace PHPExif\Mapper;

use PHPExif\Exif;
use Safe\DateTime;

use function Safe\preg_match;
use function Safe\preg_replace;
use function Safe\preg_split;

/**
 * PHP Exif Imagick Mapper
 *
 * Maps Imagick raw data to valid data for the \PHPExif\Exif class
 *
 * @category    PHPExif
 * @package     Mapper
 */
class ImageMagick extends AbstractMapper
{
    public const APERTURE                 = 'exif:FNumber';
    public const ARTIST                   = 'exif:Artist';
    public const COLORSPACE               = 'exif:ColorSpace';
    public const COPYRIGHT                = 'exif:Copyright';
    public const DATETIMEORIGINAL         = 'exif:DateTimeOriginal';
    public const DESCRIPTION              = 'exif:ImageDescription';
    public const EXPOSURETIME             = 'exif:ExposureTime';
    public const EXPOSUREBIAS             = 'exif:ExposureBiasValue';
    public const FILESIZE                 = 'filesize';
    public const FILENAME                 = 'filename';
    public const FOCALLENGTH              = 'exif:FocalLength';
    public const GPSLATITUDE              = 'exif:GPSLatitude';
    public const GPSLONGITUDE             = 'exif:GPSLongitude';
    public const GPSALTITUDE              = 'exif:GPSAltitude';
    public const IMAGEHEIGHT              = 'exif:PixelYDimension';
    public const IMAGEHEIGHT_PNG          = 'png:IHDR.width,height';
    public const HEIGHT                   = 'height';
    public const IMAGEWIDTH               = 'exif:PixelXDimension';
    public const IMAGEWIDTH_PNG           = 'png:IHDR.width,height';
    public const WIDTH                    = 'width';
    public const IMGDIRECTION             = 'exif:GPSImgDirection';
    public const ISO                      = 'exif:PhotographicSensitivity';
    public const LENS                     = 'exif:LensModel';
    public const MAKE                     = 'exif:Make';
    public const MIMETYPE                 = 'MimeType';
    public const MODEL                    = 'exif:Model';
    public const ORIENTATION              = 'exif:Orientation';
    public const SOFTWARE                 = 'exif:Software';
    public const XRESOLUTION              = 'exif:XResolution';
    public const YRESOLUTION              = 'exif:YResolution';
    public const WHITEBALANCE             = 'exif:WhiteBalance';
    public const TITLE                    = 'iptc:title';
    public const KEYWORDS                 = 'iptc:keywords';
    public const COPYRIGHT_IPTC           = 'iptc:copyright';
    public const CAPTION                  = 'iptc:caption';
    public const HEADLINE                 = 'iptc:headline';
    public const CREDIT                   = 'iptc:credit';
    public const SOURCE                   = 'iptc:source';
    public const JOBTITLE                 = 'iptc:jobtitle';
    public const CITY                     = 'iptc:city';
    public const SUBLOCATION              = 'iptc:sublocation';
    public const STATE                    = 'iptc:state';
    public const COUNTRY                  = 'iptc:country';

    public const PROJECTIONTYPE               = 'GPano:ProjectionType';
    public const USEPANORAMAVIEWER            = 'GPano:UsePanoramaViewer';
    public const FULLPANOWIDTHPIXELS          = 'GPano:FullPanoWidthPixels';
    public const FULLPANOHEIGHTPIXELS         = 'GPano:FullPanoHeightPixels';
    public const CROPPEDAREALEFTPIXELS        = 'GPano:CroppedAreaLeftPixels';
    public const CROPPEDAREATOPPIXELS         = 'GPano:CroppedAreaTopPixels';
    public const CROPPEDAREAIMAGEWIDTHPIXELS  = 'GPano:CroppedAreaImageWidthPixels';
    public const CROPPEDAREAIMAGEHEIGHTPIXELS = 'GPano:CroppedAreaImageHeightPixels';


    /**
     * Maps the ExifTool fields to the fields of
     * the \PHPExif\Exif class
     *
     * @var array<string, string>
     */
    protected array $map = array(
        self::APERTURE                 => Exif::APERTURE,
        self::ARTIST                   => Exif::AUTHOR,
        self::COLORSPACE               => Exif::COLORSPACE,
        self::COPYRIGHT                => Exif::COPYRIGHT,
        self::DATETIMEORIGINAL         => Exif::CREATION_DATE,
        self::DESCRIPTION              => Exif::DESCRIPTION,
        self::EXPOSURETIME             => Exif::EXPOSURE,
        self::EXPOSUREBIAS             => Exif::EXPOSURE_BIAS,
        self::FILESIZE                 => Exif::FILESIZE,
        self::FILENAME                 => Exif::FILENAME,
        self::FOCALLENGTH              => Exif::FOCAL_LENGTH,
        self::GPSLATITUDE              => Exif::LATITUDE,
        self::GPSLONGITUDE             => Exif::LONGITUDE,
        self::GPSALTITUDE              => Exif::ALTITUDE,
        self::IMGDIRECTION             => Exif::IMGDIRECTION,
        self::IMAGEHEIGHT              => Exif::HEIGHT,
        self::IMAGEHEIGHT_PNG          => Exif::HEIGHT,
        self::HEIGHT                   => Exif::HEIGHT,
        self::IMAGEWIDTH               => Exif::WIDTH,
        self::IMAGEWIDTH_PNG           => Exif::WIDTH,
        self::WIDTH                    => Exif::WIDTH,
        self::ISO                      => Exif::ISO,
        self::LENS                     => Exif::LENS,
        self::MAKE                     => Exif::MAKE,
        self::MIMETYPE                 => Exif::MIMETYPE,
        self::MODEL                    => Exif::CAMERA,
        self::ORIENTATION              => Exif::ORIENTATION,
        self::SOFTWARE                 => Exif::SOFTWARE,
        self::XRESOLUTION              => Exif::HORIZONTAL_RESOLUTION,
        self::YRESOLUTION              => Exif::VERTICAL_RESOLUTION,
        self::WHITEBALANCE             => Exif::WHITE_BALANCE,
        self::TITLE                    => Exif::TITLE,
        self::KEYWORDS                 => Exif::KEYWORDS,
        self::COPYRIGHT_IPTC           => Exif::COPYRIGHT,
        self::CAPTION                  => Exif::CAPTION,
        self::HEADLINE                 => Exif::HEADLINE,
        self::CREDIT                   => Exif::CREDIT,
        self::SOURCE                   => Exif::SOURCE,
        self::JOBTITLE                 => EXIF::JOB_TITLE,
        self::CITY                     => Exif::CITY,
        self::SUBLOCATION              => Exif::SUBLOCATION,
        self::STATE                    => Exif::STATE,
        self::COUNTRY                  => Exif::COUNTRY,
        self::PROJECTIONTYPE               => Exif::PROJECTIONTYPE,
        self::USEPANORAMAVIEWER            => Exif::USEPANORAMAVIEWER,
        self::FULLPANOWIDTHPIXELS          => Exif::FULLPANOWIDTHPIXELS,
        self::FULLPANOHEIGHTPIXELS         => Exif::FULLPANOHEIGHTPIXELS,
        self::CROPPEDAREALEFTPIXELS        => Exif::CROPPEDAREALEFTPIXELS,
        self::CROPPEDAREATOPPIXELS         => Exif::CROPPEDAREATOPPIXELS,
        self::CROPPEDAREAIMAGEWIDTHPIXELS  => Exif::CROPPEDAREAIMAGEWIDTHPIXELS,
        self::CROPPEDAREAIMAGEHEIGHTPIXELS => Exif::CROPPEDAREAIMAGEHEIGHTPIXELS

    );


    /**
     * Maps the array of raw source data to the correct
     * fields for the \PHPExif\Exif class
     *
     * @param array $data
     * @return array
     */
    public function mapRawData(array $data): array
    {
        $mappedData = [];

        foreach ($data as $field => $value) {
            if (!array_key_exists($field, $this->map)) {
                // silently ignore unknown fields
                continue;
            }

            $key = $this->map[$field];
            $value = $this->trim($value);

            // manipulate the value if necessary
            switch ($field) {
                case self::APERTURE:
                    $value = $this->normalizeComponent($value);
                    if ($value === false) {
                        continue 2;
                    }
                    $value = sprintf('f/%01.1f', $value);
                    break;
                case self::DATETIMEORIGINAL:
                    $value = $this->normalizeString($value);
                    if ($value === null || preg_match('/^0000[-:]00[-:]00.00:00:00/', $value) === 1) {
                        continue 2;
                    }
                    $timezone = $this->extractTimezone($data, 'exif:OffsetTimeOriginal', 'exif:OffsetTime');
                    try {
                        $value = new DateTime($value, $timezone);
                    } catch (\Exception $e) {
                        continue 2;
                    }
                    break;
                case self::EXPOSURETIME:
                    $value = $this->normalizeComponent($value);
                    if ($value === false) {
                        continue 2;
                    }
                    // Based on the source code of Exiftool (PrintExposureTime subroutine):
                    // http://cpansearch.perl.org/src/EXIFTOOL/Image-ExifTool-9.90/lib/Image/ExifTool/Exif.pm
                    if ($value < 0.25001 && $value > 0) {
                        $value = sprintf('1/%d', intval(0.5 + 1 / $value));
                    } else {
                        $value = sprintf('%.1f', $value);
                        $value = preg_replace('/.0$/', '', $value);
                    }
                    break;
                case self::FOCALLENGTH:
                    $value = $this->normalizeString($value);
                    if ($value === null) {
                        continue 2;
                    }
                    if (strpos($value, ' ') !== false) {
                        $focalLengthParts = explode(' ', $value);
                        $value = reset($focalLengthParts);
                    }
                    $value = $this->normalizeComponent($value);
                    if ($value === false) {
                        continue 2;
                    }
                    break;
                case self::ISO:
                    $value = $this->normalizeString($value);
                    if ($value === null) {
                        continue 2;
                    }
                    $value = preg_split('/([\s,]+)/', $value)[0];
                    break;
                case self::XRESOLUTION:
                case self::YRESOLUTION:
                    $value = $this->normalizeString($value);
                    if ($value === null) {
                        continue 2;
                    }
                    $resolutionParts = explode('/', $value);
                    $value = (int) reset($resolutionParts);
                    break;
                case self::GPSLATITUDE:
                    $value = $this->extractGPSCoordinates($value);
                    if ($value === false) {
                        continue 2;
                    }
                    $latitudeRef = $this->extractGPSRef($data, 'exif:GPSLatitudeRef') ?? 'N';
                    $value *= strtoupper($latitudeRef) === 'S' ? -1 : 1;
                    break;
                case self::GPSLONGITUDE:
                    $value  = $this->extractGPSCoordinates($value);
                    if ($value === false) {
                        continue 2;
                    }
                    $longitudeRef = $this->extractGPSRef($data, 'exif:GPSLongitudeRef') ?? 'E';
                    $value *= strtoupper($longitudeRef) === 'W' ? -1 : 1;
                    break;
                case self::GPSALTITUDE:
                    $flip = 1;
                    if (array_key_exists('exif:GPSAltitudeRef', $data)) {
                        $flip = ($data['exif:GPSAltitudeRef'] === '1') ? -1 : 1;
                    }
                    $value = $this->normalizeComponent($value);
                    if ($value === false) {
                        continue 2;
                    }
                    $value *= $flip;
                    break;
                case self::IMAGEHEIGHT_PNG:
                case self::IMAGEWIDTH_PNG:
                    $value = $this->normalizeString($value);
                    if ($value === null) {
                        continue 2;
                    }
                    $value_split = explode(",", $value);

                    $mappedData[Exif::WIDTH]  = intval($value_split[0]);
                    $mappedData[Exif::HEIGHT] = intval($value_split[1]);
                    continue 2;
                case self::IMGDIRECTION:
                    $value = $this->normalizeComponent($value);
                    if ($value === false) {
                        continue 2;
                    }
                    break;
                case self::KEYWORDS:
                    if (!is_array($value)) {
                        $value = [$value];
                    }
                    break;
                case self::EXPOSUREBIAS:
                    $value = $this->normalizeExposureBias($value);
                    if ($value === null) {
                        continue 2;
                    }
                    break;
                case self::WHITEBALANCE:
                    $value = $this->normalizeWhiteBalance($value);
                    if ($value === null) {
                        continue 2;
                    }
                    break;
                case self::PROJECTIONTYPE:
                    if (!is_string($value) || $value === '') {
                        continue 2;
                    }
                    $value = strtolower($value);
                    break;
                case self::USEPANORAMAVIEWER:
                    $value = $this->normalizeBool($value);
                    if ($value === null) {
                        continue 2;
                    }
                    break;
                case self::FULLPANOWIDTHPIXELS:
                case self::FULLPANOHEIGHTPIXELS:
                case self::CROPPEDAREALEFTPIXELS:
                case self::CROPPEDAREATOPPIXELS:
                case self::CROPPEDAREAIMAGEWIDTHPIXELS:
                case self::CROPPEDAREAIMAGEHEIGHTPIXELS:
                    $value = $this->normalizeInt($value);
                    if ($value === null) {
                        continue 2;
                    }
                    break;
            }
            // set end result
            $mappedData[$key] = $value;
        }

        // add GPS coordinates, if available
        $latitude = $this->normalizeString($mappedData[Exif::LATITUDE] ?? null);
        $longitude = $this->normalizeString($mappedData[Exif::LONGITUDE] ?? null);
        if ($latitude !== null && $longitude !== null) {
            $mappedData[Exif::GPS] = sprintf('%s,%s', $latitude, $longitude);
        }
        return $mappedData;
    }

    /**
     * Extract GPS coordinates from formatted string
     *
     * @param mixed $coordinates
     * @return float|false
     */
    protected function extractGPSCoordinates(mixed $coordinates): float|false
    {
        if (is_numeric($coordinates) === true) {
            return ((float) $coordinates);
        } elseif (!is_string($coordinates)) {
            return false;
        } else {
            $m = '!^([0-9]+\/[1-9][0-9]*)(?:,\s*([0-9]+\/[1-9][0-9]*))?(?:,\s*([0-9]+\/[1-9][0-9]*))?$!';
            if (preg_match($m, $coordinates, $matches) === 0) {
                return false;
            }
            if (!isset($matches[1])) {
                return false;
            }
            $degrees = $this->normalizeComponent($matches[1]);
            $minutes = $this->normalizeComponent($matches[2] ?? '0');
            $seconds = $this->normalizeComponent($matches[3] ?? '0');
            if ($degrees === false || $minutes === false || $seconds === false) {
                return false;
            }
            return round($degrees + $minutes / 60 + $seconds / 3600, self::ROUNDING_PRECISION);
        }
    }

    /**
     * Normalize component
     *
     * @param mixed $rational
     * @return float|false false if the value is not a number or a valid rational
     */
    protected function normalizeComponent(mixed $rational): float|false
    {
        $rational = $this->normalizeString($rational);
        if ($rational === null) {
            return false;
        }
        $parts = explode('/', $rational, 2);
        if (count($parts) === 1) {
            return (float) $parts[0];
        }
        // case part[1] is 0, div by 0 is forbidden.
        // Catch case of one entry not being numeric
        if ($parts[1] === '0' || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
            return false;
        }
        return (float) $parts[0] / $parts[1];
    }
}
