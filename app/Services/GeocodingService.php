<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    private const SEARCH_URL = 'https://photon.komoot.io/api/';
    private const REVERSE_URL = 'https://photon.komoot.io/reverse';

    /**
     * Cari alamat/tempat melalui Photon.
     *
     * @return array<int, array{label: string, lat: float, lng: float}>
     */
    public function search(string $q): array
    {
        $q = trim(preg_replace('/\s+/', ' ', $q));

        if (mb_strlen($q) < 3) {
            return [];
        }

        $key = 'photon:search:' . md5(mb_strtolower($q));

        // Gunakan cache file agar tidak bergantung pada koneksi MySQL.
        return Cache::store('file')->remember(
            $key,
            now()->addHours(12),
            function () use ($q) {
                try {
                    $response = Http::withHeaders([
                        'Accept' => 'application/json',
                        'User-Agent' => config(
                            'tunika.osm_user_agent',
                            'TunikaFarm/1.0'
                        ),
                    ])->timeout(12)->get(self::SEARCH_URL, [
                        'q' => $q,
                        'lang' => 'en',
                        'limit' => 6,
                        'lat' => -6.8800418,
                        'lon' => 106.7758029,
                    ])->throw()->json();

                    return collect($response['features'] ?? [])
                        ->map(function ($feature) {
                            $properties = $feature['properties'] ?? [];
                            $coordinates = $feature['geometry']['coordinates'] ?? null;

                            if (!is_array($coordinates) || count($coordinates) < 2) {
                                return null;
                            }

                            $parts = array_filter([
                                $properties['name'] ?? null,
                                $properties['street'] ?? null,
                                $properties['district'] ?? null,
                                $properties['city'] ?? null,
                                $properties['state'] ?? null,
                            ]);

                            $label = implode(', ', array_unique($parts));

                            if ($label === '') {
                                $label = $properties['country'] ?? 'Lokasi ditemukan';
                            }

                            return [
                                'label' => $label,
                                'lat' => (float) $coordinates[1],
                                'lng' => (float) $coordinates[0],
                            ];
                        })
                        ->filter()
                        ->take(6)
                        ->values()
                        ->all();

                } catch (\Throwable $e) {
                    Log::warning('Photon address search failed', [
                        'query' => $q,
                        'error' => $e->getMessage(),
                    ]);

                    return [];
                }
            }
        );
    }

    /**
     * Ubah koordinat pin menjadi alamat yang dapat dibaca.
     *
     * @return array{label: string}|null
     */
    public function reverse(float $lat, float $lng): ?array
    {
        $key = 'photon:reverse:' . md5(
            round($lat, 5) . ':' . round($lng, 5)
        );

        return Cache::store('file')->remember(
            $key,
            now()->addDays(3),
            function () use ($lat, $lng) {
                try {
                    $response = Http::withHeaders([
                        'Accept' => 'application/json',
                        'User-Agent' => config(
                            'tunika.osm_user_agent',
                            'TunikaFarm/1.0'
                        ),
                    ])->timeout(12)->get(self::REVERSE_URL, [
                        'lat' => $lat,
                        'lon' => $lng,
                        'lang' => 'en',
                    ])->throw()->json();

                    $properties = $response['features'][0]['properexties'] ?? null;

                    if (!$properties) {
                        return null;
                    }

                    $parts = array_filter([
                        $properties['name'] ?? null,
                        $properties['street'] ?? null,
                        $properties['district'] ?? null,
                        $properties['city'] ?? null,
                        $properties['state'] ?? null,
                        $properties['country'] ?? null,
                    ]);

                    return $parts
                        ? ['label' => implode(', ', array_unique($parts))]
                        : null;

                } catch (\Throwable $e) {
                    Log::warning('Photon reverse geocoding failed', [
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'error' => $e->getMessage(),
                    ]);

                    return null;
                }
            }
        );
    }
}
