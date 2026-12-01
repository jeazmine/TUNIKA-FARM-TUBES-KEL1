<?php

namespace App\View\Components;

use App\Models\ProductionTable;
use Illuminate\View\Component;
use Illuminate\View\View;

/** Gambar meja hidroponik (SVG) dengan tanaman yang ukurannya mengikuti umur. */
class MejaHidroponik extends Component
{
    public function __construct(
        public ProductionTable $meja,
        /** null, 'tanam' (baru ditanam) atau 'panen' (baru dipanen) */
        public ?string $anim = null,
        /** bentuk tanaman jika meja sudah dikosongkan (animasi panen) */
        public ?string $tipe = null,
    ) {
    }

    public function render(): View
    {
        $tipe = $this->tipe ?? $this->meja->product?->plantType() ?? 'selada';
        $scale = $this->anim === 'panen' ? 1.08 : $this->meja->plantScale();

        return view('components.meja-hidroponik', [
            'bentuk' => $tipe,
            'scale' => $scale,
            'ready' => $this->anim === null && $this->meja->status === 'siap_panen',
        ]);
    }
}
