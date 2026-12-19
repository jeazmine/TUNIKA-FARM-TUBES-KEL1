<?php

namespace App\Services;

/** Aturan ongkir untuk website dan pesanan staf. */
class ShippingService
{
    public function __construct(private DistanceService $distance)
    {
    }

    /** Ongkir = max(minimal, ceil(km) x tarif per km), dibulatkan ke Rp1.000. */
    public static function fee(float $km): int
    {
        $raw = max(
            (int) config('tunika.ongkir.minimal'),
            (int) ceil($km) * (int) config('tunika.ongkir.per_km')
        );

        return (int) ceil($raw / 1000) * 1000;
    }

    /**
     * Ongkir untuk satu titik koordinat.
     * $straightLineOnly = true melewati OSRM (dipakai seeder).
     */
    public function quoteForPoint(float $lat, float $lng, bool $straightLineOnly = false): array
    {
        ['km' => $km, 'source' => $source] =
            $this->distance->distanceForPoint($lat, $lng, $straightLineOnly);

        return $this->makeQuote($km, $source, $lat, $lng);
    }

    private function makeQuote(
        float $km,
        string $source,
        ?float $lat,
        ?float $lng
    ): array {
        $max = (float) config('tunika.ongkir.maks_km');

        return [
            'km' => $km,
            'source' => $source,
            'fee' => self::fee($km),
            'lat' => $lat,
            'lng' => $lng,
            'error' => $km > $max
                ? 'Maaf, lokasi ini ' . self::kmText($km)
                    . ' dari kebun, di luar jangkauan kirim (paling jauh '
                    . self::kmText($max) . ').'
                : null,
        ];
    }

    public static function kmText(float $km): string
    {
        return rtrim(
            rtrim(number_format($km, 1, ',', '.'), '0'),
            ','
        ) . ' km';
    }

    public static function sourceText(?string $source): string
    {
        return match ($source) {
            'osm' => 'rute jalan OpenStreetMap',
            'estimasi_garis_lurus' => 'estimasi garis lurus (OSRM tidak tersedia)',
            // Pesanan lama sebelum sistem koordinat.
            'kecamatan' => 'perkiraan jarak kecamatan',
            default => 'jarak tidak diketahui',
        };
    }
}
