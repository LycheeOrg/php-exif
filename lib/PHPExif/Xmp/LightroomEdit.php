<?php

namespace PHPExif\Xmp;

use function Safe\preg_match;

/**
 * The Lightroom / Adobe Camera Raw develop settings of a photo: the `crs`
 * namespace of its XMP, written by Lightroom in exported files (when the
 * export includes all metadata), in sidecars of raw files and in DNG files.
 *
 * The getters read the settings of the current process versions (2012 and
 * later, i.e. Lightroom 4 onwards); those of older process versions
 * (`Exposure`, `Contrast`, `Brightness`…) are in {@see getSettings()} only.
 * A getter returns false when the photo has none of its settings.
 *
 * @phpstan-import-type XmpValue from XmpParser
 */
final class LightroomEdit
{
    public const PREFIX = 'crs';

    public const CHANNEL_MASTER = 'master';
    public const CHANNEL_RED = 'red';
    public const CHANNEL_GREEN = 'green';
    public const CHANNEL_BLUE = 'blue';

    /**
     * The colours of the HSL / Color Mixer and B&W Mixer panels.
     *
     * @var list<string>
     */
    public const COLORS = ['red', 'orange', 'yellow', 'green', 'aqua', 'blue', 'purple', 'magenta'];

    /**
     * Settings that describe this photo rather than a look, left out of presets:
     * crop, local adjustments of the older kinds (brushes and gradients), spot
     * removal, the exact lens and camera profiles matched, digests and bookkeeping.
     * The masks of the current kind are filtered: see {@see adaptiveCorrections()}.
     */
    private const NOT_IN_PRESET = [
        'AlreadyApplied', 'AutoToneDigest', 'AutoToneDigestNoSat', 'CameraProfileDigest',
        'CircularGradientBasedCorrections', 'Converter', 'CropAngle', 'CropBottom', 'CropConstrainToUnitSquare',
        'CropConstrainToWarp', 'CropHeight', 'CropLeft', 'CropRight', 'CropTop', 'CropUnit', 'CropUnits',
        'CropWidth', 'DepthBasedCorrections', 'DepthMapInfo', 'DNGIgnoreSidecars', 'GradientBasedCorrections',
        'HasCrop', 'HasSettings', 'JPEGHandling', 'LensBlur', 'LensProfileDigest', 'LensProfileFilename',
        'LensProfileIsEmbedded', 'LensProfileName', 'PaintBasedCorrections',
        'RawFileName', 'RedEyeInfo', 'RetouchAreas', 'RetouchInfo', 'TIFFHandling', 'ToggleStyleDigest',
        // Preset header, written anew
        'CameraModelRestriction', 'Cluster', 'ContactInfo', 'Copyright', 'Description', 'Group', 'Name',
        'PresetType', 'ShortName', 'SortName', 'SupportsAmount', 'SupportsColor', 'SupportsHighDynamicRange',
        'SupportsMonochrome', 'SupportsNormalDynamicRange', 'SupportsOutputReferred', 'SupportsSceneReferred',
        'UUID',
    ];

    /**
     * Prefixes of settings left out of presets: Upright guides and
     * transforms computed for this photo, the lens the profile was matched to.
     */
    private const NOT_IN_PRESET_PREFIXES = ['Upright', 'LensProfileMatchKey', 'NegativeCache'];

    /**
     * The corrections of the masking panel (Lightroom 11 and later).
     */
    private const MASK_GROUPS = 'MaskGroupBasedCorrections';

    /**
     * Type of the AI masks: subject, sky, background, people, landscape…
     * Lightroom computes them anew for each photo, unlike brushes,
     * gradients and range masks, which are tied to this photo.
     */
    private const AI_MASK = 'Mask/Image';

    /**
     * Fields of an AI mask identifying the mask computed for this photo.
     * Lightroom's own presets store AI masks without them, and computes the
     * mask again for the photo the preset is applied to.
     */
    private const AI_MASK_DIGESTS = ['crs:MaskDigest', 'crs:InputDigest', 'crs:LocalInputDigest'];

    /**
     * White balance modes whose temperature and tint are those of this photo.
     */
    private const PHOTO_WHITE_BALANCES = ['As Shot', 'Auto'];
    private const WHITE_BALANCE_VALUES = ['Temperature', 'Tint', 'IncrementalTemperature', 'IncrementalTint'];

