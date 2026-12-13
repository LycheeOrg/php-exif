<?php

namespace PHPExif;

use DateTime;

/**
 * PHP Exif Reader
 *
 * Responsible for all the read operations on a file's EXIF metadata
 *
 * @category    PHPExif
 * @package     Exif
 *
 * Mapped data, keyed by the constants below. Each type is the one its setter accepts.
 * @phpstan-type ExifData array{
 *     aperture?: string,
 *     author?: string,
 *     headline?: string,
 *     credit?: string,
 *     source?: string,
 *     jobTitle?: string,
 *     iso?: string,
 *     exposure?: string,
 *     exposureBias?: float,
 *     whiteBalance?: int,
 *     whiteBalanceTemperature?: int,
 *     focalDistance?: string,
 *     width?: string,
 *     height?: string,
 *     title?: string,
 *     caption?: string,
 *     copyright?: string,
 *     keywords?: array,
 *     camera?: string,
 *     horizontalResolution?: string,
 *     verticalResolution?: string,
 *     software?: string,
 *     focalLength?: string,
 *     creationdate?: DateTime,
 *     ColorSpace?: string,
 *     MimeType?: string,
 *     FileSize?: int,
 *     FileName?: string,
 *     Orientation?: string,
 *     gps?: string,
 *     description?: string,
 *     make?: string,
 *     altitude?: float,
 *     longitude?: float,
 *     latitude?: float,
 *     imgDirection?: float,
 *     lens?: string,
 *     contentIdentifier?: string,
 *     framerate?: string,
 *     duration?: string,
 *     MicroVideoOffset?: string,
 *     ProjectionType?: string,
 *     UsePanoramaViewer?: bool,
 *     FullPanoWidthPixels?: int,
 *     FullPanoHeightPixels?: int,
 *     CroppedAreaLeftPixels?: int,
 *     CroppedAreaTopPixels?: int,
 *     CroppedAreaImageWidthPixels?: int,
 *     CroppedAreaImageHeightPixels?: int,
 *     Sublocation?: string,
 *     city?: string,
 *     state?: string,
 *     country?: string,
 * }
 */
class Exif
{
    public const ALTITUDE              = 'altitude';
    public const APERTURE              = 'aperture';
    public const AUTHOR                = 'author';
    public const CAMERA                = 'camera';
    public const CAPTION               = 'caption';
    public const CITY                  = 'city';
    public const COLORSPACE            = 'ColorSpace';
    public const CONTENTIDENTIFIER     = 'contentIdentifier';
    public const COPYRIGHT             = 'copyright';
    public const COUNTRY               = 'country';
    public const CREATION_DATE         = 'creationdate';
    public const CREDIT                = 'credit';
    public const CROPPEDAREAIMAGEHEIGHTPIXELS = 'CroppedAreaImageHeightPixels';
    public const CROPPEDAREAIMAGEWIDTHPIXELS  = 'CroppedAreaImageWidthPixels';
    public const CROPPEDAREALEFTPIXELS        = 'CroppedAreaLeftPixels';
    public const CROPPEDAREATOPPIXELS         = 'CroppedAreaTopPixels';
    public const DESCRIPTION           = 'description';
    public const DURATION              = 'duration';
    public const EXPOSURE              = 'exposure';
    public const EXPOSURE_BIAS         = 'exposureBias';
    public const FILESIZE              = 'FileSize';
    public const FILENAME              = 'FileName';
    public const FOCAL_LENGTH          = 'focalLength';
    public const FOCAL_DISTANCE        = 'focalDistance';
    public const FRAMERATE             = 'framerate';
    public const FULLPANOHEIGHTPIXELS  = 'FullPanoHeightPixels';
    public const FULLPANOWIDTHPIXELS   = 'FullPanoWidthPixels';
    public const GPS                   = 'gps';
    public const HEADLINE              = 'headline';
    public const HEIGHT                = 'height';
    public const HORIZONTAL_RESOLUTION = 'horizontalResolution';
    public const IMGDIRECTION          = 'imgDirection';
    public const ISO                   = 'iso';
    public const JOB_TITLE             = 'jobTitle';
    public const KEYWORDS              = 'keywords';
    public const LATITUDE              = 'latitude';
    public const LONGITUDE             = 'longitude';
    public const LENS                  = 'lens';
    public const MAKE                  = 'make';
    public const MICROVIDEOOFFSET      = 'MicroVideoOffset';
    public const MIMETYPE              = 'MimeType';
    public const ORIENTATION           = 'Orientation';
    public const PROJECTIONTYPE        = 'ProjectionType';
    public const SOFTWARE              = 'software';
    public const SOURCE                = 'source';
    public const STATE                 = 'state';
    public const SUBLOCATION           = 'Sublocation';
    public const TITLE                 = 'title';
    public const USEPANORAMAVIEWER     = 'UsePanoramaViewer';
    public const VERTICAL_RESOLUTION   = 'verticalResolution';
    public const WHITE_BALANCE         = 'whiteBalance';
    public const WHITE_BALANCE_TEMPERATURE = 'whiteBalanceTemperature';
    public const WIDTH                 = 'width';



