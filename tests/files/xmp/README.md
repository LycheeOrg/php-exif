# XMP fixtures

- `lightroom.jpg`: a Lightroom Classic 7.5 export (Canon EOS Kiss M), shrunk to
  120×80. Its EXIF, IPTC and XMP blocks are the original ones, copied verbatim:

  ```sh
  convert original.jpg -resize 120x80 -strip -quality 80 lightroom.jpg
  exiftool -overwrite_original -tagsfromfile original.jpg -exif -photoshop -xmp lightroom.jpg
  exiftool -overwrite_original -tagsfromfile original.jpg -iptc lightroom.jpg
  ```

- `lightroom.xmp`: the sidecar of the original photo, written by Exiv2. It holds
  the `tiff:*` and `exif:*` properties that the embedded packet lacks.

- `lightroom-15.jpg`: a Lightroom Classic 15.6 export (Camera Raw 18.7, process
  version 15.4, Canon EOS R5) with an AI mask ("Darken Background"), shrunk the
  same way.

Personal data was removed from these three files: serial numbers of the camera
and lens, and the photographer's name (replaced by "Lychee Example"). The EXIF
and IPTC fields were deleted with exiftool; in the XMP packets, the attributes
were overwritten with spaces and the name with a string of the same length, so
the packets keep the exact layout Lightroom wrote:

```sh
exiftool -IFD0:Artist= -IFD0:Copyright= -ExifIFD:OwnerName= -ExifIFD:SerialNumber= \
    -ExifIFD:LensSerialNumber= -IPTC:By-line= -IPTC:CopyrightNotice= lightroom-15.jpg
```

- `sample.*`, `sample-le.tif`, `sample-be.tif`: a 16×16 image in every container
  format, holding the packet of `sample-source.xmp`, written by exiftool:

  ```sh
  convert -size 16x16 xc:'#336699' base.png   # also .webp, .avif, .heic, and .tif
                                              # with -define tiff:endian=lsb|msb
  ffmpeg -f lavfi -i color=c=blue:s=16x16:d=0.04 -frames:v 1 -pix_fmt yuv420p base.mp4  # and base.mov
  exiftool -o sample.png '-xmp<=sample-source.xmp' base.png
  ```

  Where the XMP ends up: PNG `iTXt` chunk, WebP `XMP ` chunk, TIFF tag 700,
  HEIC/AVIF `mime` item of the `meta` box, MP4 top-level `uuid` box,
  MOV `moov/udta/XMP_` box.

- `extended.jpg`: `sample-source.xmp` plus a `crs:RetouchInfo` of 600 items,
  too large for one JPEG segment, so exiftool writes it as extended XMP
  (`xmpNote:HasExtendedXMP`, two extra APP1 segments). Written tag by tag, as
  exiftool does not split a block:

  ```sh
  exiftool -o extended.jpg -tagsfromfile extended.xmp '-xmp:all' base.jpg
  ```
