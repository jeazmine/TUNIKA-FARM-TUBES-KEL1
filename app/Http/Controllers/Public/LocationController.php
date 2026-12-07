<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Product;
use App\Services\GeocodingService;
use App\Services\ShippingService;
use Illuminate\Http\Request;

/** Endpoint JSON untuk form pembeli. Browser tidak pernah memanggil Nominatim/OSRM langsung. */
class LocationController extends Controller
{
    public function search(Request $request, GeocodingService $geocoder)
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:150']]);

        try {
            return response()->json($geocoder->search($data['q']));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['pesan_error' => 'Pencarian alamat sedang tidak bisa dipakai. Geser titik di peta atau lanjutkan tanpa titik.'], 503);
        }
    }

    /** Pratinjau ongkir. Angka yang disimpan selalu dihitung ulang saat pesanan dikirim. */
    public function shipping(Request $request, ShippingService $shipping)
    {
        $data = $request->validate([
            'area_id' => ['required', 'exists:areas,id'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'qty' => ['nullable', 'array'],
        ]);

        $subtotal = 0;
        $prices = Product::where('is_active', true)->pluck('price_per_kg', 'id');
        foreach ($data['qty'] ?? [] as $id => $value) {
            $kg = is_scalar($value) ? (float) str_replace(',', '.', (string) $value) : 0;
            if ($kg > 0 && isset($prices[$id])) {
                $subtotal += (int) round($kg * $prices[$id]);
            }
        }

        $quote = $shipping->quote(
            Area::findOrFail($data['area_id']),
            isset($data['lat']) ? (float) $data['lat'] : null,
            isset($data['lng']) ? (float) $data['lng'] : null,
        );

        return response()->json(array_filter([
            'subtotal' => $subtotal,
            'jarak_km' => $quote['km'],
            'sumber' => $quote['source'],
            'ongkir' => $quote['fee'],
            'total' => $subtotal + $quote['fee'],
            'pesan_error' => $quote['error'],
        ], fn ($v) => $v !== null));
    }
}