    /**
     * The mapped EXIF data
     *
     * @var ExifData
     */
    protected array $data = [];

    /**
     * The raw EXIF data
     */
    protected array $rawData = [];

    /**
     * The XMP metadata, read separately from the EXIF data
     */
    protected Xmp|false $xmp = false;

    /**
     * Class constructor
     *
     * @param ExifData $data
     */
    public function __construct(array $data = [])
    {
        $this->setData($data);
    }

    /**
     * Sets the raw EXIF data
     *
     * @param array $data The data to set
     * @return Exif Current instance for chaining
     */
    public function setRawData(array $data): Exif
    {
        $this->rawData = $data;

        return $this;
    }

    /**
     * Returns all EXIF data in the raw original format
     *
     * @return array
     */
    public function getRawData(): array
    {
        return $this->rawData;
    }

    /**
     * Sets the mapped EXIF data
     *
     * @param ExifData $data The data to set
     * @return Exif Current instance for chaining
     */
    public function setData(array $data): Exif
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Returns the mapped EXIF data
     *
     * @return ExifData
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Returns the Aperture F-number
     *
     * @return string|false
     */
    public function getAperture(): string|false
    {
        if (!isset($this->data[self::APERTURE])) {
            return false;
        }

        return $this->data[self::APERTURE];
    }

    /**
     * Sets the Aperture F-number
     *
     * @param string $value
     * @return Exif
     */
    public function setAperture(string $value): Exif
    {
        $this->data[self::APERTURE] = $value;

        return $this;
    }

    /**
     * Returns the Author
     *
     * @return string|false
     */
    public function getAuthor(): string|false
    {
        if (!isset($this->data[self::AUTHOR])) {
            return false;
        }

        return $this->data[self::AUTHOR];
    }

    /**
     * Sets the Author
     *
     * @param string $value
     * @return Exif
     */
    public function setAuthor(string $value): Exif
    {
        $this->data[self::AUTHOR] = $value;

        return $this;
    }

    /**
     * Returns the Headline
     *
     * @return string|false
     */
    public function getHeadline(): string|false
    {
        if (!isset($this->data[self::HEADLINE])) {
            return false;
        }

        return $this->data[self::HEADLINE];
    }

    /**
     * Sets the Headline
     *
     * @param string $value
     * @return Exif
     */
    public function setHeadline(string $value): Exif
    {
        $this->data[self::HEADLINE] = $value;

        return $this;
    }

    /**
     * Returns the Credit
     *
     * @return string|false
     */
    public function getCredit(): string|false
    {
        if (!isset($this->data[self::CREDIT])) {
            return false;
        }

        return $this->data[self::CREDIT];
    }

    /**
     * Sets the Credit
     *
     * @param string $value
     * @return Exif
     */
    public function setCredit(string $value): Exif
    {
        $this->data[self::CREDIT] = $value;

        return $this;
    }

    /**
     * Returns the source
     *
     * @return string|false
     */
    public function getSource(): string|false
    {
        if (!isset($this->data[self::SOURCE])) {
            return false;
        }

        return $this->data[self::SOURCE];
    }

    /**
     * Sets the Source
     *
     * @param string $value
     * @return Exif
     */
    public function setSource(string $value): Exif
    {
        $this->data[self::SOURCE] = $value;

        return $this;
    }

    /**
     * Returns the Jobtitle
     *
     * @return string|false
     */
    public function getJobtitle(): string|false
    {
        if (!isset($this->data[self::JOB_TITLE])) {
            return false;
        }

        return $this->data[self::JOB_TITLE];
    }

