<?php

namespace PHPExif\Reader;

use PHPExif\Adapter\Exiftool as ExiftoolAdapter;
use PHPExif\Adapter\FFprobe as FFprobeAdapter;
use PHPExif\Adapter\ImageMagick as ImageMagickAdapter;
use PHPExif\Adapter\Native as NativeAdapter;
use PHPExif\Contracts\AdapterInterface;
use PHPExif\Contracts\ReaderInterface;
use PHPExif\Exif;
use PHPExif\Enum\ReaderType;
use PHPExif\Hydrator\Mutator;
use PHPExif\MotionPhoto\MotionPhotoLocator;
use PHPExif\Xmp;
use PHPExif\Xmp\XmpReader;

/**
 * PHP Exif Reader
 *
 * Responsible for all the read operations on a file's EXIF metadata
 *
 * @category    PHPExif
 * @package     Reader
 */
class Reader implements ReaderInterface
{
    /**
     * Reader constructor
     *
     * @param AdapterInterface $adapter
     * @param bool $xmpSidecar also read the XMP sidecar of the file (photo.jpg.xmp or photo.xmp)
     */
    public function __construct(
        protected readonly AdapterInterface $adapter,
        protected readonly bool $xmpSidecar = false,
    ) {
    }

    /**
     * Factory for the reader
     *
     * @param ReaderType $type
     * @param string $path
     * @param bool $xmpSidecar also read the XMP sidecar of the file (photo.jpg.xmp or photo.xmp)
     * @return Reader
     */
    public static function factory(ReaderType $type, string $path = '', bool $xmpSidecar = false): Reader
    {
        $adapter = match ($type) {
            ReaderType::NATIVE => new NativeAdapter(),
            ReaderType::EXIFTOOL => new ExiftoolAdapter(path: $path),
            ReaderType::FFPROBE => new FFProbeAdapter(path: $path),
            ReaderType::IMAGICK => new ImageMagickAdapter(),
        };

        return new Reader($adapter, $xmpSidecar);
    }

    /**
     * Reads & parses the EXIF data from given file
     *
     * When the adapter reports no `MicroVideoOffset`, the video of a Google
     * Motion Photo (legacy or Motion Photo 1.0 format) is located from the
     * file itself, so every adapter reports it the same way.
     *
     * The XMP metadata is read from the file itself too, whatever the
     * adapter, and is available from {@see Exif::getXmp()}. Its values fill
     * the fields the adapter left empty; keywords are merged.
     *
     * Neither the motion photo nor the XMP can cost the EXIF data: should
     * reading them fail, the data is returned as the adapter read it.
     *
     * @param string $file
     * @return Exif Instance of Exif object with data
     * @throws PhpExifReaderException If the EXIF data could not be read
     */
    public function read(string $file): Exif
    {
        $exif = $this->adapter->getExifFromFile($file);
        $this->complete($exif, $file, $this->addMotionPhotoVideo(...));
        $this->complete($exif, $file, $this->addXmp(...));

        return $exif;
    }

    /**
     * Runs a step that completes the data of the adapter from the file
     * itself. If it fails, whatever the error, the data is put back as it
     * was before the step.
     *
     * @param \Closure(Exif, string): void $step
     */
    private function complete(Exif $exif, string $file, \Closure $step): void
    {
        $data = $exif->getData();
        try {
            $step($exif, $file);
        } catch (\Throwable) {
            $exif->setData($data);
        }
    }

    /**
     * The XMP is attached last, so a failure while filling the gaps leaves none.
     */
    private function addXmp(Exif $exif, string $file): void
    {
        $xmp = XmpReader::fromFile($file, $this->xmpSidecar);
        if ($xmp !== null) {
            $this->fillGapsFromXmp($exif, $xmp);
            $exif->setXmp($xmp);
        }
    }

    private function addMotionPhotoVideo(Exif $exif, string $file): void
    {
        if ($exif->getMicroVideoOffset() !== false) {
            return;
        }

        $videoLength = MotionPhotoLocator::locate($file);
        if ($videoLength > 0) {
            $exif->setMicroVideoOffset((string) $videoLength);
        }
    }

    /**
     * Sets the fields the adapter left empty to their XMP value, and adds
     * the XMP keywords to those of the adapter. The position is taken as a
     * whole: from XMP only if the adapter found neither latitude nor longitude.
     */
    private function fillGapsFromXmp(Exif $exif, Xmp $xmp): void
    {
        $data = $exif->getData();
        $hasPosition = isset($data[Exif::LATITUDE]) || isset($data[Exif::LONGITUDE]);
        $gaps = [];
        foreach ($xmp->getData() as $field => $value) {
            $isPosition = in_array($field, [Xmp::LATITUDE, Xmp::LONGITUDE, Xmp::GPS], true);
            $isGap = in_array($field, Xmp::EXIF_FIELDS, true) && !isset($data[$field]);
            if ($isGap && !($isPosition && $hasPosition)) {
                $gaps[$field] = $value;
            }
        }

        $keywords = $xmp->getKeywords();
        if ($keywords !== false && isset($data[Exif::KEYWORDS])) {
            $adapterKeywords = array_filter($data[Exif::KEYWORDS], is_string(...));
            $gaps[Exif::KEYWORDS] = array_values(array_unique(array_merge($adapterKeywords, $keywords)));
        }

        (new Mutator())->hydrate($exif, $gaps);
    }
}
