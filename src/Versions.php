<?php

declare(strict_types=1);

namespace Touch\Console;

use Composer\InstalledVersions;

/** @internal */
final class Versions
{
    public static function of(string $package): string
    {
        return self::label(
            InstalledVersions::isInstalled($package) ? InstalledVersions::getPrettyVersion($package) : null,
        );
    }

    /** Composer makes up "1.0.0+no-version-set" for a checkout without tags: that is not a version. */
    public static function label(?string $version): string
    {
        return $version === null || str_ends_with($version, '+no-version-set') ? 'dev' : $version;
    }
}