    /**
     * Settings kept as strings by {@see getSettings()} even if they look like
     * numbers: versions, digests, identifiers, names.
     */
    private const TEXT_SETTING = '/(Version|Digest|UUID|ID|Name|Filename)$/';

    private const TONE_CURVES = [
        self::CHANNEL_MASTER => 'ToneCurvePV2012',
        self::CHANNEL_RED => 'ToneCurvePV2012Red',
        self::CHANNEL_GREEN => 'ToneCurvePV2012Green',
        self::CHANNEL_BLUE => 'ToneCurvePV2012Blue',
    ];

    private const LOCAL_ADJUSTMENTS = [
        'PaintBasedCorrections',
        'GradientBasedCorrections',
        'CircularGradientBasedCorrections',
        'MaskGroupBasedCorrections',
        'RetouchAreas',
        // Spot removal of Lightroom 4 to 7, before RetouchAreas
        'RetouchInfo',
    ];

    /**
     * @var array<array-key, mixed>|null {@see getSettings()}, computed once
     */
    private ?array $normalized = null;

    /**
     * @param array<string, XmpValue> $settings the crs properties as written, keyed by local name
     */
    public function __construct(private readonly array $settings)
    {
    }

    /**
     * @param array<string, XmpValue> $properties XMP properties keyed by qualified name
     * @return self|null null if there is no crs property
     */
    public static function fromXmpProperties(array $properties): ?self
    {
        $settings = [];
        $prefix = self::PREFIX . ':';
        foreach ($properties as $name => $value) {
            if (str_starts_with($name, $prefix)) {
                $settings[substr($name, strlen($prefix))] = $value;
            }
        }

        return $settings === [] ? null : new self($settings);
    }

    /**
     * Every setting as written, keyed by local name: "Exposure2012" => "+0.47".
     * Fields of structures keep their qualified name ("crs:Amount").
     *
     * @return array<string, XmpValue>
     */
    public function getRawSettings(): array
    {
        return $this->settings;
    }

    /**
     * Every setting, keyed by local name, structure fields included, with
     * values typed: "+0.47" => 0.47, "+19" => 19, "True" => true. Versions,
     * digests, identifiers and names stay strings; arrays stay arrays.
     *
     * @return array<array-key, mixed>
     */
    public function getSettings(): array
    {
        return $this->normalized ??= self::normalizeAll($this->settings);
    }

    /**
     * Returns the version of Camera Raw that wrote the settings (crs:Version), e.g. "15.0"
     */
    public function getCameraRawVersion(): string|false
    {
        return $this->text('Version');
    }

    /**
     * Returns the process version (crs:ProcessVersion), e.g. "11.0"
     */
    public function getProcessVersion(): string|false
    {
        return $this->text('ProcessVersion');
    }

    /**
     * Returns the camera profile (crs:CameraProfile), e.g. "Adobe Standard"
     */
    public function getCameraProfile(): string|false
    {
        return $this->text('CameraProfile');
    }

    /**
     * Returns the profile applied on top of the camera profile (crs:Look),
     * e.g. ["name" => "Adobe Color", "amount" => 1.0]
     *
     * @return array{name: string, amount: float}|false
     */
    public function getLook(): array|false
    {
        $look = $this->settings['Look'] ?? null;
        $name = is_array($look) ? ($look[self::PREFIX . ':Name'] ?? null) : null;
        if (!is_string($name) || trim($name) === '') {
            return false;
        }
        $amount = $look[self::PREFIX . ':Amount'] ?? '1';

        return ['name' => trim($name), 'amount' => is_numeric($amount) ? (float) $amount : 1.0];
    }

    /**
     * Returns whether the photo is converted to black & white (crs:ConvertToGrayscale)
     */
    public function isMonochrome(): bool
    {
        return $this->bool('ConvertToGrayscale') === true;
    }

    /**
     * Returns the white balance mode (crs:WhiteBalance): "As Shot", "Auto", "Custom", "Daylight"…
     */
    public function getWhiteBalance(): string|false
    {
        return $this->text('WhiteBalance');
    }

    /**
     * Returns the white balance temperature in Kelvin (crs:Temperature), set on raw files
     */
    public function getTemperature(): int|false
    {
        return $this->int('Temperature');
    }

    /**
     * Returns the white balance tint (crs:Tint), set on raw files
     */
    public function getTint(): int|false
    {
        return $this->int('Tint');
    }