    /**
     * Sets the Jobtitle
     *
     * @param string $value
     * @return Exif
     */
    public function setJobtitle(string $value): Exif
    {
        $this->data[self::JOB_TITLE] = $value;

        return $this;
    }

    /**
     * Returns the ISO speed
     *
     * @return string|false
     */
    public function getIso(): string|false
    {
        if (!isset($this->data[self::ISO])) {
            return false;
        }

        return $this->data[self::ISO];
    }

    /**
     * Sets the ISO
     *
     * @param string $value
     * @return Exif
     */
    public function setIso(string $value): Exif
    {
        $this->data[self::ISO] = $value;

        return $this;
    }

    /**
     * Returns the Exposure
     *
     * @return string|false
     */
    public function getExposure(): string|false
    {
        if (!isset($this->data[self::EXPOSURE])) {
            return false;
        }

        return $this->data[self::EXPOSURE];
    }

    /**
     * Sets the Exposure
     *
     * @param string $value
     * @return Exif
     */
    public function setExposure(string $value): Exif
    {
        $this->data[self::EXPOSURE] = $value;

        return $this;
    }

    /**
     * Returns the exposure bias (exposure compensation) in EV, if it exists
     * e.g. -0.67 for -2/3 EV
     *
     * @return float|false
     */
    public function getExposureBias(): float|false
    {
        if (!isset($this->data[self::EXPOSURE_BIAS])) {
            return false;
        }

        return $this->data[self::EXPOSURE_BIAS];
    }

    /**
     * Sets the exposure bias (exposure compensation) in EV
     *
     * @param float $value
     * @return Exif
     */
    public function setExposureBias(float $value): Exif
    {
        $this->data[self::EXPOSURE_BIAS] = $value;

        return $this;
    }

    /**
     * Returns the EXIF white balance mode, if it exists
     * 0 = auto, 1 = manual
     *
     * @return int|false
     */
    public function getWhiteBalance(): int|false
    {
        if (!isset($this->data[self::WHITE_BALANCE])) {
            return false;
        }

        return $this->data[self::WHITE_BALANCE];
    }

    /**
     * Sets the EXIF white balance mode (0 = auto, 1 = manual)
     *
     * @param int $value
     * @return Exif
     */
    public function setWhiteBalance(int $value): Exif
    {
        $this->data[self::WHITE_BALANCE] = $value;

        return $this;
    }

    /**
     * Returns the white balance colour temperature in Kelvin, if it exists.
     * Only the exiftool adapter provides it, as it comes from the maker notes
     * (or Lightroom's XMP-crs data).
     *
     * @return int|false
     */
    public function getWhiteBalanceTemperature(): int|false
    {
        if (!isset($this->data[self::WHITE_BALANCE_TEMPERATURE])) {
            return false;
        }

        return $this->data[self::WHITE_BALANCE_TEMPERATURE];
    }

    /**
     * Sets the white balance colour temperature in Kelvin
     *
     * @param int $value
     * @return Exif
     */
    public function setWhiteBalanceTemperature(int $value): Exif
    {
        $this->data[self::WHITE_BALANCE_TEMPERATURE] = $value;

        return $this;
    }

    /**
     * Returns the Exposure
     *
     * @return float|false
     */
    public function getExposureMilliseconds(): float|false
    {
        if (!isset($this->data[self::EXPOSURE])) {
            return false;
        }

        if (is_numeric($this->data[self::EXPOSURE])) {
            return (float) $this->data[self::EXPOSURE];
        }

        $exposureParts = explode('/', $this->data[self::EXPOSURE]);

        return (int) reset($exposureParts) / (int) end($exposureParts);
    }

    /**
     * Returns the focus distance, if it exists
     *
     * @return string|false
     */
    public function getFocusDistance(): string|false
    {
        if (!isset($this->data[self::FOCAL_DISTANCE])) {
            return false;
        }

        return $this->data[self::FOCAL_DISTANCE];
    }

    /**
     * Sets the focus distance
     *
     * @param string $value
     * @return Exif
     */
    public function setFocusDistance(string $value): Exif
    {
        $this->data[self::FOCAL_DISTANCE] = $value;

        return $this;
    }

