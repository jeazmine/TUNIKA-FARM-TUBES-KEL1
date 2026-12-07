<?php

namespace App\Services;

use App\Models\Area;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Jarak jalan dari kebun ke pembeli lewat OSRM, dengan cadangan jarak kecamatan (jalan tanpa internet). */
class DistanceService
{
    private const URL = 'https://router.project-osrm.org/route/v1/driving/';

    /** @return array{km: float, source: string} source: 'osm' atau 'kecamatan' */
    public function distanceKm(?float $lat, ?float $lng, Area $area): array
    {
        $km = ($lat !== null && $lng !== null) ? $this->routeKm($lat, $lng) : null;

        return $km !== null
            ? ['km' => $km, 'source' => 'osm']
            : ['km' => round((float) $area->distance_km, 1), 'source' => 'kecamatan'];
    }

    /** Jarak rute dalam km, atau null jika koordinat kebun belum diisi / OSRM tidak bisa dihubungi. */
    private function routeKm(float $lat, float $lng): ?float
    {
        $farmLat = config('tunika.farm.lat');
        $farmLng = config('tunika.farm.lng');
        if (! is_numeric($farmLat) || ! is_numeric($farmLng)) {
            return null;
        }

        $lat = round($lat, 4);
        $lng = round($lng, 4);
        $key = "osrm:{$farmLat},{$farmLng}:{$lat},{$lng}";

        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        try {
            // OSRM memakai urutan bujur,lintang (lng,lat).
            $meters = Http::withUserAgent(config('tunika.osm_user_agent'))
                ->timeout(5)
                ->get(self::URL."{$farmLng},{$farmLat};{$lng},{$lat}", ['overview' => 'false'])
                ->throw()
                ->json('routes.0.distance');
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if (! is_numeric($meters)) {
            return null;
        }

        $km = round($meters / 1000, 1);
        Cache::put($key, $km, now()->addDay()); // kegagalan tidak disimpan, supaya dicoba lagi

        return $km;
    }
}
