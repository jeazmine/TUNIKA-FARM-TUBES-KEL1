{{-- anim: null, 'tanam' (baru ditanam) atau 'panen' (baru dipanen). tipe: paksa bentuk tanaman. --}}
@props(['meja', 'anim' => null, 'tipe' => null])
@php
    $bentuk = $tipe ?? $meja->product?->plantType() ?? 'selada';
    // Saat animasi panen, meja sudah kosong tetapi tanaman digambar penuh dulu lalu menyusut.
    $scale = $anim === 'panen' ? 1.08 : $meja->plantScale();
    $ready = $anim === null && $meja->status === 'siap_panen';

    // Empat pipa bertingkat ke depan: pipa belakang lebih pendek, pipa depan lebih lebar dan lebih tebal.
    $pipes = [
        ['y' => 48, 'x' => 76, 'w' => 148, 'h' => 8, 'k' => 0.72],
        ['y' => 68, 'x' => 62, 'w' => 176, 'h' => 9, 'k' => 0.84],
        ['y' => 90, 'x' => 48, 'w' => 204, 'h' => 10, 'k' => 0.95],
        ['y' => 114, 'x' => 32, 'w' => 236, 'h' => 12, 'k' => 1.0],
    ];
    $urut = 0;
    $showPlants = $scale > 0;
@endphp
<svg viewBox="0 0 300 175" width="100%" class="meja-svg {{ $ready ? 'meja-siap' : '' }} {{ $anim ? 'meja-anim-'.$anim : '' }}" style="--s: {{ $scale }}" role="img" aria-label="{{ $meja->label() }}: {{ $meja->product ? $meja->product->name.', '.$meja->statusLabel() : 'belum ditanami' }}">
    {{-- rangka besi: kaki belakang, kaki depan, rangka samping miring --}}
    <g stroke="#8B949B" stroke-width="3" stroke-linecap="round" fill="none">
        <line x1="66" y1="56" x2="66" y2="140"/>
        <line x1="234" y1="56" x2="234" y2="140"/>
        <line x1="66" y1="56" x2="36" y2="122"/>
        <line x1="234" y1="56" x2="264" y2="122"/>
        <line x1="36" y1="122" x2="36" y2="168"/>
        <line x1="264" y1="122" x2="264" y2="168"/>
        <line x1="66" y1="98" x2="234" y2="98" stroke-width="2" opacity=".7"/>
        <line x1="36" y1="146" x2="264" y2="146" stroke-width="2" opacity=".7"/>
    </g>

    @foreach ($pipes as $p)
        <rect x="{{ $p['x'] }}" y="{{ $p['y'] }}" width="{{ $p['w'] }}" height="{{ $p['h'] }}" rx="{{ $p['h'] / 2 }}" fill="#F7F8F6" stroke="#C9D0D4" stroke-width=".8"/>
        <rect x="{{ $p['x'] + 3 }}" y="{{ $p['y'] + $p['h'] - 3 }}" width="{{ $p['w'] - 6 }}" height="1.6" rx=".8" fill="#DDE2E5"/>
        @for ($i = 0; $i < 6; $i++)
            @php
                $cx = round($p['x'] + $p['w'] * ($i + 0.5) / 6, 2);
                $cy = round($p['y'] + $p['h'] * 0.32, 2);
                $urut++;
            @endphp
            <ellipse cx="{{ $cx }}" cy="{{ $cy }}" rx="{{ round(4.6 * $p['k'], 2) }}" ry="{{ round(1.9 * $p['k'], 2) }}" fill="#2B3A40"/>
            @if ($showPlants)
                <g transform="translate({{ $cx }} {{ $cy }}) scale({{ $p['k'] }})">
                    <g class="plant" data-urut="{{ $urut }}" style="--i: {{ $urut }}">
                        @if ($bentuk === 'pakcoy')
                            <rect x="-1.6" y="-6" width="3.2" height="6.4" rx="1.2" fill="#F1F4EA"/>
                            <ellipse cx="-5" cy="-11" rx="3.2" ry="8.5" transform="rotate(-22 -5 -11)" fill="#2F7D44"/>
                            <ellipse cx="5" cy="-11" rx="3.2" ry="8.5" transform="rotate(22 5 -11)" fill="#2F7D44"/>
                            <ellipse cx="0" cy="-12.5" rx="3.7" ry="10" fill="#3C9455"/>
                        @else
                            <g fill="#A8D88E" stroke="#5E9E45" stroke-width=".8">
                                <circle cx="-6" cy="-4.5" r="5.5"/>
                                <circle cx="6" cy="-4.5" r="5.5"/>
                                <circle cx="0" cy="-6.5" r="5.5"/>
                                <circle cx="-3.2" cy="-11.5" r="5.2"/>
                                <circle cx="3.2" cy="-11.5" r="5.2"/>
                            </g>
                        @endif
                    </g>
                </g>
            @endif
        @endfor
    @endforeach

    {{-- papan kayu tipis di depan bawah --}}
    <rect x="28" y="150" width="244" height="7" rx="1.5" fill="#C79B63"/>
    <rect x="28" y="150" width="244" height="2" rx="1" fill="#DDB783"/>
</svg>
