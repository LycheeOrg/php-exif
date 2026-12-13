<?php

namespace PHPExif;

use PHPExif\Xmp\XmpWriter;

use function Safe\preg_match;

/**
 * The Lightroom / Adobe Camera Raw develop settings of a photo: the `crs`
 * namespace of its XMP, written by Lightroom in exported files (when the
 * export includes all metadata), in sidecars of raw files and in DNG files.
 *
 * Every setting is read once, when the edit is built. The properties hold
 * the settings of the current process versions (2012 and later, i.e.
 * Lightroom 4 onwards); those of older process versions (`Exposure`,
 * `Contrast`, `Brightness`…) are in {@see $settings} only. A property is
 * null when the photo has none of its settings.
 *
 * @phpstan-import-type XmpValue from \PHPExif\Xmp\XmpParser
 */
final readonly class LightroomEdit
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
     * Settings kept as strings by {@see $settings} even if they look like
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
     * Every setting, keyed by local name, structure fields included, with
     * values typed: "+0.47" => 0.47, "+19" => 19, "True" => true. Versions,
     * digests, identifiers and names stay strings; arrays stay arrays.
     *
     * @var array<array-key, mixed>
     */
    public array $settings;

    /** Version of Camera Raw that wrote the settings (crs:Version), e.g. "15.0" */
    public ?string $cameraRawVersion;

    /** Process version (crs:ProcessVersion), e.g. "11.0" */
    public ?string $processVersion;

    /** Camera profile (crs:CameraProfile), e.g. "Adobe Standard" */
    public ?string $cameraProfile;

    /**
     * Profile applied on top of the camera profile (crs:Look),
     * e.g. ["name" => "Adobe Color", "amount" => 1.0]
     *
     * @var array{name: string, amount: float}|null
     */
    public ?array $look;

    /** Whether the photo is converted to black & white (crs:ConvertToGrayscale) */
    public bool $isMonochrome;

    /** White balance mode (crs:WhiteBalance): "As Shot", "Auto", "Custom", "Daylight"… */
    public ?string $whiteBalance;

    /** White balance temperature in Kelvin (crs:Temperature), set on raw files */
    public ?int $temperature;

    /** White balance tint (crs:Tint), set on raw files */
    public ?int $tint;

    /**
     * Relative white balance temperature, -100 to 100 (crs:IncrementalTemperature),
     * set on JPEG, TIFF and other non-raw files
     */
    public ?int $incrementalTemperature;

    /**
     * Relative white balance tint, -100 to 100 (crs:IncrementalTint),
     * set on JPEG, TIFF and other non-raw files
     */
    public ?int $incrementalTint;

    /** Exposure in EV, -5 to 5 (crs:Exposure2012) */
    public ?float $exposure;

    /** Contrast, -100 to 100 (crs:Contrast2012) */
    public ?int $contrast;

    /** Highlights, -100 to 100 (crs:Highlights2012) */
    public ?int $highlights;

    /** Shadows, -100 to 100 (crs:Shadows2012) */
    public ?int $shadows;

    /** Whites, -100 to 100 (crs:Whites2012) */
    public ?int $whites;

    /** Blacks, -100 to 100 (crs:Blacks2012) */
    public ?int $blacks;

    /** Texture, -100 to 100 (crs:Texture) */
    public ?int $texture;

    /** Clarity, -100 to 100 (crs:Clarity2012) */
    public ?int $clarity;

    /** Dehaze, -100 to 100 (crs:Dehaze) */
    public ?float $dehaze;

    /** Vibrance, -100 to 100 (crs:Vibrance) */
    public ?int $vibrance;

    /** Saturation, -100 to 100 (crs:Saturation) */
    public ?int $saturation;

    /** Name of the point tone curve (crs:ToneCurveName2012): "Linear", "Custom"… */
    public ?string $toneCurveName;

    /**
     * Points of the point tone curves, by channel (CHANNEL_* constants), input
     * then output level, 0 to 255: ["master" => [[0, 0], [128, 140], [255, 255]], "blue" => …]
     * (crs:ToneCurvePV2012, …Red, …Green, …Blue). Only the channels that have a curve are present.
     *
     * @var array<string, list<array{int, int}>>|null
     */
    public ?array $toneCurves;

    /**
     * Parametric tone curve (crs:Parametric*): shadows, darks, lights,
     * highlights (-100 to 100) and the shadowSplit, midtoneSplit and
     * highlightSplit positions
     *
     * @var array<string, int>|null
     */
    public ?array $parametricCurve;

    /**
     * HSL / Color Mixer adjustments (crs:HueAdjustment*, SaturationAdjustment*,
     * LuminanceAdjustment*) by colour (see COLORS):
     * ["red" => ["hue" => 10, "saturation" => -21, "luminance" => 0], …]
     *
     * @var array<string, array<string, int>>|null
     */
    public ?array $hsl;

    /**
     * B&W mixer (crs:GrayMixer*) by colour (see COLORS), used when the photo
     * is converted to black & white
     *
     * @var array<string, int>|null
     */
    public ?array $grayMixer;

    /**
     * Color grading (split toning before Lightroom 10): shadow/midtone/highlight/global
     * Hue (0 to 359), Saturation and Luminance, plus blending and balance.
     * Keys: shadowHue, shadowSaturation, shadowLuminance, midtoneHue, …,
     * globalLuminance, blending, balance
     *
     * @var array<string, int>|null
     */
    public ?array $colorGrading;

    /**
     * Sharpening: amount (crs:Sharpness), radius (crs:SharpenRadius, in pixels),
     * detail (crs:SharpenDetail) and masking (crs:SharpenEdgeMasking)
     *
     * @var array<string, int|float>|null
     */
    public ?array $sharpening;

    /**
     * Noise reduction: luminance, luminanceDetail, luminanceContrast, color,
     * colorDetail and colorSmoothness
     *
     * @var array<string, int>|null
     */
    public ?array $noiseReduction;

    /**
     * Post-crop vignette (crs:PostCropVignette*): amount, midpoint, feather,
     * roundness, style and highlightContrast
     *
     * @var array<string, int>|null
     */
    public ?array $vignette;

    /**
     * Grain (crs:Grain*): amount, size and frequency (roughness)
     *
     * @var array<string, int>|null
     */
    public ?array $grain;

    /**
     * Lens corrections: profileEnabled (bool), profileSetup ("LensDefaults",
     * "Auto", "Custom"), profileName, removeChromaticAberration (bool),
     * distortion and vignetting (manual), defringePurpleAmount and defringeGreenAmount
     *
     * @var array<string, bool|int|string>|null
     */
    public ?array $lensCorrections;

    /**
     * Transform (crs:Perspective*): upright mode (0 off, 1 auto, 2 level,
     * 3 vertical, 4 full, 5 guided), vertical, horizontal, rotate (degrees),
     * aspect, scale (percent), offsetX and offsetY
     *
     * @var array<string, int|float>|null
     */
    public ?array $transform;

    /**
     * Calibration: shadowTint, and the hue and saturation of the red, green
     * and blue primaries (redHue, redSaturation, …)
     *
     * @var array<string, int>|null
     */
    public ?array $calibration;

    /**
     * Crop, edges as fractions of the width and height (0 to 1) and angle in degrees
     *
     * @var array{top: float, left: float, bottom: float, right: float, angle: float}|null
     */
    public ?array $crop;

    /**
     * Whether the edit has local adjustments: masks, brushes, gradients or
     * spot removal (see $settings for their details)
     */
    public bool $hasLocalAdjustments;

    /**
     * @param array<string, XmpValue> $rawSettings the crs properties as written, keyed by local name:
     *                                             "Exposure2012" => "+0.47". Fields of structures keep
     *                                             their qualified name ("crs:Amount").
     */
    public function __construct(public array $rawSettings)
    {
        $this->settings = self::normalizeAll($rawSettings);
        $this->cameraRawVersion = $this->text('Version');
        $this->processVersion = $this->text('ProcessVersion');
        $this->cameraProfile = $this->text('CameraProfile');
        $this->look = $this->readLook();
        $this->isMonochrome = $this->bool('ConvertToGrayscale') === true;
        $this->whiteBalance = $this->text('WhiteBalance');
        $this->temperature = $this->int('Temperature');
        $this->tint = $this->int('Tint');
        $this->incrementalTemperature = $this->int('IncrementalTemperature');
        $this->incrementalTint = $this->int('IncrementalTint');
        $this->exposure = $this->float('Exposure2012');
        $this->contrast = $this->int('Contrast2012');
        $this->highlights = $this->int('Highlights2012');
        $this->shadows = $this->int('Shadows2012');
        $this->whites = $this->int('Whites2012');
        $this->blacks = $this->int('Blacks2012');
        $this->texture = $this->int('Texture');
        $this->clarity = $this->int('Clarity2012');
        $this->dehaze = $this->float('Dehaze');
        $this->vibrance = $this->int('Vibrance');
        $this->saturation = $this->int('Saturation');
        $this->toneCurveName = $this->text('ToneCurveName2012');
        $this->toneCurves = $this->readToneCurves();
        $this->parametricCurve = $this->ints([
            'shadows' => 'ParametricShadows',
            'darks' => 'ParametricDarks',
            'lights' => 'ParametricLights',
            'highlights' => 'ParametricHighlights',
            'shadowSplit' => 'ParametricShadowSplit',
            'midtoneSplit' => 'ParametricMidtoneSplit',
            'highlightSplit' => 'ParametricHighlightSplit',
        ]);
        $this->hsl = $this->readHsl();
        $this->grayMixer = $this->readGrayMixer();
        $this->colorGrading = $this->ints([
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
        $this->sharpening = $this->readSharpening();
        $this->noiseReduction = $this->ints([
            'luminance' => 'LuminanceSmoothing',
            'luminanceDetail' => 'LuminanceNoiseReductionDetail',
            'luminanceContrast' => 'LuminanceNoiseReductionContrast',
            'color' => 'ColorNoiseReduction',
            'colorDetail' => 'ColorNoiseReductionDetail',
            'colorSmoothness' => 'ColorNoiseReductionSmoothness',
        ]);
        $this->vignette = $this->ints([
            'amount' => 'PostCropVignetteAmount',
            'midpoint' => 'PostCropVignetteMidpoint',
            'feather' => 'PostCropVignetteFeather',
            'roundness' => 'PostCropVignetteRoundness',
            'style' => 'PostCropVignetteStyle',
            'highlightContrast' => 'PostCropVignetteHighlightContrast',
        ]);
        $this->grain = $this->ints(['amount' => 'GrainAmount', 'size' => 'GrainSize', 'frequency' => 'GrainFrequency']);
        $this->lensCorrections = $this->readLensCorrections();
        $this->transform = $this->numbers([
            'upright' => 'PerspectiveUpright',
            'vertical' => 'PerspectiveVertical',
            'horizontal' => 'PerspectiveHorizontal',
            'rotate' => 'PerspectiveRotate',
            'aspect' => 'PerspectiveAspect',
            'scale' => 'PerspectiveScale',
            'offsetX' => 'PerspectiveX',
            'offsetY' => 'PerspectiveY',
        ]);
        $this->calibration = $this->ints([
            'shadowTint' => 'ShadowTint',
            'redHue' => 'RedHue',
            'redSaturation' => 'RedSaturation',
            'greenHue' => 'GreenHue',
            'greenSaturation' => 'GreenSaturation',
            'blueHue' => 'BlueHue',
            'blueSaturation' => 'BlueSaturation',
        ]);
        $this->crop = $this->readCrop();
        $this->hasLocalAdjustments = $this->readHasLocalAdjustments();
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
     * @return array{name: string, amount: float}|null
     */
    private function readLook(): ?array
    {
        $look = $this->rawSettings['Look'] ?? null;
        $name = is_array($look) ? ($look[self::PREFIX . ':Name'] ?? null) : null;
        if (!is_string($name) || trim($name) === '') {
            return null;
        }
        $amount = $look[self::PREFIX . ':Amount'] ?? '1';

        return ['name' => trim($name), 'amount' => is_numeric($amount) ? (float) $amount : 1.0];
    }

    /**
     * @return array<string, list<array{int, int}>>|null
     */
    private function readToneCurves(): ?array
    {
        $curves = [];
        foreach (self::TONE_CURVES as $channel => $setting) {
            $curve = $this->rawSettings[$setting] ?? null;
            $points = [];
            foreach (is_array($curve) ? $curve : [] as $point) {
                $coordinates = is_string($point) ? array_map('trim', explode(',', $point)) : [];
                if (count($coordinates) === 2 && ctype_digit($coordinates[0]) && ctype_digit($coordinates[1])) {
                    $points[] = [(int) $coordinates[0], (int) $coordinates[1]];
                }
            }
            if ($points !== []) {
                $curves[$channel] = $points;
            }
        }

        return $curves === [] ? null : $curves;
    }

    /**
     * @return array<string, array<string, int>>|null
     */
    private function readHsl(): ?array
    {
        $hsl = [];
        foreach (self::COLORS as $color) {
            $adjustments = $this->ints([
                'hue' => 'HueAdjustment' . ucfirst($color),
                'saturation' => 'SaturationAdjustment' . ucfirst($color),
                'luminance' => 'LuminanceAdjustment' . ucfirst($color),
            ]);
            if ($adjustments !== null) {
                $hsl[$color] = $adjustments;
            }
        }

        return $hsl === [] ? null : $hsl;
    }

    /**
     * @return array<string, int>|null
     */
    private function readGrayMixer(): ?array
    {
        $settings = [];
        foreach (self::COLORS as $color) {
            $settings[$color] = 'GrayMixer' . ucfirst($color);
        }

        return $this->ints($settings);
    }

    /**
     * @return array<string, int|float>|null
     */
    private function readSharpening(): ?array
    {
        $sharpening = $this->ints([
            'amount' => 'Sharpness',
            'detail' => 'SharpenDetail',
            'masking' => 'SharpenEdgeMasking',
        ]);
        $radius = $this->float('SharpenRadius');
        if ($radius === null) {
            return $sharpening;
        }

        return ($sharpening ?? []) + ['radius' => $radius];
    }

    /**
     * @return array<string, bool|int|string>|null
     */
    private function readLensCorrections(): ?array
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
            if ($value !== null) {
                $corrections[$key] = $value;
            }
        }
        $amounts = $this->ints([
            'distortion' => 'LensManualDistortionAmount',
            'vignetting' => 'VignetteAmount',
            'defringePurpleAmount' => 'DefringePurpleAmount',
            'defringeGreenAmount' => 'DefringeGreenAmount',
        ]);
        $corrections += $amounts ?? [];

        return $corrections === [] ? null : $corrections;
    }

    /**
     * @return array{top: float, left: float, bottom: float, right: float, angle: float}|null
     */
    private function readCrop(): ?array
    {
        $top = $this->float('CropTop');
        $left = $this->float('CropLeft');
        $bottom = $this->float('CropBottom');
        $right = $this->float('CropRight');
        if ($this->bool('HasCrop') !== true || $top === null || $left === null || $bottom === null || $right === null) {
            return null;
        }

        return [
            'top' => $top,
            'left' => $left,
            'bottom' => $bottom,
            'right' => $right,
            'angle' => $this->float('CropAngle') ?? 0.0,
        ];
    }

    private function readHasLocalAdjustments(): bool
    {
        foreach (self::LOCAL_ADJUSTMENTS as $setting) {
            $value = $this->rawSettings[$setting] ?? null;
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
        $isPhotoWhiteBalance = in_array($this->whiteBalance, self::PHOTO_WHITE_BALANCES, true);
        foreach ($this->rawSettings as $setting => $value) {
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
     * @return array<string, int>|null the settings found, as integers; null if none
     */
    private function ints(array $settings): ?array
    {
        $values = [];
        foreach ($settings as $key => $setting) {
            $value = $this->int($setting);
            if ($value !== null) {
                $values[$key] = $value;
            }
        }

        return $values === [] ? null : $values;
    }

    /**
     * @param array<string, string> $settings setting by key of the result
     * @return array<string, int|float>|null the settings found, as numbers; null if none
     */
    private function numbers(array $settings): ?array
    {
        $values = [];
        foreach ($settings as $key => $setting) {
            $value = $this->number($setting);
            if ($value !== null) {
                $values[$key] = $value;
            }
        }

        return $values === [] ? null : $values;
    }

    private function text(string $setting): ?string
    {
        $value = $this->rawSettings[$setting] ?? null;
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private function number(string $setting): int|float|null
    {
        $value = $this->rawSettings[$setting] ?? null;
        if (!is_string($value) || !is_numeric(trim($value))) {
            return null;
        }
        $value = self::normalizeScalar(trim($value));

        return is_int($value) || is_float($value) ? $value : null;
    }

    private function int(string $setting): ?int
    {
        $value = $this->number($setting);

        return $value === null ? null : (int) round($value);
    }

    private function float(string $setting): ?float
    {
        $value = $this->number($setting);

        return $value === null ? null : (float) $value;
    }

    /**
     * A boolean written as True/False, or as 1/0.
     */
    private function bool(string $setting): ?bool
    {
        $value = $this->rawSettings[$setting] ?? null;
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