    /**
     * Returns the relative white balance temperature, -100 to 100 (crs:IncrementalTemperature),
     * set on JPEG, TIFF and other non-raw files
     */
    public function getIncrementalTemperature(): int|false
    {
        return $this->int('IncrementalTemperature');
    }

    /**
     * Returns the relative white balance tint, -100 to 100 (crs:IncrementalTint),
     * set on JPEG, TIFF and other non-raw files
     */
    public function getIncrementalTint(): int|false
    {
        return $this->int('IncrementalTint');
    }

    /**
     * Returns the exposure in EV, -5 to 5 (crs:Exposure2012)
     */
    public function getExposure(): float|false
    {
        return $this->float('Exposure2012');
    }

    /**
     * Returns the contrast, -100 to 100 (crs:Contrast2012)
     */
    public function getContrast(): int|false
    {
        return $this->int('Contrast2012');
    }

    /**
     * Returns the highlights, -100 to 100 (crs:Highlights2012)
     */
    public function getHighlights(): int|false
    {
        return $this->int('Highlights2012');
    }

    /**
     * Returns the shadows, -100 to 100 (crs:Shadows2012)
     */
    public function getShadows(): int|false
    {
        return $this->int('Shadows2012');
    }

    /**
     * Returns the whites, -100 to 100 (crs:Whites2012)
     */
    public function getWhites(): int|false
    {
        return $this->int('Whites2012');
    }

    /**
     * Returns the blacks, -100 to 100 (crs:Blacks2012)
     */
    public function getBlacks(): int|false
    {
        return $this->int('Blacks2012');
    }

    /**
     * Returns the texture, -100 to 100 (crs:Texture)
     */
    public function getTexture(): int|false
    {
        return $this->int('Texture');
    }

    /**
     * Returns the clarity, -100 to 100 (crs:Clarity2012)
     */
    public function getClarity(): int|false
    {
        return $this->int('Clarity2012');
    }

    /**
     * Returns the dehaze, -100 to 100 (crs:Dehaze)
     */
    public function getDehaze(): float|false
    {
        return $this->float('Dehaze');
    }

    /**
     * Returns the vibrance, -100 to 100 (crs:Vibrance)
     */
    public function getVibrance(): int|false
    {
        return $this->int('Vibrance');
    }

    /**
     * Returns the saturation, -100 to 100 (crs:Saturation)
     */
    public function getSaturation(): int|false
    {
        return $this->int('Saturation');
    }

    /**
     * Returns the name of the point tone curve (crs:ToneCurveName2012): "Linear", "Custom"…
     */
    public function getToneCurveName(): string|false
    {
        return $this->text('ToneCurveName2012');
    }

    /**
     * Returns the points of a point tone curve (crs:ToneCurvePV2012, …Red, …Green, …Blue),
     * input then output level, 0 to 255: [[0, 0], [128, 140], [255, 255]]
     *
     * @param string $channel one of the CHANNEL_* constants
     * @return list<array{int, int}>|false
     */
    public function getToneCurve(string $channel = self::CHANNEL_MASTER): array|false
    {
        $curve = $this->settings[self::TONE_CURVES[$channel] ?? ''] ?? null;
        if (!is_array($curve)) {
            return false;
        }

        $points = [];
        foreach ($curve as $point) {
            $coordinates = is_string($point) ? array_map('trim', explode(',', $point)) : [];
            if (count($coordinates) === 2 && ctype_digit($coordinates[0]) && ctype_digit($coordinates[1])) {
                $points[] = [(int) $coordinates[0], (int) $coordinates[1]];
            }
        }

        return $points === [] ? false : $points;
    }

    /**
     * Returns the parametric tone curve (crs:Parametric*): shadows, darks,
     * lights, highlights (-100 to 100) and the shadowSplit, midtoneSplit
     * and highlightSplit positions
     *
     * @return array<string, int>|false
     */
    public function getParametricCurve(): array|false
    {
        return $this->ints([
            'shadows' => 'ParametricShadows',
            'darks' => 'ParametricDarks',
            'lights' => 'ParametricLights',
            'highlights' => 'ParametricHighlights',
            'shadowSplit' => 'ParametricShadowSplit',
            'midtoneSplit' => 'ParametricMidtoneSplit',
            'highlightSplit' => 'ParametricHighlightSplit',
        ]);
    }

