<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MejaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'nomor' => $this->number,
            'sayur' => $this->product?->name,
            'status' => $this->status,
            'tanggal_tanam' => $this->planted_at?->toDateString(),
            'perkiraan_siap_panen' => $this->harvestDate()?->toDateString(),
        ];
    }
}