    /**
     * Returns the width in pixels, if it exists
     *
     * @return string|false
     */
    public function getWidth(): string|false
    {
        if (!isset($this->data[self::WIDTH])) {
            return false;
        }

        return $this->data[self::WIDTH];
    }

    /**
     * Sets the width
     *
     * @param string $value
     * @return Exif
     */
    public function setWidth(string $value): Exif
    {
        $this->data[self::WIDTH] = $value;

        return $this;
    }

    /**
     * Returns the height in pixels, if it exists
     *
     * @return string|false
     */
    public function getHeight(): string|false
    {
        if (!isset($this->data[self::HEIGHT])) {
            return false;
        }

        return $this->data[self::HEIGHT];
    }

    /**
     * Sets the height
     *
     * @param string $value
     * @return Exif
     */
    public function setHeight(string $value): Exif
    {
        $this->data[self::HEIGHT] = $value;

        return $this;
    }

    /**
     * Returns the title, if it exists
     *
     * @return string|false
     */
    public function getTitle(): string|false
    {
        if (!isset($this->data[self::TITLE])) {
            return false;
        }

        return $this->data[self::TITLE];
    }

    /**
     * Sets the title
     *
     * @param string $value
     * @return Exif
     */
    public function setTitle(string $value): Exif
    {
        $this->data[self::TITLE] = $value;

        return $this;
    }

    /**
     * Returns the caption, if it exists
     *
     * @return string|false
     */
    public function getCaption(): string|false
    {
        if (!isset($this->data[self::CAPTION])) {
            return false;
        }

        return $this->data[self::CAPTION];
    }

    /**
     * Sets the caption
     *
     * @param string $value
     * @return Exif
     */
    public function setCaption(string $value): Exif
    {
        $this->data[self::CAPTION] = $value;

        return $this;
    }

    /**
     * Returns the copyright, if it exists
     *
     * @return string|false
     */
    public function getCopyright(): string|false
    {
        if (!isset($this->data[self::COPYRIGHT])) {
            return false;
        }

        return $this->data[self::COPYRIGHT];
    }

    /**
     * Sets the copyright
     *
     * @param string $value
     * @return Exif
     */
    public function setCopyright(string $value): Exif
    {
        $this->data[self::COPYRIGHT] = $value;

        return $this;
    }

    /**
     * Returns the keywords, if they exists
     *
     * @return array|false
     */
    public function getKeywords(): array|false
    {
        if (!isset($this->data[self::KEYWORDS])) {
            return false;
        }

        return $this->data[self::KEYWORDS];
    }

    /**
     * Sets the keywords
     *
     * @param string|array $value A single keyword or a list of keywords
     * @return Exif
     */
    public function setKeywords(string|array $value): Exif
    {
        $this->data[self::KEYWORDS] = is_array($value) ? $value : [$value];

        return $this;
    }

    /**
     * Returns the camera, if it exists
     *
     * @return string|false
     */
    public function getCamera(): string|false
    {
        if (!isset($this->data[self::CAMERA])) {
            return false;
        }

        return $this->data[self::CAMERA];
    }

    /**
     * Sets the camera
     *
     * @param string $value
     * @return Exif
     */
    public function setCamera(string $value): Exif
    {
        $this->data[self::CAMERA] = $value;

        return $this;
    }

    /**
     * Returns the horizontal resolution in DPI, if it exists
     *
     * @return string|false
     */
    public function getHorizontalResolution(): string|false
    {
        if (!isset($this->data[self::HORIZONTAL_RESOLUTION])) {
            return false;
        }

        return $this->data[self::HORIZONTAL_RESOLUTION];
    }

    /**
     * Sets the horizontal resolution in DPI
     *
     * @param string $value
     * @return Exif
     */
    public function setHorizontalResolution(string $value): Exif
    {
        $this->data[self::HORIZONTAL_RESOLUTION] = $value;

        return $this;
    }

    /**
     * Returns the vertical resolution in DPI, if it exists
     *
     * @return string|false
     */
    public function getVerticalResolution(): string|false
    {
        if (!isset($this->data[self::VERTICAL_RESOLUTION])) {
            return false;
        }

        return $this->data[self::VERTICAL_RESOLUTION];
    }

    /**
     * Sets the vertical resolution in DPI
     *
     * @param string $value
     * @return Exif
     */
    public function setVerticalResolution(string $value): Exif
    {
        $this->data[self::VERTICAL_RESOLUTION] = $value;

        return $this;
    }

