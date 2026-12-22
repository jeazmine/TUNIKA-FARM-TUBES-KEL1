<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PesananResource extends JsonResource
{
    /** Path bukti transfer dan token link status sengaja tidak disertakan. */
    public function toArray(Request $request): array
    {
        return [
            'kode' => $this->code,
            'pelanggan' => [
                'id' => $this->customer?->id,
                'nama' => $this->customer?->name,
            ],
            'tanggal_kirim' => $this->delivery_date?->toDateString(),
            'status' => $this->status,
            'status_bayar' => $this->payment_status,
            'rincian' => $this->items->map(fn ($item) => [
                'sayur' => $item->product->name,
                'jumlah_kg' => $item->qty_kg,
                'harga_per_kg' => $item->price_per_kg,
                'subtotal' => $item->subtotal,
            ])->all(),
            'subtotal' => $this->subtotal,
            'ongkir' => $this->shipping_fee,
            'jarak_km' => $this->shipping_distance_km,
            'total' => $this->total,
        ];
    }
}