    /**
     * Returns the HSL / Color Mixer adjustments (crs:HueAdjustment*,
     * SaturationAdjustment*, LuminanceAdjustment*) by colour (see COLORS):
     * ["red" => ["hue" => 10, "saturation" => -21, "luminance" => 0], …]
     *
     * @return array<string, array<string, int>>|false
     */
    public function getHsl(): array|false
    {
        $hsl = [];
        foreach (self::COLORS as $color) {
            $adjustments = $this->ints([
                'hue' => 'HueAdjustment' . ucfirst($color),
                'saturation' => 'SaturationAdjustment' . ucfirst($color),
                'luminance' => 'LuminanceAdjustment' . ucfirst($color),
            ]);
            if ($adjustments !== false) {
                $hsl[$color] = $adjustments;
            }
        }

        return $hsl === [] ? false : $hsl;
    }

    /**
     * Returns the B&W mixer (crs:GrayMixer*) by colour (see COLORS), used
     * when the photo is converted to black & white
     *
     * @return array<string, int>|false
     */
    public function getGrayMixer(): array|false
    {
        $settings = [];
        foreach (self::COLORS as $color) {
            $settings[$color] = 'GrayMixer' . ucfirst($color);
        }

        return $this->ints($settings);
    }

    /**
     * Returns the color grading (split toning before Lightroom 10):
     * shadow/midtone/highlight/global Hue (0 to 359), Saturation and
     * Luminance, plus blending and balance.
     * Keys: shadowHue, shadowSaturation, shadowLuminance, midtoneHue, …,
     * globalLuminance, blending, balance
     *
     * @return array<string, int>|false
     */
    public function getColorGrading(): array|false
    {
        return $this->ints([
            'shadowHue' => 'SplitToningShadowHue',
            'shadowSaturation' => 'SplitToningShadowSaturation',
            'shadowLuminance' => 'ColorGradeShadowLum',
            'midtoneHue' => 'ColorGradeMidtoneHue',
            'midtoneSaturation' => 'ColorGradeMidtoneSat',
            'midtoneLuminance' => 'ColorGradeMidtoneLum',
            'highlightHue' => 'SplitToningHighlightHue',
            'highlightSaturation' => 'SplitToningHighlightSaturation',
            'highlightLuminance' => 'ColorGradeHighlightLum',
            'globalHue' => 'ColorGradeGlobalHue',
            'globalSaturation' => 'ColorGradeGlobalSat',
            'globalLuminance' => 'ColorGradeGlobalLum',
            'blending' => 'ColorGradeBlending',
            'balance' => 'SplitToningBalance',
        ]);
    }

    /**
     * Returns the sharpening: amount (crs:Sharpness), radius (crs:SharpenRadius,
     * in pixels), detail (crs:SharpenDetail) and masking (crs:SharpenEdgeMasking)
     *
     * @return array<string, int|float>|false
     */
    public function getSharpening(): array|false
    {
        $sharpening = $this->ints([
            'amount' => 'Sharpness',
            'detail' => 'SharpenDetail',
            'masking' => 'SharpenEdgeMasking',
        ]);
        $radius = $this->float('SharpenRadius');
        if ($radius === false) {
            return $sharpening;
        }

        return ($sharpening === false ? [] : $sharpening) + ['radius' => $radius];
    }

    /**
     * Returns the noise reduction: luminance, luminanceDetail, luminanceContrast,
     * color, colorDetail and colorSmoothness
     *
     * @return array<string, int>|false
     */
    public function getNoiseReduction(): array|false
    {
        return $this->ints([
            'luminance' => 'LuminanceSmoothing',
            'luminanceDetail' => 'LuminanceNoiseReductionDetail',
            'luminanceContrast' => 'LuminanceNoiseReductionContrast',
            'color' => 'ColorNoiseReduction',
            'colorDetail' => 'ColorNoiseReductionDetail',
            'colorSmoothness' => 'ColorNoiseReductionSmoothness',
        ]);
    }