    /**
     * Returns the software, if it exists
     *
     * @return string|false
     */
    public function getSoftware(): string|false
    {
        if (!isset($this->data[self::SOFTWARE])) {
            return false;
        }

        return $this->data[self::SOFTWARE];
    }

    /**
     * Sets the software
     *
     * @param string $value
     * @return Exif
     */
    public function setSoftware(string $value): Exif
    {
        $this->data[self::SOFTWARE] = trim($value);

        return $this;
    }

    /**
     * Returns the focal length in mm, if it exists
     *
     * @return string|false
     */
    public function getFocalLength(): string|false
    {
        if (!isset($this->data[self::FOCAL_LENGTH])) {
            return false;
        }

        return $this->data[self::FOCAL_LENGTH];
    }

    /**
     * Sets the focal length in mm
     *
     * @param string $value
     * @return Exif
     */
    public function setFocalLength(string $value): Exif
    {
        $this->data[self::FOCAL_LENGTH] = $value;

        return $this;
    }

    /**
     * Returns the creation datetime, if it exists
     *
     * @return DateTime|false
     */
    public function getCreationDate(): DateTime|false
    {
        if (!isset($this->data[self::CREATION_DATE])) {
            return false;
        }

        return $this->data[self::CREATION_DATE];
    }

    /**
     * Sets the creation datetime
     *
     * @param \DateTime $value
     * @return Exif
     */
    public function setCreationDate(DateTime $value): Exif
    {
        $this->data[self::CREATION_DATE] = $value;

        return $this;
    }

    /**
     * Returns the colorspace, if it exists
     *
     * @return string|false
     */
    public function getColorSpace(): string|false
    {
        if (!isset($this->data[self::COLORSPACE])) {
            return false;
        }

        return $this->data[self::COLORSPACE];
    }

    /**
     * Sets the colorspace
     *
     * @param string $value
     * @return Exif
     */
    public function setColorSpace(string $value): Exif
    {
        $this->data[self::COLORSPACE] = $value;

        return $this;
    }

    /**
     * Returns the mimetype, if it exists
     *
     * @return string|false
     */
    public function getMimeType(): string|false
    {
        if (!isset($this->data[self::MIMETYPE])) {
            return false;
        }

        return $this->data[self::MIMETYPE];
    }

    /**
     * Sets the mimetype
     *
     * @param string $value
     * @return Exif
     */
    public function setMimeType(string $value): Exif
    {
        $this->data[self::MIMETYPE] = $value;

        return $this;
    }

    /**
     * Returns the filesize, if it exists
     *
     * @return int|false
     */
    public function getFileSize(): int|false
    {
        if (!isset($this->data[self::FILESIZE])) {
            return false;
        }

        return $this->data[self::FILESIZE];
    }

    /**
     * Sets the filesize
     *
     * @param int $value
     * @return Exif
     */
    public function setFileSize(int $value): Exif
    {
        $this->data[self::FILESIZE] = $value;

        return $this;
    }

    /**
     * Returns the filename, if it exists
     *
     * @return string|false
     */
    public function getFileName(): string|false
    {
        if (!isset($this->data[self::FILENAME])) {
            return false;
        }

        return $this->data[self::FILENAME];
    }

    /**
     * Sets the filename
     *
     * @param string $value
     * @return Exif
     */
    public function setFileName(string $value): Exif
    {
        $this->data[self::FILENAME] = $value;

        return $this;
    }

    /**
     * Returns the orientation, if it exists
     *
     * @return string|false
     */
    public function getOrientation(): string|false
    {
        if (!isset($this->data[self::ORIENTATION])) {
            return false;
        }

        return $this->data[self::ORIENTATION];
    }

    /**
     * Sets the orientation
     *
     * @param string $value
     * @return Exif
     */
    public function setOrientation(string $value): Exif
    {
        $this->data[self::ORIENTATION] = $value;

        return $this;
    }

    /**
     * Returns GPS coordinates, if it exists
     *
     * @return string|false
     */
    public function getGPS(): string|false
    {
        if (!isset($this->data[self::GPS])) {
            return false;
        }

        return $this->data[self::GPS];
    }

    /**
     * Sets the GPS coordinates
     *
     * @param string $value
     * @return Exif
     */
    public function setGPS(string $value): Exif
    {
        $this->data[self::GPS] = $value;

        return $this;
    }

