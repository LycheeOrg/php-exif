<?php

use PHPExif\LightroomEdit;
use PHPExif\LightroomEdit\Calibration;
use PHPExif\LightroomEdit\ColorGrading;
use PHPExif\LightroomEdit\Crop;
use PHPExif\LightroomEdit\Grain;
use PHPExif\LightroomEdit\GrayMixer;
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
use PHPExif\Xmp\XmpParser;
use PHPExif\Xmp\XmpReader;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Covers the develop settings of Lightroom Classic 7.5 and 15.6 exports and
 * the presets written from them.
 */
class LightroomEditTest extends TestCase
{
    private const UUID = '0123456789ABCDEF0123456789ABCDEF';

    private LightroomEdit $edit;

    protected function setUp(): void
    {
        $this->edit = self::edit('lightroom.jpg');
    }

    private static function edit(string $file): LightroomEdit
    {
        $edit = XmpReader::fromFile(PHPEXIF_TEST_ROOT . '/files/xmp/' . $file)?->lightroomEdit;
        self::assertInstanceOf(LightroomEdit::class, $edit);

        return $edit;
    }

    /**
     * @param array{int, int} ...$points input and output levels
     * @return list<ToneCurvePoint>
     */
    private static function points(array ...$points): array
    {
        return array_map(static fn (array $point): ToneCurvePoint => new ToneCurvePoint($point[0], $point[1]), array_values($points));
    }

    #[Group('xmp')]
    public function testNoCameraRawSettings(): void
    {
        $this->assertNull(LightroomEdit::fromXmpProperties(['xmp:Rating' => '3']));
    }

    #[Group('xmp')]
    public function testRawSettings(): void
    {
        $settings = $this->edit->rawSettings;

        $this->assertCount(124, $settings);
        $this->assertSame('+0.47', $settings['Exposure2012']);
        $this->assertSame(['crs:Name' => ''], $settings['Look']);
    }

    #[Group('xmp')]
    public function testSettingsAreTyped(): void
    {
        $settings = $this->edit->settings;

        $this->assertSame(0.47, $settings['Exposure2012']);
        $this->assertSame(19, $settings['Tint']);
        $this->assertSame(-100, $settings['Highlights2012']);
        $this->assertSame(1.0, $settings['SharpenRadius']);
        $this->assertTrue($settings['HasSettings']);
        $this->assertFalse($settings['HasCrop']);
        $this->assertSame('10.5', $settings['Version']);
        $this->assertSame('10.0', $settings['ProcessVersion']);
        $this->assertSame('151388160', $settings['UprightVersion']);
        $this->assertSame('FAFF1B8D1851B747AA24A1ADF2CE49D7', $settings['CameraProfileDigest']);
        $this->assertSame('Adobe Standard', $settings['CameraProfile']);
        $this->assertSame(['0, 27', '46, 41', '123, 123', '188, 188', '233, 233', '255, 253'], $settings['ToneCurvePV2012']);
        $this->assertSame(['Name' => ''], $settings['Look']);
    }

    #[Group('xmp')]
    public function testProfile(): void
    {
        $this->assertSame('10.5', $this->edit->cameraRawVersion);
        $this->assertSame('10.0', $this->edit->processVersion);
        $this->assertSame('Adobe Standard', $this->edit->cameraProfile);
        $this->assertNull($this->edit->look);
        $this->assertFalse($this->edit->isMonochrome);
    }

    #[Group('xmp')]
    public function testBasic(): void
    {
        $this->assertSame('Custom', $this->edit->whiteBalance);
        $this->assertSame(5812, $this->edit->temperature);
        $this->assertSame(19, $this->edit->tint);
        $this->assertNull($this->edit->incrementalTemperature);
        $this->assertNull($this->edit->incrementalTint);
        $this->assertSame(0.47, $this->edit->exposure);
        $this->assertSame(51, $this->edit->contrast);
        $this->assertSame(-100, $this->edit->highlights);
        $this->assertSame(90, $this->edit->shadows);
        $this->assertSame(-1, $this->edit->whites);
        $this->assertSame(-55, $this->edit->blacks);
        $this->assertNull($this->edit->texture);
        $this->assertSame(-2, $this->edit->clarity);
        $this->assertSame(25.0, $this->edit->dehaze);
        $this->assertSame(26, $this->edit->vibrance);
        $this->assertSame(-3, $this->edit->saturation);
    }

