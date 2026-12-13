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

echo 'Title: ' . ($exif->title ?? 'untitled') . PHP_EOL;
```

### The metadata

`read()` returns a `\PHPExif\Exif` object: a read-only object whose public
properties hold the metadata. A property is `null` when the file does not
have it:

```php
<?php
$exif->title;           // "Morning Glory Pool"
$exif->camera;          // "NIKON D90"
$exif->creationDate;    // DateTime
$exif->keywords;        // ["Yellowstone", "USA"]
$exif->latitude;        // 44.5251
$exif->exposure;        // "1/320"
$exif->exposureSeconds(); // 0.003125
$exif->rawData;         // the data as the adapter read it
$exif->toArray();       // the fields that have a value: ["title" => "Morning Glory Pool", …]
```

The object cannot be changed. `with()` returns a copy with some fields
changed (`null` removes a value), and `Exif::fromArray()` builds one from an
array keyed by field. The `Exif` constants are the names of the fields:

```php
<?php
use PHPExif\Exif;

$exif = $exif->with([Exif::TITLE => 'Sunrise', Exif::KEYWORDS => null]);

// e.g. complete the metadata of a video with that of its sidecar
$exif = $exif->with(array_diff_key($sidecar->toArray(), $exif->toArray()));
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

echo 'Title: ' . ($exif->title ?? 'untitled') . PHP_EOL;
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
as `microVideoOffset`, whatever the adapter:

```php
<?php
$reader = \PHPExif\Reader\Reader::factory(\PHPExif\Enum\ReaderType::NATIVE);
$exif = $reader->read('/path/to/PXL_20261015_222940892.MP.jpg');

$videoLength = $exif->microVideoOffset; // null if the file has no video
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

$xmp = $exif->xmp; // null if the file has no XMP
if ($xmp !== null) {
    $rating = $xmp->rating;                     // 1 to 5 stars, 0 unrated, -1 rejected
    $label = $xmp->label;                       // colour label, e.g. "Red"
    $tags = $xmp->hierarchicalKeywords;         // ["Places|France|Paris", …]
    $properties = $xmp->rawData;                // every property: ["dc:title" => ["x-default" => "…"], …]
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
corrupt, too large, or cannot be read, `$exif->xmp` is null and the EXIF
data is returned as the adapter read it. A file that cannot be read is
[logged](#logging) as a warning. Packets of more than 100,000 XML
elements and attributes are ignored, so a crafted file cannot exhaust the
memory of the process.

### Lightroom edits

The Lightroom / Camera Raw develop settings (`crs` namespace) of a photo
exported with its metadata, or of a raw file with its sidecar, are given by
`\PHPExif\LightroomEdit`:

```php
<?php
$edit = $exif->xmp?->lightroomEdit; // null if there is no edit

$edit->processVersion;          // "15.4"
$edit->exposure;                // 0.47
$edit->contrast;                // 51
$edit->toneCurves->master;      // [ToneCurvePoint(input: 0, output: 27), …, ToneCurvePoint(input: 255, output: 253)]
$edit->hsl->red->saturation;    // -21
$edit->colorGrading->shadowHue; // 194
$edit->crop->bottom;            // 0.85 (top, left, bottom, right and angle)

$local = $edit->localAdjustments; // masks, brushes, gradients, spot removal; null if none
$local->maskGroups[0]->name;    // "Darken Background"
$local->maskGroups[0]->exposure; // -0.125
$local->maskGroups[0]->masks[0]->type; // "Mask/Image", an AI mask
$local->spots;                  // [Spot(type: "heal", …), …]

$edit->settings;                // every setting, typed: ["Exposure2012" => 0.47, "HasCrop" => true, …]
$edit->rawSettings;             // every setting, as written: ["Exposure2012" => "+0.47", …]
```

Groups of settings, like the crop, the HSL adjustments, the tone curves or
the local adjustments, are objects of the `\PHPExif\LightroomEdit` namespace
(`Crop`, `Hsl`, `ToneCurves`, `LocalAdjustments`…). Such an object is null when
the photo has none of its settings, and one of its properties is null when the
photo lacks that setting. The local adjustments are listed by tool: masks of
the masking panel (Lightroom 11 and later), brushes, linear and radial
gradients, and spots; the shape of their masks (brush dabs, gradient
positions…) is left in `$edit->settings`.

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

## Upgrading from 1.x ##

Version 2 replaces the getters and setters of `Exif`, `Xmp` and
`LightroomEdit` with read-only public properties.

* `$exif->getTitle()` becomes `$exif->title`, and so on for every getter.
  A missing value is `null`, no longer `false`:
  `$exif->getTitle() !== false ? $exif->getTitle() : null` is now `$exif->title`.
* Renamed: `getGPS()` → `gps`, `getJobtitle()` → `jobTitle`,
  `getExposureMilliseconds()` (which returned seconds) → `exposureSeconds()`,
  `getXmp()` → `xmp`, `getLightroomEdit()` → `lightroomEdit`,
  `isMonochrome()` → `isMonochrome`, `hasLocalAdjustments()` → `hasLocalAdjustments`,
  `getSettings()` → `settings`, `getRawSettings()` → `rawSettings`, and
  `getToneCurve($channel)` → `toneCurves[$channel]`.
* `getData()` becomes `toArray()`, and `getRawData()` becomes `rawData`.
  `setData()`, `setRawData()` and the setters are replaced by `with()`,
  `withXmp()` and `Exif::fromArray()`.
* The keys of `toArray()` (the values of the constants) are the names of the
  properties, in camelCase: `MimeType` → `mimeType`, `creationdate` →
  `creationDate`, `ColorSpace` → `colorSpace`, `FileSize` → `fileSize`,
  `FileName` → `fileName`, `Orientation` → `orientation`, `Sublocation` →
  `sublocation`, `MicroVideoOffset` → `microVideoOffset`, and the GPano
  fields (`ProjectionType` → `projectionType`…). Code that uses the constants
  (`Exif::MIMETYPE`) is not affected, except `Exif::FOCAL_DISTANCE`: it held
  the focus distance (the distance to the subject, `getFocusDistance()`), not
  anything related to the focal length, and is renamed `Exif::FOCUS_DISTANCE`
  (`focusDistance`). The focal length is still `Exif::FOCAL_LENGTH` (`focalLength`).
* `Exif`, `Xmp` and `LightroomEdit` are final.
* The focus distance, read by the native and exiftool adapters, was never set
  in 1.x (`getFocusDistance()` always returned false); it now is.