    /**
     * Sets the description value
     *
     * @param string $value
     * @return Exif
     */
    public function setDescription(string $value): Exif
    {
        $this->data[self::DESCRIPTION] = $value;

        return $this;
    }

    /**
     * Returns description, if it exists
     *
     * @return string|false
     */
    public function getDescription(): string|false
    {
        if (!isset($this->data[self::DESCRIPTION])) {
            return false;
        }

        return $this->data[self::DESCRIPTION];
    }


    /**
     * Sets the Make value
     *
     * @param string $value
     * @return Exif
     */
    public function setMake(string $value): Exif
    {
        $this->data[self::MAKE] = $value;

        return $this;
    }

    /**
     * Returns make, if it exists
     *
     * @return string|false
     */
    public function getMake(): string|false
    {
        if (!isset($this->data[self::MAKE])) {
            return false;
        }

        return $this->data[self::MAKE];
    }

    /**
     * Sets the altitude value
     *
     * @param float $value
     * @return Exif
     */
    public function setAltitude(float $value): Exif
    {
        $this->data[self::ALTITUDE] = $value;

        return $this;
    }

    /**
     * Returns altitude, if it exists
     *
     * @return float|false
     */
    public function getAltitude(): float|false
    {
        if (!isset($this->data[self::ALTITUDE])) {
            return false;
        }

        return $this->data[self::ALTITUDE];
    }

    /**
     * Sets the altitude value
     *
     * @param float $value
     * @return Exif
     */
    public function setLongitude(float $value): Exif
    {
        $this->data[self::LONGITUDE] = $value;

        return $this;
    }

    /**
     * Returns altitude, if it exists
     *
     * @return float|false
     */
    public function getLongitude(): float|false
    {
        if (!isset($this->data[self::LONGITUDE])) {
            return false;
        }

        return $this->data[self::LONGITUDE];
    }

    /**
     * Sets the latitude value
     *
     * @param float $value
     * @return Exif
     */
    public function setLatitude(float $value): Exif
    {
        $this->data[self::LATITUDE] = $value;

        return $this;
    }

    /**
     * Returns latitude, if it exists
     *
     * @return float|false
     */
    public function getLatitude(): float|false
    {
        if (!isset($this->data[self::LATITUDE])) {
            return false;
        }

        return $this->data[self::LATITUDE];
    }

    /**
     * Sets the imgDirection value
     *
     * @param float $value
     * @return Exif
     */
    public function setImgDirection(float $value): Exif
    {
        $this->data[self::IMGDIRECTION] = $value;

        return $this;
    }

    /**
     * Returns imgDirection, if it exists
     *
     * @return float|false
     */
    public function getImgDirection(): float|false
    {
        if (!isset($this->data[self::IMGDIRECTION])) {
            return false;
        }

        return $this->data[self::IMGDIRECTION];
    }


    /**
     * Sets the Make value
     *
     * @param string $value
     * @return Exif
     */
    public function setLens(string $value): Exif
    {
        $this->data[self::LENS] = $value;

        return $this;
    }

    /**
     * Returns make, if it exists
     *
     * @return string|false
     */
    public function getLens(): string|false
    {
        if (!isset($this->data[self::LENS])) {
            return false;
        }

        return $this->data[self::LENS];
    }

    /**
     * Sets the content identifier value
     *
     * @param string $value
     * @return Exif
     */
    public function setContentIdentifier(string $value): Exif
    {
        $this->data[self::CONTENTIDENTIFIER] = $value;

        return $this;
    }

    /**
     * Returns content identifier, if it exists
     *
     * @return string|false
     */
    public function getContentIdentifier(): string|false
    {
        if (!isset($this->data[self::CONTENTIDENTIFIER])) {
            return false;
        }

        return $this->data[self::CONTENTIDENTIFIER];
    }


    /**
     * Sets the framerate value
     *
     * @param string $value
     * @return Exif
     */
    public function setFramerate(string $value): Exif
    {
        $this->data[self::FRAMERATE] = $value;

        return $this;
    }

    /**
     * Returns content identifier, if it exists
     *
     * @return string|false
     */
    public function getFramerate(): string|false
    {
        if (!isset($this->data[self::FRAMERATE])) {
            return false;
        }

        return $this->data[self::FRAMERATE];
    }