    #[Group('xmp')]
    public function testToneCurve(): void
    {
        $this->assertSame('Custom', $this->edit->toneCurveName);
        $this->assertEquals(new ToneCurves(
            master: self::points([0, 27], [46, 41], [123, 123], [188, 188], [233, 233], [255, 253]),
            red: self::points([0, 0], [255, 255]),
            green: self::points([0, 0], [255, 255]),
            blue: self::points([39, 39], [255, 255]),
        ), $this->edit->toneCurves);
        $this->assertEquals(new ParametricCurve(
            shadows: 5,
            darks: 9,
            lights: 0,
            highlights: 40,
            shadowSplit: 25,
            midtoneSplit: 50,
            highlightSplit: 75,
        ), $this->edit->parametricCurve);
    }

    #[Group('xmp')]
    public function testColor(): void
    {
        $hsl = $this->edit->hsl;
        $this->assertNotNull($hsl);
        foreach (['red', 'orange', 'yellow', 'green', 'aqua', 'blue', 'purple', 'magenta'] as $color) {
            $this->assertInstanceOf(HslAdjustment::class, $hsl->{$color}, $color);
        }
        $this->assertEquals(new HslAdjustment(hue: 0, saturation: -80, luminance: 0), $hsl->green);
        $this->assertNull($this->edit->grayMixer);
        $this->assertEquals(new ColorGrading(
            shadowHue: 194,
            shadowSaturation: 11,
            highlightHue: 265,
            highlightSaturation: 9,
            balance: -16,
        ), $this->edit->colorGrading);
        $this->assertEquals(new Calibration(
            shadowTint: 27,
            redHue: 10,
            redSaturation: 0,
            greenHue: -14,
            greenSaturation: 0,
            blueHue: -11,
            blueSaturation: 0,
        ), $this->edit->calibration);
    }

    #[Group('xmp')]
    public function testDetailAndEffects(): void
    {
        $this->assertEquals(new Sharpening(amount: 78, radius: 1.0, detail: 0, masking: 0), $this->edit->sharpening);
        $this->assertEquals(new NoiseReduction(
            luminance: 13,
            luminanceDetail: 50,
            luminanceContrast: 0,
            color: 25,
            colorDetail: 50,
            colorSmoothness: 50,
        ), $this->edit->noiseReduction);
        $this->assertEquals(new Vignette(amount: 0), $this->edit->vignette);
        $this->assertEquals(new Grain(amount: 0), $this->edit->grain);
    }

    #[Group('xmp')]
    public function testOptics(): void
    {
        $this->assertEquals(new LensCorrections(
            profileEnabled: true,
            profileSetup: 'LensDefaults',
            profileName: 'Adobe (Canon EF-M 15-45mm f/3.5-6.3 IS STM)',
            removeChromaticAberration: false,
            distortion: 0,
            vignetting: 0,
            defringePurpleAmount: 0,
            defringeGreenAmount: 0,
        ), $this->edit->lensCorrections);
        $this->assertEquals(new Transform(
            upright: 0,
            vertical: 0,
            horizontal: 0,
            rotate: 0.0,
            aspect: 0,
            scale: 100,
            offsetX: 0.0,
            offsetY: 0.0,
        ), $this->edit->transform);
        $this->assertNull($this->edit->crop);
        $this->assertNull($this->edit->localAdjustments);
        $this->assertFalse($this->edit->hasLocalAdjustments);
    }

