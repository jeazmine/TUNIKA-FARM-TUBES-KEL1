<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PelangganResource extends JsonResource
{
    /** Kolom dipilih satu per satu supaya password tidak pernah ikut. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->name,
            'whatsapp' => $this->whatsapp,
            'alamat' => $this->address,
            'jumlah_pesanan' => (int) $this->orders_count,
        ];
    }
}
