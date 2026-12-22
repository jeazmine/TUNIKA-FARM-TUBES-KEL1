<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->name,
            'harga_per_kg' => $this->price_per_kg,
            'stok_kg' => $this->stock_kg,
            'foto_url' => $this->image ? Storage::disk('public')->url($this->image) : null,
        ];
    }
}