    #[Group('xmp')]
    public function testSettingsThisPhotoLacks(): void
    {
        $edit = new LightroomEdit([
            'ConvertToGrayscale' => 'True',
            'GrayMixerRed' => '-12',
            'GrayMixerBlue' => '+20',
            'IncrementalTemperature' => '+8',
            'IncrementalTint' => '-3',
            'Texture' => '+15',
            'Look' => ['crs:Name' => 'Adobe Monochrome', 'crs:Amount' => '0.5'],
            'HasCrop' => 'True',
            'CropTop' => '0.1',
            'CropLeft' => '0.05',
            'CropBottom' => '0.9',
            'CropRight' => '0.95',
            'MaskGroupBasedCorrections' => [['crs:What' => 'Correction']],
            'Exposure2012' => 'bright',
        ]);

        $this->assertTrue($edit->isMonochrome);
        $this->assertEquals(new GrayMixer(red: -12, blue: 20), $edit->grayMixer);
        $this->assertSame(8, $edit->incrementalTemperature);
        $this->assertSame(-3, $edit->incrementalTint);
        $this->assertSame(15, $edit->texture);
        $this->assertEquals(new Look(name: 'Adobe Monochrome', amount: 0.5), $edit->look);
        $this->assertEquals(new Crop(top: 0.1, left: 0.05, bottom: 0.9, right: 0.95, angle: 0.0), $edit->crop);
        $this->assertTrue($edit->hasLocalAdjustments);
        $this->assertNull($edit->exposure);
        $this->assertNull($edit->hsl);
        $this->assertNull($edit->lensCorrections);
        $this->assertNull($edit->transform);
        $this->assertNull($edit->sharpening);
        $this->assertNull($edit->toneCurves);
        $this->assertNull($edit->whiteBalance);
    }

    #[Group('xmp')]
    public function testSpotRemovalOfOlderVersionsIsALocalAdjustment(): void
    {
        $this->assertTrue((new LightroomEdit(['RetouchInfo' => ['centerX = 0.5, centerY = 0.5']]))->hasLocalAdjustments);
        $this->assertFalse((new LightroomEdit(['RetouchInfo' => []]))->hasLocalAdjustments);
        $this->assertFalse((new LightroomEdit(['RetouchInfo' => ['not a spot']]))->hasLocalAdjustments);
    }

    #[Group('xmp')]
    public function testMaskingPanelOfCurrentLightroom(): void
    {
        $this->assertEquals(new LocalAdjustments(maskGroups: [new LocalCorrection(
            name: 'Darken Background',
            active: true,
            amount: 1.0,
            exposure: -0.125,
            contrast: 0.0,
            highlights: 0.0,
            shadows: 0.0,
            whites: 0.0,
            blacks: 0.0,
            clarity: 0.0,
            dehaze: 0.0,
            texture: 0.0,
            saturation: 0.0,
            hue: 0.0,
            sharpness: 0.0,
            noise: 0.0,
            moire: 0.0,
            defringe: 0.0,
            temperature: 0.0,
            tint: 0.0,
            toningHue: 240.0,
            toningSaturation: 0.0,
            masks: [new Mask(
                type: 'Mask/Image',
                name: 'Background 1',
                active: true,
                inverted: false,
                blendMode: 0,
                subType: '0',
                subCategoryId: '22',
                value: 1.0,
            )],
        )]), self::edit('lightroom-15.jpg')->localAdjustments);
    }

    #[Group('xmp')]
    public function testSpotRemovalOfLightroom4To7(): void
    {
        $spots = self::edit('extended.jpg')->localAdjustments?->spots ?? [];

        $this->assertCount(600, $spots);
        $this->assertEquals(new Spot(
            type: 'heal',
            sourceState: 'sourceAutoComputed',
            centerX: 0.0,
            centerY: 1.0,
            radius: 0.012,
            sourceX: 0.5,
            sourceY: 0.5,
        ), $spots[0]);
    }

