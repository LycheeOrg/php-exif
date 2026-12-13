## Usage ##

### Using factory method

```php
<?php
// reader with Native adapter
$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::NATIVE);

// reader with Exiftool adapter
//$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::EXIFTOOL);

// reader with FFmpeg/FFprobe adapter
//$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::FFPROBE);

// reader with Imagick adapter
//$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::IMAGICK);

$exif = $reader->read('/path/to/file');

echo 'Title: ' . $exif->getTitle() . PHP_EOL;
```

### Using custom options

```php
<?php
$adapter = new \PHPExif\Adapter\Exiftool(
    array(
        'toolPath'  => '/path/to/exiftool',
    )
);
$reader = new \PHPExif\Reader\Reader($adapter);

$exif = $reader->read('/path/to/file');

echo 'Title: ' . $exif->getTitle() . PHP_EOL;
```

### Logging

The reader recovers from some errors on its own: a motion photo or XMP
metadata that cannot be read, a missing or crashing tool, a corrupt IPTC
block… The EXIF data is then returned without the part that failed. To
know what failed, and why, give the reader a [PSR-3](https://www.php-fig.org/psr/psr-3/)
logger, e.g. Monolog or the logger of Laravel or Symfony:

```php
<?php
$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::EXIFTOOL, logger: $logger);
// or
$reader = new \PHPExif\Reader\Reader(new \PHPExif\Adapter\Native(), logger: $logger);
```

The reader gives it to its adapter. The errors the reader recovers from are
logged as warnings, the exception that caused them under the `exception`
key of the context:

* the motion photo or the XMP of the file, or its sidecar, could not be read;
* exiftool failed or wrote to its standard error: its exit code and error
  output are logged, e.g. `Error: File not found - /path/to/file.jpg`;
* the exiftool or ffprobe binary could not be found.

Expected failures are logged at the debug level: the Native adapter cannot
read the EXIF data (with the reason given by `exif_read_data`) or the size of
the file, or the IPTC data cannot be parsed. The FFprobe adapter gives the
logger to php-ffmpeg too, which logs each ffprobe command it runs at the info
level, and its failures as errors.

Errors that make reading fail are thrown, not logged.

Without a logger, nothing is logged. An adapter can also be given a logger of
its own, with `setLogger()`; the XMP and motion photo readers take one as their
last argument:

```php
<?php
$xmp = \PHPExif\Xmp\XmpReader::fromFile('/path/to/file.jpg', withSidecar: true, logger: $logger);
$videoLength = \PHPExif\MotionPhoto\MotionPhotoLocator::locate('/path/to/file.jpg', $logger);
```

### Google Motion Photos

A Google Motion Photo is a JPEG with a short video appended to it. The reader
reports the length of that video, in bytes counted from the end of the file,
as `MicroVideoOffset`, whatever the adapter:

```php
<?php
$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::NATIVE);
$exif = $reader->read('/path/to/PXL_20261015_222940892.MP.jpg');

$videoLength = $exif->getMicroVideoOffset(); // false if the file has no video
```

Both formats are supported: the legacy `GCamera:MicroVideoOffset` (Android 10
and earlier) and Motion Photo 1.0 (`GCamera:MotionPhoto` with a
`Container:Directory`, Android 11 and later, Ultra HDR files included). The
XMP is read from the JPEG itself by `\PHPExif\MotionPhoto\MotionPhotoLocator`,
which can also be used on its own:

```php
<?php
$videoLength = \PHPExif\MotionPhoto\MotionPhotoLocator::locate('/path/to/file.jpg'); // 0 if none
```

### XMP metadata

The reader also reads the XMP metadata of the file, whatever the adapter,
from the file itself: JPEG (extended XMP included), PNG, WebP, TIFF and
TIFF-based raw files (DNG, CR2, NEF, ARW…), HEIF/HEIC/AVIF, MP4, MOV and CR3.
It is available as a `\PHPExif\Xmp` object:

```php
<?php
$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::NATIVE);
$exif = $reader->read('/path/to/file.jpg');

$xmp = $exif->getXmp(); // false if the file has no XMP
if ($xmp !== false) {
    $rating = $xmp->getRating();                // 1 to 5 stars, 0 unrated, -1 rejected
    $label = $xmp->getLabel();                  // colour label, e.g. "Red"
    $tags = $xmp->getHierarchicalKeywords();    // ["Places|France|Paris", …]
    $properties = $xmp->getRawData();           // every property: ["dc:title" => ["x-default" => "…"], …]
}
```

The fields that the EXIF adapter left empty (title, description, keywords,
author, copyright, location, date, GPS, camera, lens, exposure…) are filled
from the XMP; values from EXIF and IPTC are kept. Keywords are merged.

XMP sidecars, as written by Lightroom, Camera Raw, darktable or digiKam
(`photo.jpg.xmp` or `photo.xmp`, next to the file), are read on request. The
sidecar wins over the XMP embedded in the file:

```php
<?php
$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::EXIFTOOL, xmpSidecar: true);
// or
$reader = new \PHPExif\Reader\Reader(new \PHPExif\Adapter\Native(), xmpSidecar: true);
```

XMP can also be read without the EXIF data, from a file or from a string:

```php
<?php
$xmp = \PHPExif\Xmp\XmpReader::fromFile('/path/to/file.dng', withSidecar: true); // null if none
$xmp = \PHPExif\Xmp\XmpReader::fromString(file_get_contents('/path/to/file.xmp'));
```

Reading XMP requires the `xml` extension; without it, no XMP is read.

Reading XMP never makes reading the EXIF data fail: if the XMP of a file is
corrupt, too large, or cannot be read, `getXmp()` returns false and the EXIF
data is returned as the adapter read it. A file that cannot be read is
[logged](#logging) as a warning. Packets of more than 100,000 XML
elements and attributes are ignored, so a crafted file cannot exhaust the
memory of the process.

### Lightroom edits

The Lightroom / Camera Raw develop settings (`crs` namespace) of a photo
exported with its metadata, or of a raw file with its sidecar, are given by
`\PHPExif\Xmp\LightroomEdit`:

```php
<?php
$xmp = $exif->getXmp();
$edit = $xmp === false ? false : $xmp->getLightroomEdit(); // false if there is no edit

$edit->getProcessVersion();     // "15.4"
$edit->getExposure();           // 0.47
$edit->getContrast();           // 51
$edit->getToneCurve();          // [[0, 27], [46, 41], …, [255, 253]]
$edit->getHsl();                // ["red" => ["hue" => 10, "saturation" => -21, "luminance" => 0], …]
$edit->getColorGrading();       // ["shadowHue" => 194, "shadowSaturation" => 11, …]
$edit->getCrop();               // ["top" => 0.0, "left" => 0.0, "bottom" => 0.85, "right" => 0.85, "angle" => 0.0]
$edit->hasLocalAdjustments();   // masks, brushes, gradients, spot removal

$edit->getSettings();           // every setting, typed: ["Exposure2012" => 0.47, "HasCrop" => true, …]
$edit->getRawSettings();        // every setting, as written: ["Exposure2012" => "+0.47", …]
```

The edit can be saved as a develop preset to import into Lightroom or
Camera Raw. AI masks (subject, sky, background, people…) are kept, like in
Lightroom's adaptive presets: Lightroom computes them again for each photo.
Settings tied to the photo are left out: crop, brush, gradient and range
masks (with the whole correction they belong to), spot removal, Upright
guides, the exact lens profile, an "As Shot" white balance:

```php
<?php
file_put_contents('/path/to/My look.xmp', $edit->toPreset('My look', 'My presets'));
```