    /**
     * Sets the duration value
     *
     * @param string $value
     * @return Exif
     */
    public function setDuration(string $value): Exif
    {
        $this->data[self::DURATION] = $value;

        return $this;
    }

    /**
     * Returns duration, if it exists
     *
     * @return string|false
     */
    public function getDuration(): string|false
    {
        if (!isset($this->data[self::DURATION])) {
            return false;
        }
        return $this->data[self::DURATION];
    }

    /**
     * Sets the duration value
     *
     * @param string $value
     * @return Exif
     */
    public function setMicroVideoOffset(string $value): Exif
    {
        $this->data[self::MICROVIDEOOFFSET] = $value;

        return $this;
    }

    /**
     * Returns duration, if it exists
     *
     * @return string|false
     */
    public function getMicroVideoOffset(): string|false
    {
        if (!isset($this->data[self::MICROVIDEOOFFSET])) {
            return false;
        }

        return $this->data[self::MICROVIDEOOFFSET];
    }

    /**
     * Sets the GPano projection type (lower-cased by the mappers)
     *
     * @param string $value
     * @return Exif
     */
    public function setProjectionType(string $value): Exif
    {
        $this->data[self::PROJECTIONTYPE] = $value;

        return $this;
    }

    /**
     * Returns the GPano projection type, if it exists
     * e.g. "equirectangular" for a photo sphere
     *
     * @return string|false
     */
    public function getProjectionType(): string|false
    {
        if (!isset($this->data[self::PROJECTIONTYPE])) {
            return false;
        }

        return $this->data[self::PROJECTIONTYPE];
    }

    /**
     * Sets the GPano UsePanoramaViewer flag
     *
     * @param bool $value
     * @return Exif
     */
    public function setUsePanoramaViewer(bool $value): Exif
    {
        $this->data[self::USEPANORAMAVIEWER] = $value;

        return $this;
    }

    /**
     * Returns the GPano UsePanoramaViewer flag, or null if it does not exist.
     * Unlike the other getters, false is a meaningful value here.
     *
     * @return bool|null
     */
    public function getUsePanoramaViewer(): ?bool
    {
        if (!isset($this->data[self::USEPANORAMAVIEWER])) {
            return null;
        }

        return $this->data[self::USEPANORAMAVIEWER];
    }

    /**
     * Sets the GPano full panorama width, in pixels
     *
     * @param int $value
     * @return Exif
     */
    public function setFullPanoWidthPixels(int $value): Exif
    {
        $this->data[self::FULLPANOWIDTHPIXELS] = $value;

        return $this;
    }

    /**
     * Returns the GPano full panorama width, in pixels, if it exists
     *
     * @return int|false
     */
    public function getFullPanoWidthPixels(): int|false
    {
        if (!isset($this->data[self::FULLPANOWIDTHPIXELS])) {
            return false;
        }

        return $this->data[self::FULLPANOWIDTHPIXELS];
    }

    /**
     * Sets the GPano full panorama height, in pixels
     *
     * @param int $value
     * @return Exif
     */
    public function setFullPanoHeightPixels(int $value): Exif
    {
        $this->data[self::FULLPANOHEIGHTPIXELS] = $value;

        return $this;
    }

    /**
     * Returns the GPano full panorama height, in pixels, if it exists
     *
     * @return int|false
     */
    public function getFullPanoHeightPixels(): int|false
    {
        if (!isset($this->data[self::FULLPANOHEIGHTPIXELS])) {
            return false;
        }

        return $this->data[self::FULLPANOHEIGHTPIXELS];
    }

    /**
     * Sets the GPano left offset of the cropped area, in pixels
     *
     * @param int $value
     * @return Exif
     */
    public function setCroppedAreaLeftPixels(int $value): Exif
    {
        $this->data[self::CROPPEDAREALEFTPIXELS] = $value;

        return $this;
    }

    /**
     * Returns the GPano left offset of the cropped area, in pixels, if it exists
     *
     * @return int|false
     */
    public function getCroppedAreaLeftPixels(): int|false
    {
        if (!isset($this->data[self::CROPPEDAREALEFTPIXELS])) {
            return false;
        }

        return $this->data[self::CROPPEDAREALEFTPIXELS];
    }