    #[Group('xmp')]
    public function testLocalAdjustmentsOfEveryKind(): void
    {
        $edit = new LightroomEdit([
            'PaintBasedCorrections' => [[
                'crs:What' => 'Correction',
                'crs:CorrectionAmount' => '0.5',
                'crs:CorrectionActive' => 'True',
                'crs:LocalExposure2012' => '+0.400000',
                'crs:CorrectionMasks' => [['crs:What' => 'Mask/Paint', 'crs:MaskValue' => '1', 'crs:Dabs' => ['d 0.5 0.5']]],
            ], 'not a correction'],
            'GradientBasedCorrections' => [[
                'crs:LocalContrast2012' => '-0.25',
                'crs:CorrectionMasks' => [['crs:What' => 'Mask/Gradient', 'crs:ZeroX' => '0.5']],
            ]],
            'CircularGradientBasedCorrections' => [[
                'crs:LocalTemperature' => '12',
                'crs:CorrectionMasks' => [[
                    'crs:What' => 'Mask/CircularGradient',
                    'crs:MaskInverted' => 'true',
                    'crs:MaskBlendMode' => '1',
                    'crs:Masks' => [['crs:What' => 'Mask/Paint']],
                ]],
            ]],
            'RetouchAreas' => [[
                'crs:SpotType' => 'clone',
                'crs:SourceState' => 'sourceSetExplicitly',
                'crs:Opacity' => '0.8',
                'crs:Feather' => '0.3',
                'crs:Masks' => [['crs:What' => 'Mask/Ellipse']],
            ]],
            'RetouchInfo' => ['centerX = 0.25, radius = 0.05, spotType = heal', 'not a spot', ['crs:X' => '1']],
        ]);

        $this->assertEquals(new LocalAdjustments(
            brushes: [new LocalCorrection(
                active: true,
                amount: 0.5,
                exposure: 0.4,
                masks: [new Mask(type: 'Mask/Paint', value: 1.0)],
            )],
            linearGradients: [new LocalCorrection(contrast: -0.25, masks: [new Mask(type: 'Mask/Gradient')])],
            radialGradients: [new LocalCorrection(temperature: 12.0, masks: [new Mask(
                type: 'Mask/CircularGradient',
                inverted: true,
                blendMode: 1,
                masks: [new Mask(type: 'Mask/Paint')],
            )])],
            spots: [
                new Spot(
                    type: 'clone',
                    sourceState: 'sourceSetExplicitly',
                    opacity: 0.8,
                    feather: 0.3,
                    masks: [new Mask(type: 'Mask/Ellipse')],
                ),
                new Spot(type: 'heal', centerX: 0.25, radius: 0.05),
            ],
        ), $edit->localAdjustments);
        $this->assertTrue($edit->hasLocalAdjustments);
    }

    #[Group('xmp')]
    public function testCropNeedsEveryEdge(): void
    {
        $edit = new LightroomEdit(['HasCrop' => 'True', 'CropTop' => '0.1', 'CropLeft' => '0', 'CropBottom' => '1']);

        $this->assertNull($edit->crop);
    }

    #[Group('xmp')]
    public function testSharpeningRadiusAlone(): void
    {
        $this->assertEquals(new Sharpening(radius: 1.5), (new LightroomEdit(['SharpenRadius' => '+1.5']))->sharpening);
    }

    #[Group('xmp')]
    public function testMalformedToneCurvePoints(): void
    {
        $edit = new LightroomEdit(['ToneCurvePV2012' => ['0, 0', 'oops', '1, 2, 3', ['crs:X' => '1'], '-1, 5', '255, 255']]);

        $this->assertEquals(new ToneCurves(master: self::points([0, 0], [255, 255])), $edit->toneCurves);
        $this->assertNull((new LightroomEdit(['ToneCurvePV2012' => ['oops']]))->toneCurves);
    }

