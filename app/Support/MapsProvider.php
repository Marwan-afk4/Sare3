<?php

namespace App\Support;

/**
 * Store builds send no maps header, so they stay on Google.
 * Local test builds send X-Maps-Provider: geolink.
 */
class MapsProvider
{
    public static function useGeolink(): bool
    {
        if (!app()->bound('request')) {
            return false;
        }

        return request()->header('X-Maps-Provider') === 'geolink';
    }
}
