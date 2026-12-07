<?php

namespace App\Services;

use App\Models\Area;

/** Aturan ongkir. Dipakai pratinjau, form pembeli, dan form pesanan WhatsApp staf. */
class ShippingService
{
    public function __construct(private DistanceService $distance)
    {
    }

    /** ongkir = max(minimal, ceil(km) x tarif per km), dibulatkan ke atas ke Rp 1.000. */
    public static function fee(float $km): int
    {
        $raw = max((int) config('tunika.ongkir.minimal'), (int) ceil($km) * (int) config('tunika.ongkir.per_km'));

        return (int) ceil($raw / 1000) * 1000;
    }

    /**
     * @return array{km: float, source: string, fee: int, lat: ?float, lng: ?float, error: ?string}
     */
    public function quote(Area $area, ?float $lat = null, ?float $lng = null): array
    {
        if ($lat === null || $lng === null) {
            $lat = $lng = null;
        }
        ['km' => $km, 'source' => $source] = $this->distance->distanceKm($lat, $lng, $area);
        $max = (float) config('tunika.ongkir.maks_km');

        return [
            'km' => $km,
            'source' => $source,
            'fee' => self::fee($km),
            'lat' => $lat,
            'lng' => $lng,
            'error' => $km > $max
                ? 'Maaf, alamat ini '.self::kmText($km).' dari kebun, di luar jangkauan kirim (paling jauh '.self::kmText($max).').'
                : null,
        ];
    }

    public static function kmText(float $km): string
    {
        return rtrim(rtrim(number_format($km, 1, ',', '.'), '0'), ',').' km';
    }

    public static function sourceText(?string $source): string
    {
        return $source === 'osm' ? 'dihitung lewat OpenStreetMap' : 'perkiraan jarak kecamatan';
    }
}