    #[Group('xmp')]
    public function testPreset(): void
    {
        $preset = $this->edit->toPreset('Kiss M <look> & "more"', 'Lychee', self::UUID);
        $properties = XmpParser::parse($preset);

        $this->assertSame('Normal', $properties['crs:PresetType']);
        $this->assertSame(self::UUID, $properties['crs:UUID']);
        $this->assertSame(['x-default' => 'Kiss M <look> & "more"'], $properties['crs:Name']);
        $this->assertSame(['x-default' => 'Lychee'], $properties['crs:Group']);
        $this->assertSame('True', $properties['crs:HasSettings']);
        $this->assertSame('10.5', $properties['crs:Version']);
        $this->assertSame('10.0', $properties['crs:ProcessVersion']);
        $this->assertSame('+0.47', $properties['crs:Exposure2012']);
        $this->assertSame('5812', $properties['crs:Temperature']);
        $this->assertSame(['0, 27', '46, 41', '123, 123', '188, 188', '233, 233', '255, 253'], $properties['crs:ToneCurvePV2012']);
        $this->assertSame(['crs:Name' => ''], $properties['crs:Look']);
        foreach (['RawFileName', 'AlreadyApplied', 'HasCrop', 'LensProfileName', 'LensProfileFilename',
            'LensProfileDigest', 'CameraProfileDigest', 'UprightVersion', 'UprightCenterNormX'] as $setting) {
            $this->assertArrayNotHasKey('crs:' . $setting, $properties, $setting);
        }
        foreach (array_keys($properties) as $name) {
            $this->assertStringStartsWith('crs:', $name);
        }
    }

    #[Group('xmp')]
    public function testPresetCarriesEveryGlobalSetting(): void
    {
        $properties = XmpParser::parse($this->edit->toPreset('Look'));
        $settings = $this->edit->rawSettings;

        // 124 settings, of which 16 describe this photo and HasSettings is written anew,
        // plus 19 header and footer properties.
        $this->assertCount(124 - 17 + 19, $properties);
        foreach ($properties as $name => $value) {
            $setting = substr($name, 4);
            if (array_key_exists($setting, $settings) && $setting !== 'HasSettings') {
                $this->assertSame($settings[$setting], $value, $setting);
            }
        }
        $this->assertMatchesRegularExpression('/^[0-9A-F]{32}$/', $properties['crs:UUID']);
    }

    #[Group('xmp')]
    public function testPresetLeavesOutPhotoWhiteBalanceAndLocalAdjustments(): void
    {
        $edit = new LightroomEdit([
            'WhiteBalance' => 'As Shot',
            'Temperature' => '5200',
            'Tint' => '+4',
            'Exposure2012' => '+1.00',
            'LensProfileSetup' => 'Custom',
            'LensProfileName' => 'Adobe (Sigma 35mm)',
            'MaskGroupBasedCorrections' => [['crs:What' => 'Correction', 'crs:CorrectionMasks' => [['crs:What' => 'Mask/Paint']]]],
            'RetouchAreas' => [['crs:SpotType' => 'heal']],
            'LensProfileMatchKeyLensName' => 'Sigma 35mm',
        ]);

        $properties = XmpParser::parse($edit->toPreset('Look'));

        $this->assertSame('As Shot', $properties['crs:WhiteBalance']);
        $this->assertSame('+1.00', $properties['crs:Exposure2012']);
        $this->assertSame('LensDefaults', $properties['crs:LensProfileSetup']);
        foreach (['Temperature', 'Tint', 'LensProfileName', 'MaskGroupBasedCorrections', 'RetouchAreas',
            'LensProfileMatchKeyLensName'] as $setting) {
            $this->assertArrayNotHasKey('crs:' . $setting, $properties, $setting);
        }
    }

    #[Group('xmp')]
    public function testCurrentLightroom(): void
    {
        $edit = self::edit('lightroom-15.jpg');

        $this->assertCount(129, $edit->rawSettings);
        $this->assertSame('18.7', $edit->cameraRawVersion);
        $this->assertSame('15.4', $edit->processVersion);
        $this->assertSame('Camera Faithful', $edit->cameraProfile);
        $this->assertSame('As Shot', $edit->whiteBalance);
        $this->assertSame(0.2, $edit->exposure);
        $this->assertSame(0, $edit->texture);
        $this->assertSame(50, $edit->colorGrading?->blending);
        $this->assertEquals(new Crop(top: 0.0, left: 0.0, bottom: 0.847866, right: 0.847866, angle: 0.0), $edit->crop);
        $this->assertTrue($edit->hasLocalAdjustments);
    }

