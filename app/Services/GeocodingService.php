<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Cari alamat lewat Nominatim (OpenStreetMap).
 * Aturan pemakaian Nominatim: wajib User-Agent yang jelas, dilarang pencarian tiap ketikan
 * (hanya saat pembeli menekan "Cari"), dan hasil sebaiknya disimpan di cache.
 */
class GeocodingService
{
    private const URL = 'https://nominatim.openstreetmap.org/search';

    /**
     * @return array<int, array{label: string, lat: float, lng: float}> paling banyak 5 hasil
     *
     * @throws \Illuminate\Http\Client\ConnectionException|\Illuminate\Http\Client\RequestException
     */
    public function search(string $q): array
    {
        $q = trim(preg_replace('/\s+/', ' ', $q));
        if (mb_strlen($q) < 3) {
            return [];
        }

        // Cache::remember tidak menyimpan apa pun jika permintaan melempar error.
        return Cache::remember('geocode:'.md5(mb_strtolower($q)), now()->addDays(7), function () use ($q) {
            $rows = Http::withUserAgent(config('tunika.osm_user_agent'))
                ->timeout(5)
                ->get(self::URL, ['format' => 'jsonv2', 'countrycodes' => 'id', 'limit' => 5, 'q' => $q])
                ->throw()
                ->json();

            return collect($rows)
                ->filter(fn ($r) => isset($r['display_name'], $r['lat'], $r['lon']))
                ->take(5)
                ->map(fn ($r) => ['label' => $r['display_name'], 'lat' => (float) $r['lat'], 'lng' => (float) $r['lon']])
                ->values()->all();
        });
    }
}