    /**
     * Returns the post-crop vignette (crs:PostCropVignette*): amount, midpoint,
     * feather, roundness, style and highlightContrast
     *
     * @return array<string, int>|false
     */
    public function getVignette(): array|false
    {
        return $this->ints([
            'amount' => 'PostCropVignetteAmount',
            'midpoint' => 'PostCropVignetteMidpoint',
            'feather' => 'PostCropVignetteFeather',
            'roundness' => 'PostCropVignetteRoundness',
            'style' => 'PostCropVignetteStyle',
            'highlightContrast' => 'PostCropVignetteHighlightContrast',
        ]);
    }

    /**
     * Returns the grain (crs:Grain*): amount, size and frequency (roughness)
     *
     * @return array<string, int>|false
     */
    public function getGrain(): array|false
    {
        return $this->ints(['amount' => 'GrainAmount', 'size' => 'GrainSize', 'frequency' => 'GrainFrequency']);
    }

    /**
     * Returns the lens corrections: profileEnabled (bool), profileSetup
     * ("LensDefaults", "Auto", "Custom"), profileName, removeChromaticAberration
     * (bool), distortion and vignetting (manual), defringePurpleAmount and
     * defringeGreenAmount
     *
     * @return array<string, bool|int|string>|false
     */
    public function getLensCorrections(): array|false
    {
        $corrections = [];
        $switches = ['profileEnabled' => 'LensProfileEnable', 'removeChromaticAberration' => 'AutoLateralCA'];
        foreach ($switches as $key => $setting) {
            $value = $this->bool($setting);
            if ($value !== null) {
                $corrections[$key] = $value;
            }
        }
        foreach (['profileSetup' => 'LensProfileSetup', 'profileName' => 'LensProfileName'] as $key => $setting) {
            $value = $this->text($setting);
            if ($value !== false) {
                $corrections[$key] = $value;
            }
        }
        $amounts = $this->ints([
            'distortion' => 'LensManualDistortionAmount',
            'vignetting' => 'VignetteAmount',
            'defringePurpleAmount' => 'DefringePurpleAmount',
            'defringeGreenAmount' => 'DefringeGreenAmount',
        ]);
        $corrections += $amounts === false ? [] : $amounts;

        return $corrections === [] ? false : $corrections;
    }

    /**
     * Returns the transform (crs:Perspective*): upright mode (0 off, 1 auto,
     * 2 level, 3 vertical, 4 full, 5 guided), vertical, horizontal, rotate
     * (degrees), aspect, scale (percent), offsetX and offsetY
     *
     * @return array<string, int|float>|false
     */
    public function getTransform(): array|false
    {
        return $this->numbers([
            'upright' => 'PerspectiveUpright',
            'vertical' => 'PerspectiveVertical',
            'horizontal' => 'PerspectiveHorizontal',
            'rotate' => 'PerspectiveRotate',
            'aspect' => 'PerspectiveAspect',
            'scale' => 'PerspectiveScale',
            'offsetX' => 'PerspectiveX',
            'offsetY' => 'PerspectiveY',
        ]);
    }

    /**
     * Returns the calibration: shadowTint, and the hue and saturation of the
     * red, green and blue primaries (redHue, redSaturation, …)
     *
     * @return array<string, int>|false
     */
    public function getCalibration(): array|false
    {
        return $this->ints([
            'shadowTint' => 'ShadowTint',
            'redHue' => 'RedHue',
            'redSaturation' => 'RedSaturation',
            'greenHue' => 'GreenHue',
            'greenSaturation' => 'GreenSaturation',
            'blueHue' => 'BlueHue',
            'blueSaturation' => 'BlueSaturation',
        ]);
    }

    /**
     * Returns the crop, edges as fractions of the width and height (0 to 1)
     * and angle in degrees
     *
     * @return array{top: float, left: float, bottom: float, right: float, angle: float}|false
     */
    public function getCrop(): array|false
    {
        $edges = [
            'top' => $this->float('CropTop'),
            'left' => $this->float('CropLeft'),
            'bottom' => $this->float('CropBottom'),
            'right' => $this->float('CropRight'),
        ];
        if ($this->bool('HasCrop') !== true || in_array(false, $edges, true)) {
            return false;
        }
        $angle = $this->float('CropAngle');

        return [
            'top' => $edges['top'],
            'left' => $edges['left'],
            'bottom' => $edges['bottom'],
            'right' => $edges['right'],
            'angle' => $angle === false ? 0.0 : $angle,
        ];
    }