    #[Group('xmp')]
    public function testCurrentLightroomMasksAndNewSettings(): void
    {
        $settings = self::edit('lightroom-15.jpg')->settings;

        $this->assertSame(0, $settings['Glow']);
        $this->assertSame(0, $settings['HDREditMode']);
        $this->assertSame('251854848', $settings['CompatibleVersion']);
        $this->assertSame([-50.0], $settings['ColorVariance']);
        $this->assertCount(1, $settings['PointColors']);

        $correction = $settings['MaskGroupBasedCorrections'][0];
        $this->assertSame('Correction', $correction['What']);
        $this->assertSame('Darken Background', $correction['CorrectionName']);
        $this->assertTrue($correction['CorrectionActive']);
        $this->assertSame(-0.125, $correction['LocalExposure2012']);
        $mask = $correction['CorrectionMasks'][0];
        $this->assertSame('Mask/Image', $mask['What']);
        $this->assertSame('Background 1', $mask['MaskName']);
        $this->assertSame('22', $mask['MaskSubCategoryID']);
        $this->assertSame('1', $mask['MaskVersion']);
        $this->assertSame('0.796500 0.694375', $mask['ReferencePoint']);
    }

    #[Group('xmp')]
    public function testCurrentLightroomPreset(): void
    {
        $edit = self::edit('lightroom-15.jpg');
        $properties = XmpParser::parse($edit->toPreset('R5 portrait'));

        $this->assertSame('15.4', $properties['crs:ProcessVersion']);
        $this->assertSame('As Shot', $properties['crs:WhiteBalance']);
        $this->assertSame('+0.20', $properties['crs:Exposure2012']);
        $this->assertSame(['-50.000000'], $properties['crs:ColorVariance']);
        $this->assertSame('0', $properties['crs:Glow']);
        foreach (['Temperature', 'Tint', 'CropBottom', 'CropConstrainToUnitSquare', 'LensProfileIsEmbedded'] as $setting) {
            $this->assertArrayNotHasKey('crs:' . $setting, $properties, $setting);
        }

        // The AI mask is kept, as written but for the digests of the mask computed for this photo.
        $expected = $edit->rawSettings['MaskGroupBasedCorrections'];
        unset($expected[0]['crs:CorrectionMasks'][0]['crs:MaskDigest'], $expected[0]['crs:CorrectionMasks'][0]['crs:InputDigest']);
        $this->assertSame($expected, $properties['crs:MaskGroupBasedCorrections']);
        $mask = $properties['crs:MaskGroupBasedCorrections'][0]['crs:CorrectionMasks'][0];
        $this->assertSame('Mask/Image', $mask['crs:What']);
        $this->assertSame('Background 1', $mask['crs:MaskName']);
        $this->assertSame('true', $mask['crs:MaskActive']);
    }

