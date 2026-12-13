<?php

namespace PHPExif\LightroomEdit;

/**
 * The lens corrections.
 *
 * A property is null when the photo does not have its setting.
 */
final readonly class LensCorrections
{
    public function __construct(
        /** Whether the lens profile corrections are enabled (crs:LensProfileEnable) */
        public ?bool $profileEnabled = null,
        /** How the profile is chosen: "LensDefaults", "Auto", "Custom" (crs:LensProfileSetup) */
        public ?string $profileSetup = null,
        /** The lens profile (crs:LensProfileName) */
        public ?string $profileName = null,
        /** crs:AutoLateralCA */
        public ?bool $removeChromaticAberration = null,
        /** Manual distortion correction (crs:LensManualDistortionAmount) */
        public ?int $distortion = null,
        /** Manual vignetting correction (crs:VignetteAmount) */
        public ?int $vignetting = null,
        /** crs:DefringePurpleAmount */
        public ?int $defringePurpleAmount = null,
        /** crs:DefringeGreenAmount */
        public ?int $defringeGreenAmount = null,
    ) {
    }
}
