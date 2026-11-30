<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Kelola kota, kecamatan, dan jarak ke kebun. Khusus pemilik (dibatasi di routes). */
class AreaController extends Controller
{
    public function index()
    {
        return view('areas.index', [
            'areas' => Area::withCount('customers')->orderBy('city')->orderBy('district')->get(),
        ]);
    }

    public function create()
    {
        return view('areas.form', ['area' => new Area, 'cities' => $this->cities()]);
    }

    public function store(Request $request)
    {
        $area = Area::create($this->validated($request));
        ActivityLog::record("Menambah area {$area->label()} ({$area->distanceText()})");

        return redirect()->route('areas.index')->with('success', 'Area ditambahkan.');
    }

    public function edit(Area $area)
    {
        return view('areas.form', ['area' => $area, 'cities' => $this->cities()]);
    }

    public function update(Request $request, Area $area)
    {
        $area->update($this->validated($request, $area));
        ActivityLog::record("Mengubah area {$area->label()} ({$area->distanceText()})");

        return redirect()->route('areas.index')->with('success', 'Area diperbarui.');
    }

    public function destroy(Area $area)
    {
        $used = $area->customers()->count();
        if ($used > 0) {
            return back()->withErrors(['area' => "{$area->label()} dipakai {$used} pelanggan, jadi tidak bisa dihapus. Pindahkan pelanggannya ke area lain dulu."]);
        }
        $area->delete();
        ActivityLog::record("Menghapus area {$area->label()}");

        return redirect()->route('areas.index')->with('success', 'Area dihapus.');
    }

    private function cities()
    {
        return Area::orderBy('city')->pluck('city')->unique()->values();
    }

    private function validated(Request $request, ?Area $area = null): array
    {
        $request->merge([
            'city' => trim((string) $request->input('city')),
            'district' => trim((string) $request->input('district')),
            'distance_km' => str_replace(',', '.', (string) $request->input('distance_km')),
        ]);

        return $request->validate([
            'city' => ['required', 'string', 'min:3', 'max:80'],
            'district' => [
                'required', 'string', 'min:3', 'max:80',
                Rule::unique('areas', 'district')->where('city', $request->input('city'))->ignore($area),
            ],
            'distance_km' => ['required', 'numeric', 'min:0.1', 'max:999', 'decimal:0,1'],
        ], [
            'city.required' => 'Isi nama kota atau kabupaten.',
            'district.required' => 'Isi nama kecamatan.',
            'district.unique' => 'Kecamatan ini sudah terdaftar di kota tersebut.',
            'distance_km.required' => 'Isi jarak ke kebun dalam km.',
            'distance_km.numeric' => 'Jarak harus berupa angka, misalnya 12,5.',
            'distance_km.min' => 'Jarak minimal 0,1 km.',
            'distance_km.max' => 'Jarak terlalu besar. Maksimal 999 km.',
            'distance_km.decimal' => 'Jarak maksimal 1 angka di belakang koma.',
        ]);
    }
}