    /**
     * Sets the GPano top offset of the cropped area, in pixels
     *
     * @param int $value
     * @return Exif
     */
    public function setCroppedAreaTopPixels(int $value): Exif
    {
        $this->data[self::CROPPEDAREATOPPIXELS] = $value;

        return $this;
    }

    /**
     * Returns the GPano top offset of the cropped area, in pixels, if it exists
     *
     * @return int|false
     */
    public function getCroppedAreaTopPixels(): int|false
    {
        if (!isset($this->data[self::CROPPEDAREATOPPIXELS])) {
            return false;
        }

        return $this->data[self::CROPPEDAREATOPPIXELS];
    }

    /**
     * Sets the GPano cropped area width, in pixels
     *
     * @param int $value
     * @return Exif
     */
    public function setCroppedAreaImageWidthPixels(int $value): Exif
    {
        $this->data[self::CROPPEDAREAIMAGEWIDTHPIXELS] = $value;

        return $this;
    }

    /**
     * Returns the GPano cropped area width, in pixels, if it exists
     *
     * @return int|false
     */
    public function getCroppedAreaImageWidthPixels(): int|false
    {
        if (!isset($this->data[self::CROPPEDAREAIMAGEWIDTHPIXELS])) {
            return false;
        }

        return $this->data[self::CROPPEDAREAIMAGEWIDTHPIXELS];
    }

    /**
     * Sets the GPano cropped area height, in pixels
     *
     * @param int $value
     * @return Exif
     */
    public function setCroppedAreaImageHeightPixels(int $value): Exif
    {
        $this->data[self::CROPPEDAREAIMAGEHEIGHTPIXELS] = $value;

        return $this;
    }

    /**
     * Returns the GPano cropped area height, in pixels, if it exists
     *
     * @return int|false
     */
    public function getCroppedAreaImageHeightPixels(): int|false
    {
        if (!isset($this->data[self::CROPPEDAREAIMAGEHEIGHTPIXELS])) {
            return false;
        }

        return $this->data[self::CROPPEDAREAIMAGEHEIGHTPIXELS];
    }

    /**
     * Sets the sublocation value
     *
     * @param string $value
     * @return Exif
     */
    public function setSublocation(string $value): Exif
    {
        $this->data[self::SUBLOCATION] = $value;

        return $this;
    }

    /**
     * Returns sublocation, if it exists
     *
     * @return string|false
     */
    public function getSublocation(): string|false
    {
        if (!isset($this->data[self::SUBLOCATION])) {
            return false;
        }

        return $this->data[self::SUBLOCATION];
    }

    /**
     * Sets the city value
     *
     * @param string $value
     * @return Exif
     */
    public function setCity(string $value): Exif
    {
        $this->data[self::CITY] = $value;

        return $this;
    }

    /**
     * Returns city, if it exists
     *
     * @return string|false
     */
    public function getCity(): string|false
    {
        if (!isset($this->data[self::CITY])) {
            return false;
        }

        return $this->data[self::CITY];
    }

    /**
     * Sets the state value
     *
     * @param string $value
     * @return Exif
     */
    public function setState(string $value): Exif
    {
        $this->data[self::STATE] = $value;

        return $this;
    }

    /**
     * Returns state, if it exists
     *
     * @return string|false
     */
    public function getState(): string|false
    {
        if (!isset($this->data[self::STATE])) {
            return false;
        }

        return $this->data[self::STATE];
    }

    /**
     * Sets the country value
     *
     * @param string $value
     * @return Exif
     */
    public function setCountry(string $value): Exif
    {
        $this->data[self::COUNTRY] = $value;

        return $this;
    }

    /**
     * Returns country, if it exists
     *
     * @return string|false
     */
    public function getCountry(): string|false
    {
        if (!isset($this->data[self::COUNTRY])) {
            return false;
        }

        return $this->data[self::COUNTRY];
    }

    /**
     * Sets the XMP metadata
     *
     * @param Xmp $value
     * @return Exif
     */
    public function setXmp(Xmp $value): Exif
    {
        $this->xmp = $value;

        return $this;
    }

    /**
     * Returns the XMP metadata of the file (title, keywords, rating,
     * Lightroom edit…), if it has any. Set by \PHPExif\Reader\Reader.
     *
     * @return Xmp|false
     */
    public function getXmp(): Xmp|false
    {
        return $this->xmp;
    }
}
