<?php

namespace App\Services;

use App\Models\Area;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Menghitung jarak pengiriman.
 * Website: rute jalan OSRM, dengan estimasi garis lurus sebagai cadangan.
 * Pesanan staf: tetap mendukung estimasi berdasarkan kecamatan.
 */
class DistanceService
{
    private const URL = 'https://router.project-osrm.org/route/v1/driving/';

    /**
     * Metode lama untuk pesanan staf yang memakai kecamatan.
     */
    public function distanceKm(?float $lat, ?float $lng, Area $area): array
    {
        $km = ($lat !== null && $lng !== null)
            ? $this->routeKm($lat, $lng)
            : null;

        return $km !== null
            ? ['km' => $km, 'source' => 'osm']
            : ['km' => round((float) $area->distance_km, 1), 'source' => 'kecamatan'];
    }

    /**
     * Metode baru untuk pelanggan website.
     * Koordinat tujuan wajib tersedia.
     */
    public function distanceForPoint(float $lat, float $lng): array
    {
        $km = $this->routeKm($lat, $lng);

        if ($km !== null) {
            return ['km' => $km, 'source' => 'osm'];
        }

        return [
            'km' => round($this->straightLineKm($lat, $lng), 1),
            'source' => 'estimasi_garis_lurus',
        ];
    }

    /**
     * Mengambil jarak rute jalan dari OSRM.
     */
    private function routeKm(float $lat, float $lng): ?float
    {
        $farmLat = config('tunika.farm.lat');
        $farmLng = config('tunika.farm.lng');

        if (!is_numeric($farmLat) || !is_numeric($farmLng)) {
            return null;
        }

        $lat = round($lat, 4);
        $lng = round($lng, 4);

        $key = "osrm:{$farmLat},{$farmLng}:{$lat},{$lng}";

        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        try {
            $meters = Http::withUserAgent(config('tunika.osm_user_agent'))
                ->timeout(5)
                ->get(
                    self::URL . "{$farmLng},{$farmLat};{$lng},{$lat}",
                    ['overview' => 'false']
                )
                ->throw()
                ->json('routes.0.distance');
        } catch (\Throwable $e) {
            report($e);
            return null;
        }

        if (!is_numeric($meters)) {
            return null;
        }

        $km = round($meters / 1000, 1);

        Cache::put($key, $km, now()->addDay());

        return $km;
    }

    /**
     * Estimasi jarak garis lurus menggunakan rumus Haversine.
     * Ini bukan jarak jalan dan hanya dipakai ketika OSRM gagal.
     */
    private function straightLineKm(float $lat, float $lng): float
    {
        $farmLat = (float) config('tunika.farm.lat');
        $farmLng = (float) config('tunika.farm.lng');

        $earthRadius = 6371;

        $lat1 = deg2rad($farmLat);
        $lat2 = deg2rad($lat);
        $deltaLat = deg2rad($lat - $farmLat);
        $deltaLng = deg2rad($lng - $farmLng);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
