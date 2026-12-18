<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\GeocodingService;
use App\Services\ShippingService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function search(Request $request, GeocodingService $geocoder)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:150'],
        ]);

        try {
            return response()->json($geocoder->search($data['q']));
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'pesan_error' => 'Pencarian alamat sedang tidak bisa dipakai. Geser titik di peta.',
            ], 503);
        }
    }

    // Ambil alamat berdasarkan posisi pin (reverse geocoding).
    public function reverse(Request $request, GeocodingService $geocoder)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $result = $geocoder->reverse((float) $data['lat'], (float) $data['lng']);

            return response()->json($result ?? ['label' => null]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'pesan_error' => 'Alamat titik ini belum bisa ditemukan. Koordinat pin tetap tersimpan.',
            ], 503);
        }
    }

    // Pratinjau ongkir berdasarkan koordinat peta.
    public function shipping(Request $request, ShippingService $shipping)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'qty' => ['nullable', 'array'],
        ]);

        $subtotal = 0;

        $prices = Product::where('is_active', true)
            ->pluck('price_per_kg', 'id');

        foreach ($data['qty'] ?? [] as $id => $value) {
            $kg = is_scalar($value)
                ? (float) str_replace(',', '.', (string) $value)
                : 0;

            if ($kg > 0 && isset($prices[$id])) {
                $subtotal += (int) round($kg * $prices[$id]);
            }
        }

        $quote = $shipping->quoteForPoint(
            (float) $data['lat'],
            (float) $data['lng']
        );

        return response()->json([
            'subtotal' => $subtotal,
            'jarak_km' => $quote['km'],
            'sumber' => $quote['source'],
            'ongkir' => $quote['fee'],
            'total' => $subtotal + $quote['fee'],
            'pesan_error' => $quote['error'],
        ]);
    }
}
