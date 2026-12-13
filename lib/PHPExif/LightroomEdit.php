<?php

namespace PHPExif;

use PHPExif\LightroomEdit\Calibration;
use PHPExif\LightroomEdit\ColorGrading;
use PHPExif\LightroomEdit\Crop;
use PHPExif\LightroomEdit\Grain;
use PHPExif\LightroomEdit\GrayMixer;
use PHPExif\LightroomEdit\Hsl;
use PHPExif\LightroomEdit\HslAdjustment;
use PHPExif\LightroomEdit\LensCorrections;
use PHPExif\LightroomEdit\LocalAdjustments;
use PHPExif\LightroomEdit\LocalCorrection;
use PHPExif\LightroomEdit\Look;
use PHPExif\LightroomEdit\Mask;
use PHPExif\LightroomEdit\NoiseReduction;
use PHPExif\LightroomEdit\ParametricCurve;
use PHPExif\LightroomEdit\Sharpening;
use PHPExif\LightroomEdit\Spot;
use PHPExif\LightroomEdit\ToneCurvePoint;
use PHPExif\LightroomEdit\ToneCurves;
use PHPExif\LightroomEdit\Transform;
use PHPExif\LightroomEdit\Vignette;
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

    /** Profile applied on top of the camera profile (crs:Look) */
    public ?Look $look;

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

    /** Points of the point tone curves, by channel */
    public ?ToneCurves $toneCurves;

    /** Parametric tone curve (crs:Parametric*) */
    public ?ParametricCurve $parametricCurve;

    /** HSL / Color Mixer adjustments, by colour */
    public ?Hsl $hsl;

    /** B&W mixer, by colour, used when the photo is converted to black & white */
    public ?GrayMixer $grayMixer;

    /** Color grading (split toning before Lightroom 10) */
    public ?ColorGrading $colorGrading;

    public ?Sharpening $sharpening;

    public ?NoiseReduction $noiseReduction;

    /** Post-crop vignette */
    public ?Vignette $vignette;

    public ?Grain $grain;

    public ?LensCorrections $lensCorrections;

    /** Transform (Upright and manual perspective corrections) */
    public ?Transform $transform;

    public ?Calibration $calibration;

    public ?Crop $crop;

    /** Local adjustments: masks, brushes, gradients and spot removal; null if there is none */
    public ?LocalAdjustments $localAdjustments;

    /** Whether the edit has local adjustments, i.e. whether $localAdjustments is not null */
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
        $this->toneCurves = self::unlessEmpty(new ToneCurves(
            master: $this->toneCurve('ToneCurvePV2012'),
            red: $this->toneCurve('ToneCurvePV2012Red'),
            green: $this->toneCurve('ToneCurvePV2012Green'),
            blue: $this->toneCurve('ToneCurvePV2012Blue'),
        ));
        $this->parametricCurve = self::unlessEmpty(new ParametricCurve(
            shadows: $this->int('ParametricShadows'),
            darks: $this->int('ParametricDarks'),
            lights: $this->int('ParametricLights'),
            highlights: $this->int('ParametricHighlights'),
            shadowSplit: $this->int('ParametricShadowSplit'),
            midtoneSplit: $this->int('ParametricMidtoneSplit'),
            highlightSplit: $this->int('ParametricHighlightSplit'),
        ));
        $this->hsl = self::unlessEmpty(new Hsl(
            red: $this->hslAdjustment('Red'),
            orange: $this->hslAdjustment('Orange'),
            yellow: $this->hslAdjustment('Yellow'),
            green: $this->hslAdjustment('Green'),
            aqua: $this->hslAdjustment('Aqua'),
            blue: $this->hslAdjustment('Blue'),
            purple: $this->hslAdjustment('Purple'),
            magenta: $this->hslAdjustment('Magenta'),
        ));
        $this->grayMixer = self::unlessEmpty(new GrayMixer(
            red: $this->int('GrayMixerRed'),
            orange: $this->int('GrayMixerOrange'),
            yellow: $this->int('GrayMixerYellow'),
            green: $this->int('GrayMixerGreen'),
            aqua: $this->int('GrayMixerAqua'),
            blue: $this->int('GrayMixerBlue'),
            purple: $this->int('GrayMixerPurple'),
            magenta: $this->int('GrayMixerMagenta'),
        ));
        $this->colorGrading = self::unlessEmpty(new ColorGrading(
            shadowHue: $this->int('SplitToningShadowHue'),
            shadowSaturation: $this->int('SplitToningShadowSaturation'),
            shadowLuminance: $this->int('ColorGradeShadowLum'),
            midtoneHue: $this->int('ColorGradeMidtoneHue'),
            midtoneSaturation: $this->int('ColorGradeMidtoneSat'),
            midtoneLuminance: $this->int('ColorGradeMidtoneLum'),
            highlightHue: $this->int('SplitToningHighlightHue'),
            highlightSaturation: $this->int('SplitToningHighlightSaturation'),
            highlightLuminance: $this->int('ColorGradeHighlightLum'),
            globalHue: $this->int('ColorGradeGlobalHue'),
            globalSaturation: $this->int('ColorGradeGlobalSat'),
            globalLuminance: $this->int('ColorGradeGlobalLum'),
            blending: $this->int('ColorGradeBlending'),
            balance: $this->int('SplitToningBalance'),
        ));
        $this->sharpening = self::unlessEmpty(new Sharpening(
            amount: $this->int('Sharpness'),
            radius: $this->float('SharpenRadius'),
            detail: $this->int('SharpenDetail'),
            masking: $this->int('SharpenEdgeMasking'),
        ));
        $this->noiseReduction = self::unlessEmpty(new NoiseReduction(
            luminance: $this->int('LuminanceSmoothing'),
            luminanceDetail: $this->int('LuminanceNoiseReductionDetail'),
            luminanceContrast: $this->int('LuminanceNoiseReductionContrast'),
            color: $this->int('ColorNoiseReduction'),
            colorDetail: $this->int('ColorNoiseReductionDetail'),
            colorSmoothness: $this->int('ColorNoiseReductionSmoothness'),
        ));
        $this->vignette = self::unlessEmpty(new Vignette(
            amount: $this->int('PostCropVignetteAmount'),
            midpoint: $this->int('PostCropVignetteMidpoint'),
            feather: $this->int('PostCropVignetteFeather'),
            roundness: $this->int('PostCropVignetteRoundness'),
            style: $this->int('PostCropVignetteStyle'),
            highlightContrast: $this->int('PostCropVignetteHighlightContrast'),
        ));
        $this->grain = self::unlessEmpty(new Grain(
            amount: $this->int('GrainAmount'),
            size: $this->int('GrainSize'),
            frequency: $this->int('GrainFrequency'),
        ));
        $this->lensCorrections = self::unlessEmpty(new LensCorrections(
            profileEnabled: $this->bool('LensProfileEnable'),
            profileSetup: $this->text('LensProfileSetup'),
            profileName: $this->text('LensProfileName'),
            removeChromaticAberration: $this->bool('AutoLateralCA'),
            distortion: $this->int('LensManualDistortionAmount'),
            vignetting: $this->int('VignetteAmount'),
            defringePurpleAmount: $this->int('DefringePurpleAmount'),
            defringeGreenAmount: $this->int('DefringeGreenAmount'),
        ));
        $this->transform = self::unlessEmpty(new Transform(
            upright: $this->int('PerspectiveUpright'),
            vertical: $this->int('PerspectiveVertical'),
            horizontal: $this->int('PerspectiveHorizontal'),
            rotate: $this->float('PerspectiveRotate'),
            aspect: $this->int('PerspectiveAspect'),
            scale: $this->int('PerspectiveScale'),
            offsetX: $this->float('PerspectiveX'),
            offsetY: $this->float('PerspectiveY'),
        ));
        $this->calibration = self::unlessEmpty(new Calibration(
            shadowTint: $this->int('ShadowTint'),
            redHue: $this->int('RedHue'),
            redSaturation: $this->int('RedSaturation'),
            greenHue: $this->int('GreenHue'),
            greenSaturation: $this->int('GreenSaturation'),
            blueHue: $this->int('BlueHue'),
            blueSaturation: $this->int('BlueSaturation'),
        ));
        $this->crop = $this->readCrop();
        $this->localAdjustments = $this->readLocalAdjustments();
        $this->hasLocalAdjustments = $this->localAdjustments !== null;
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
     * @template T of object
     * @param T $values
     * @return T|null null if none of its properties has a value (null or an empty list)
     */
    private static function unlessEmpty(object $values): ?object
    {
        foreach (get_object_vars($values) as $value) {
            if ($value !== null && $value !== []) {
                return $values;
            }
        }

        return null;
    }

    private function readLook(): ?Look
    {
        $look = $this->rawSettings['Look'] ?? null;
        $name = is_array($look) ? ($look[self::PREFIX . ':Name'] ?? null) : null;
        if (!is_string($name) || trim($name) === '') {
            return null;
        }
        $amount = $look[self::PREFIX . ':Amount'] ?? '1';

        return new Look(name: trim($name), amount: is_numeric($amount) ? (float) $amount : 1.0);
    }

    /**
     * @return list<ToneCurvePoint>|null null if the curve has no valid point
     */
    private function toneCurve(string $setting): ?array
    {
        $curve = $this->rawSettings[$setting] ?? null;
        $points = [];
        foreach (is_array($curve) ? $curve : [] as $point) {
            $coordinates = is_string($point) ? array_map('trim', explode(',', $point)) : [];
            if (count($coordinates) === 2 && ctype_digit($coordinates[0]) && ctype_digit($coordinates[1])) {
                $points[] = new ToneCurvePoint(input: (int) $coordinates[0], output: (int) $coordinates[1]);
            }
        }

        return $points === [] ? null : $points;
    }

    /**
     * @param string $color the colour as in the setting names, e.g. "Red"
     */
    private function hslAdjustment(string $color): ?HslAdjustment
    {
        return self::unlessEmpty(new HslAdjustment(
            hue: $this->int('HueAdjustment' . $color),
            saturation: $this->int('SaturationAdjustment' . $color),
            luminance: $this->int('LuminanceAdjustment' . $color),
        ));
    }

    private function readCrop(): ?Crop
    {
        $top = $this->float('CropTop');
        $left = $this->float('CropLeft');
        $bottom = $this->float('CropBottom');
        $right = $this->float('CropRight');
        if ($this->bool('HasCrop') !== true || $top === null || $left === null || $bottom === null || $right === null) {
            return null;
        }

        $angle = $this->float('CropAngle') ?? 0.0;

        return new Crop(top: $top, left: $left, bottom: $bottom, right: $right, angle: $angle);
    }

    private function readLocalAdjustments(): ?LocalAdjustments
    {
        return self::unlessEmpty(new LocalAdjustments(
            maskGroups: self::corrections($this->rawSettings[self::MASK_GROUPS] ?? null),
            brushes: self::corrections($this->rawSettings['PaintBasedCorrections'] ?? null),
            linearGradients: self::corrections($this->rawSettings['GradientBasedCorrections'] ?? null),
            radialGradients: self::corrections($this->rawSettings['CircularGradientBasedCorrections'] ?? null),
            spots: [
                ...self::retouchAreas($this->rawSettings['RetouchAreas'] ?? null),
                ...self::retouchInfo($this->rawSettings['RetouchInfo'] ?? null),
            ],
        ));
    }

    /**
     * @param mixed $value an rdf:Seq of crs correction structures
     * @return list<LocalCorrection>
     */
    private static function corrections(mixed $value): array
    {
        $corrections = [];
        foreach (self::structures($value) as $correction) {
            $field = static fn (string $name): mixed => $correction[self::PREFIX . ':' . $name] ?? null;
            $corrections[] = new LocalCorrection(
                name: self::toText($field('CorrectionName')),
                active: self::toBool($field('CorrectionActive')),
                amount: self::toFloat($field('CorrectionAmount')),
                exposure: self::toFloat($field('LocalExposure2012')),
                contrast: self::toFloat($field('LocalContrast2012')),
                highlights: self::toFloat($field('LocalHighlights2012')),
                shadows: self::toFloat($field('LocalShadows2012')),
                whites: self::toFloat($field('LocalWhites2012')),
                blacks: self::toFloat($field('LocalBlacks2012')),
                clarity: self::toFloat($field('LocalClarity2012')),
                dehaze: self::toFloat($field('LocalDehaze')),
                texture: self::toFloat($field('LocalTexture')),
                saturation: self::toFloat($field('LocalSaturation')),
                hue: self::toFloat($field('LocalHue')),
                sharpness: self::toFloat($field('LocalSharpness')),
                noise: self::toFloat($field('LocalLuminanceNoise')),
                moire: self::toFloat($field('LocalMoire')),
                defringe: self::toFloat($field('LocalDefringe')),
                temperature: self::toFloat($field('LocalTemperature')),
                tint: self::toFloat($field('LocalTint')),
                toningHue: self::toFloat($field('LocalToningHue')),
                toningSaturation: self::toFloat($field('LocalToningSaturation')),
                masks: self::masks($field('CorrectionMasks')),
            );
        }

        return $corrections;
    }

    /**
     * @param mixed $value an rdf:Seq of crs mask structures
     * @return list<Mask>
     */
    private static function masks(mixed $value): array
    {
        $masks = [];
        foreach (self::structures($value) as $mask) {
            $field = static fn (string $name): mixed => $mask[self::PREFIX . ':' . $name] ?? null;
            $masks[] = new Mask(
                type: self::toText($field('What')),
                name: self::toText($field('MaskName')),
                active: self::toBool($field('MaskActive')),
                inverted: self::toBool($field('MaskInverted')),
                blendMode: self::toInt($field('MaskBlendMode')),
                subType: self::toText($field('MaskSubType')),
                subCategoryId: self::toText($field('MaskSubCategoryID')),
                value: self::toFloat($field('MaskValue')),
                masks: self::masks($field('Masks')),
            );
        }

        return $masks;
    }

    /**
     * The spots of Lightroom 8 and later.
     *
     * @param mixed $value the rdf:Seq of crs:RetouchAreas
     * @return list<Spot>
     */
    private static function retouchAreas(mixed $value): array
    {
        $spots = [];
        foreach (self::structures($value) as $area) {
            $field = static fn (string $name): mixed => $area[self::PREFIX . ':' . $name] ?? null;
            $spots[] = new Spot(
                type: self::toText($field('SpotType')),
                sourceState: self::toText($field('SourceState')),
                opacity: self::toFloat($field('Opacity')),
                feather: self::toFloat($field('Feather')),
                masks: self::masks($field('Masks')),
            );
        }

        return $spots;
    }

    /**
     * The spots of Lightroom 4 to 7, each written as a text:
     * "centerX = 0.5, centerY = 0.5, radius = 0.012, …, spotType = heal".
     *
     * @param mixed $value the rdf:Seq of crs:RetouchInfo
     * @return list<Spot>
     */
    private static function retouchInfo(mixed $value): array
    {
        $spots = [];
        foreach (is_array($value) ? $value : [] as $spot) {
            $fields = [];
            foreach (is_string($spot) ? explode(',', $spot) : [] as $pair) {
                $parts = explode('=', $pair, 2);
                if (count($parts) === 2) {
                    $fields[trim($parts[0])] = trim($parts[1]);
                }
            }
            if ($fields === []) {
                continue;
            }
            $spots[] = new Spot(
                type: self::toText($fields['spotType'] ?? null),
                sourceState: self::toText($fields['sourceState'] ?? null),
                centerX: self::toFloat($fields['centerX'] ?? null),
                centerY: self::toFloat($fields['centerY'] ?? null),
                radius: self::toFloat($fields['radius'] ?? null),
                sourceX: self::toFloat($fields['sourceX'] ?? null),
                sourceY: self::toFloat($fields['sourceY'] ?? null),
            );
        }

        return $spots;
    }

    /**
     * @return list<array<array-key, mixed>> the items of an rdf:Seq that are structures
     */
    private static function structures(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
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

    private function text(string $setting): ?string
    {
        return self::toText($this->rawSettings[$setting] ?? null);
    }

    private function int(string $setting): ?int
    {
        return self::toInt($this->rawSettings[$setting] ?? null);
    }

    private function float(string $setting): ?float
    {
        return self::toFloat($this->rawSettings[$setting] ?? null);
    }

    private function bool(string $setting): ?bool
    {
        return self::toBool($this->rawSettings[$setting] ?? null);
    }

    private static function toText(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private static function toNumber(mixed $value): int|float|null
    {
        if (!is_string($value) || !is_numeric(trim($value))) {
            return null;
        }
        $value = self::normalizeScalar(trim($value));

        return is_int($value) || is_float($value) ? $value : null;
    }

    private static function toInt(mixed $value): ?int
    {
        $value = self::toNumber($value);

        return $value === null ? null : (int) round($value);
    }

    private static function toFloat(mixed $value): ?float
    {
        $value = self::toNumber($value);

        return $value === null ? null : (float) $value;
    }

    /**
     * A boolean written as True/False, or as 1/0.
     */
    private static function toBool(mixed $value): ?bool
    {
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