    #[Group('xmp')]
    public function testPresetKeepsCorrectionsOfAiMasksOnly(): void
    {
        $aiMask = static fn (array $fields = []): array => ['crs:What' => 'Mask/Image', 'crs:MaskSubType' => '1'] + $fields;
        $correction = static fn (string $name, array $masks): array => [
            'crs:What' => 'Correction',
            'crs:CorrectionName' => $name,
            'crs:LocalExposure2012' => '-0.5',
            'crs:CorrectionMasks' => $masks,
        ];
        $edit = new LightroomEdit(['MaskGroupBasedCorrections' => [
            $correction('subject', [$aiMask([
                'crs:MaskDigest' => 'A1',
                'crs:InputDigest' => 'B2',
                'crs:LocalInputDigest' => 'C3',
                'crs:InputDigestVersion' => '2',
                'crs:Points' => ['0.1 0.2', '0.3 0.4'],
            ])]),
            $correction('brush', [['crs:What' => 'Mask/Paint', 'crs:Dabs' => ['d 0.5 0.5']]]),
            $correction('sky minus gradient', [$aiMask(), ['crs:What' => 'Mask/Gradient', 'crs:MaskBlendMode' => '1']]),
            $correction('sky in a range', [$aiMask(['crs:CorrectionRangeMask' => ['crs:What' => 'Mask/RangeMask']])]),
            $correction('nothing', []),
            'not a correction',
        ]]);

        $corrections = XmpParser::parse($edit->toPreset('Look'))['crs:MaskGroupBasedCorrections'];

        $this->assertSame([$correction('subject', [$aiMask([
            'crs:InputDigestVersion' => '2',
            'crs:Points' => ['0.1 0.2', '0.3 0.4'],
        ])])], $corrections);
    }

    #[Group('xmp')]
    public function testPresetWithoutAiMasksHasNoMaskGroup(): void
    {
        $edit = new LightroomEdit([
            'Exposure2012' => '+1.00',
            'MaskGroupBasedCorrections' => [['crs:What' => 'Correction', 'crs:CorrectionMasks' => [['crs:What' => 'Mask/Paint']]]],
        ]);

        $this->assertArrayNotHasKey('crs:MaskGroupBasedCorrections', XmpParser::parse($edit->toPreset('Look')));
    }

    #[Group('xmp')]
    public function testCurrentLightroomPresetIsValidForExiftool(): void
    {
        $exiftool = trim((string) shell_exec('command -v exiftool'));
        if ($exiftool === '') {
            $this->markTestSkipped('exiftool is not installed');
        }
        $file = tempnam(sys_get_temp_dir(), 'phpexif-preset-') . '.xmp';
        file_put_contents($file, self::edit('lightroom-15.jpg')->toPreset('R5 portrait'));

        try {
            $validation = json_decode((string) shell_exec(sprintf('%s -j -validate %s', $exiftool, escapeshellarg($file))), true);
            $tags = json_decode((string) shell_exec(sprintf('%s -j -G1 -struct %s', $exiftool, escapeshellarg($file))), true);
        } finally {
            unlink($file);
        }

        // Lightroom itself writes lower-case booleans in masks, which exiftool reports as minor warnings.
        $this->assertStringNotContainsString('Error', (string) ($validation[0]['Validate'] ?? ''));
        $this->assertSame('Darken Background', $tags[0]['XMP-crs:MaskGroupBasedCorrections'][0]['CorrectionName']);
        $this->assertSame('Mask/Image', $tags[0]['XMP-crs:MaskGroupBasedCorrections'][0]['CorrectionMasks'][0]['What']);
    }

    #[Group('xmp')]
    public function testPresetIsValidForExiftool(): void
    {
        $exiftool = trim((string) shell_exec('command -v exiftool'));
        if ($exiftool === '') {
            $this->markTestSkipped('exiftool is not installed');
        }
        $file = tempnam(sys_get_temp_dir(), 'phpexif-preset-') . '.xmp';
        file_put_contents($file, $this->edit->toPreset('Kiss M <look>', 'Lychee', self::UUID));

        try {
            // -validate outputs the validation result only, so the tags are read separately.
            $validation = json_decode((string) shell_exec(sprintf('%s -j -G1 -validate %s', $exiftool, escapeshellarg($file))), true);
            $tags = json_decode((string) shell_exec(sprintf('%s -j -G1 %s', $exiftool, escapeshellarg($file))), true);
        } finally {
            unlink($file);
        }

        $this->assertSame('OK', $validation[0]['ExifTool:Validate']);
        $this->assertSame('Kiss M <look>', $tags[0]['XMP-crs:Name']);
        $this->assertSame('Normal', $tags[0]['XMP-crs:PresetType']);
        $this->assertSame('+0.47', $tags[0]['XMP-crs:Exposure2012']);
    }
}