    /**
     * Returns whether the edit has local adjustments: masks, brushes,
     * gradients or spot removal (see getSettings() for their details)
     */
    public function hasLocalAdjustments(): bool
    {
        foreach (self::LOCAL_ADJUSTMENTS as $setting) {
            $value = $this->settings[$setting] ?? null;
            if (is_array($value) && $value !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Writes the settings as a Lightroom develop preset (an .xmp file to
     * import in Lightroom Classic, Lightroom or Camera Raw).
     *
     * The preset carries the global settings and the AI masks (subject, sky,
     * background, people…), which Lightroom computes again for each photo the
     * preset is applied to, as it does with its adaptive presets. What
     * describes this photo rather than a look is left out: crop, brush,
     * gradient and range masks (with the whole correction they belong to),
     * spot removal, Upright guides, the exact lens profile, and the white
     * balance temperature and tint when they are "As Shot" or "Auto". A lens
     * profile picked by hand becomes the default profile of whatever lens
     * the preset is applied to.
     *
     * @param string      $name  the preset name shown in Lightroom
     * @param string      $group the preset group, "" for the default one
     * @param string|null $uuid  the preset UUID, 32 hexadecimal digits; a random one if null
     * @return string the preset, an XMP document
     */
    public function toPreset(string $name, string $group = '', ?string $uuid = null): string
    {
        $header = [
            'PresetType' => 'Normal',
            'Cluster' => '',
            'UUID' => $uuid ?? strtoupper(bin2hex(random_bytes(16))),
            'SupportsAmount' => 'False',
            'SupportsColor' => 'True',
            'SupportsMonochrome' => 'True',
            'SupportsHighDynamicRange' => 'True',
            'SupportsNormalDynamicRange' => 'True',
            'SupportsSceneReferred' => 'True',
            'SupportsOutputReferred' => 'True',
            'CameraModelRestriction' => '',
            'Copyright' => '',
            'ContactInfo' => '',
        ];
        $footer = [
            'HasSettings' => 'True',
            'Name' => ['x-default' => $name],
            'ShortName' => ['x-default' => ''],
            'SortName' => ['x-default' => ''],
            'Group' => ['x-default' => $group],
            'Description' => ['x-default' => ''],
        ];

        $properties = [];
        foreach ($header + $this->presetSettings() + $footer as $setting => $value) {
            $properties[self::PREFIX . ':' . $setting] = $value;
        }

        return XmpWriter::write($properties);
    }

    /**
     * @return array<string, XmpValue>
     */
    private function presetSettings(): array
    {
        $settings = [];
        $isPhotoWhiteBalance = in_array($this->getWhiteBalance(), self::PHOTO_WHITE_BALANCES, true);
        foreach ($this->settings as $setting => $value) {
            if ($setting === self::MASK_GROUPS) {
                $value = self::adaptiveCorrections($value);
            }
            $isLeftOut = in_array($setting, self::NOT_IN_PRESET, true) ||
                self::startsWithAny($setting, self::NOT_IN_PRESET_PREFIXES) ||
                ($isPhotoWhiteBalance && in_array($setting, self::WHITE_BALANCE_VALUES, true)) ||
                ($setting === self::MASK_GROUPS && $value === []);
            if (!$isLeftOut) {
                $settings[$setting] = $value;
            }
        }
        if (($settings['LensProfileSetup'] ?? null) === 'Custom') {
            // The custom profile itself (LensProfileName…) is left out.
            $settings['LensProfileSetup'] = 'LensDefaults';
        }

        return $settings;
    }

    /**
     * The corrections of the masking panel whose masks are all AI masks,
     * without the digests of the masks computed for this photo. A correction
     * that also uses a brush, gradient or range mask is left out whole:
     * keeping its AI masks alone would change the area it applies to.
     *
     * @param XmpValue $corrections the rdf:Seq of crs:MaskGroupBasedCorrections
     * @return list<array<array-key, mixed>>
     */
    private static function adaptiveCorrections(string|array $corrections): array
    {
        $adaptive = [];
        foreach (is_array($corrections) ? $corrections : [] as $correction) {
            $masks = is_array($correction) ? ($correction[self::PREFIX . ':CorrectionMasks'] ?? null) : null;
            $isAdaptive = is_array($correction) && is_array($masks) &&
                self::areAiMasks($masks) && !self::hasOtherMask($correction);
            if ($isAdaptive) {
                $adaptive[] = self::withoutDigests($correction);
            }
        }

        return $adaptive;
    }

    /**
     * @param array<array-key, mixed> $masks the crs:CorrectionMasks of a correction
     * @return bool whether there are masks, all of them AI masks
     */
    private static function areAiMasks(array $masks): bool
    {
        foreach ($masks as $mask) {
            if (!is_array($mask) || ($mask[self::PREFIX . ':What'] ?? null) !== self::AI_MASK) {
                return false;
            }
        }

        return $masks !== [];
    }

    /**
     * Whether a mask other than an AI mask is nested anywhere in a structure.
     *
     * @param array<array-key, mixed> $value
     */
    private static function hasOtherMask(array $value): bool
    {
        $what = $value[self::PREFIX . ':What'] ?? null;
        if (is_string($what) && str_starts_with($what, 'Mask/') && $what !== self::AI_MASK) {
            return true;
        }
        foreach ($value as $field) {
            if (is_array($field) && self::hasOtherMask($field)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<array-key, mixed> $value
     * @return array<array-key, mixed>
     */
    private static function withoutDigests(array $value): array
    {
        $kept = [];
        foreach ($value as $key => $field) {
            if (!in_array($key, self::AI_MASK_DIGESTS, true)) {
                $kept[$key] = is_array($field) ? self::withoutDigests($field) : $field;
            }
        }

        return $kept;
    }

    /**
     * @param list<string> $prefixes
     */
    private static function startsWithAny(string $setting, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($setting, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string> $settings setting by key of the result
     * @return array<string, int>|false the settings found, as integers
     */
    private function ints(array $settings): array|false
    {
        $values = [];
        foreach ($settings as $key => $setting) {
            $value = $this->int($setting);
            if ($value !== false) {
                $values[$key] = $value;
            }
        }

        return $values === [] ? false : $values;
    }

    /**
     * @param array<string, string> $settings setting by key of the result
     * @return array<string, int|float>|false the settings found, as numbers
     */
    private function numbers(array $settings): array|false
    {
        $values = [];
        foreach ($settings as $key => $setting) {
            $value = $this->number($setting);
            if ($value !== null) {
                $values[$key] = $value;
            }
        }

        return $values === [] ? false : $values;
    }

    private function text(string $setting): string|false
    {
        $value = $this->settings[$setting] ?? null;
        if (!is_string($value) || trim($value) === '') {
            return false;
        }

        return trim($value);
    }

    private function number(string $setting): int|float|null
    {
        $value = $this->settings[$setting] ?? null;
        if (!is_string($value) || !is_numeric(trim($value))) {
            return null;
        }
        $value = self::normalizeScalar(trim($value));

        return is_int($value) || is_float($value) ? $value : null;
    }

    private function int(string $setting): int|false
    {
        $value = $this->number($setting);

        return $value === null ? false : (int) round($value);
    }

    private function float(string $setting): float|false
    {
        $value = $this->number($setting);

        return $value === null ? false : (float) $value;
    }

    /**
     * A boolean written as True/False, or as 1/0.
     */
    private function bool(string $setting): ?bool
    {
        $value = $this->settings[$setting] ?? null;
        if (!is_string($value)) {
            return null;
        }

        return match (strtolower(trim($value))) {
            'true', '1' => true,
            'false', '0' => false,
            default => null,
        };
    }

    /**
     * @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    private static function normalizeAll(array $values): array
    {
        $prefix = self::PREFIX . ':';
        $normalized = [];
        foreach ($values as $key => $value) {
            $name = is_string($key) && str_starts_with($key, $prefix) ? substr($key, strlen($prefix)) : $key;
            $isText = is_string($name) && preg_match(self::TEXT_SETTING, $name) === 1;
            $normalized[$name] = match (true) {
                is_array($value) => self::normalizeAll($value),
                is_string($value) && !$isText => self::normalizeScalar($value),
                default => $value,
            };
        }

        return $normalized;
    }

    /**
     * "+0.47" => 0.47, "+19" => 19, "True" => true; anything else unchanged.
     */
    private static function normalizeScalar(string $value): string|int|float|bool
    {
        return match (true) {
            strcasecmp($value, 'true') === 0 => true,
            strcasecmp($value, 'false') === 0 => false,
            preg_match('/^[+-]?\d{1,18}$/', $value) === 1 => (int) $value,
            is_numeric($value) => (float) $value,
            default => $value,
        };
    }
}
