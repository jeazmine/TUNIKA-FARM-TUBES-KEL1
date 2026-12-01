<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductionTable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductionTableController extends Controller
{
    public const TYPES = ['selada', 'pakcoy'];

    public function index(Request $request)
    {
        $type = in_array($request->query('sayur'), self::TYPES, true) ? $request->query('sayur') : 'selada';

        // Tombol pemilih: satu per sayur, lengkap dengan jumlah meja aktifnya.
        $choices = collect(self::TYPES)->map(function ($key) {
            $product = Product::forType($key);

            return [
                'key' => $key,
                'product' => $product,
                'name' => $product?->name ?? ucfirst($key),
                'count' => $product ? ProductionTable::active()->where('product_id', $product->id)->count() : 0,
            ];
        });
        $current = $choices->firstWhere('key', $type);

        // Siap panen dulu, lalu tanam (paling dekat panen di atas), lalu kosong.
        $tables = ProductionTable::with('product')->active()
            ->where('product_id', $current['product']?->id)->orderBy('number')->get()
            ->sortBy(fn ($t) => [['siap_panen' => 0, 'tanam' => 1, 'kosong' => 2][$t->status], -($t->ageInDays() ?? 0), $t->number])
            ->values();

        return view('tables.index', [
            'tables' => $tables,
            'counts' => $tables->countBy('status'),
            'choices' => $choices,
            'current' => $current,
            'newlyPlanted' => session('baru_ditanam'),
            'newlyHarvested' => session('baru_dipanen'),
            'harvestedType' => session('baru_dipanen_tipe'),
        ]);
    }

    /** Form tambah meja (khusus pemilik). */
    public function create(Request $request)
    {
        return view('tables.create', [
            'choices' => collect(self::TYPES)->map(fn ($k) => ['key' => $k, 'product' => Product::forType($k)])->filter(fn ($c) => $c['product']),
            'selected' => $request->query('sayur'),
        ]);
    }

    /** Tambah beberapa meja sekaligus; nomor melanjutkan nomor terakhir sayur itu (termasuk meja nonaktif). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', Rule::in(array_filter(array_map(fn ($k) => Product::forType($k)?->id, self::TYPES)))],
            'jumlah' => ['required', 'integer', 'between:1,20'],
        ], [
            'product_id.required' => 'Pilih sayur untuk meja baru.',
            'product_id.in' => 'Sayur tidak dikenal.',
            'jumlah.required' => 'Isi jumlah meja (1 sampai 20).',
            'jumlah.integer' => 'Jumlah meja harus berupa angka bulat.',
            'jumlah.between' => 'Jumlah meja harus antara 1 sampai 20.',
        ]);

        $last = (int) ProductionTable::where('product_id', $data['product_id'])->max('number');
        if ($last + $data['jumlah'] > 255) {
            return back()->withInput()->withErrors(['jumlah' => 'Nomor meja maksimal 255 per sayur.']);
        }

        $product = Product::findOrFail($data['product_id']);
        foreach (range($last + 1, $last + $data['jumlah']) as $number) {
            ProductionTable::create(['product_id' => $product->id, 'number' => $number, 'status' => 'kosong', 'is_active' => true]);
        }

        $from = str_pad($last + 1, 2, '0', STR_PAD_LEFT);
        $to = str_pad($last + $data['jumlah'], 2, '0', STR_PAD_LEFT);
        ActivityLog::record("Menambah {$data['jumlah']} meja {$product->shortName()} (Meja {$from}–{$to})");

        return redirect()->route('tables.index', ['sayur' => $product->plantType()])
            ->with('success', $data['jumlah'] == 1 ? "Meja {$from} {$product->shortName()} ditambahkan." : "{$data['jumlah']} meja {$product->shortName()} ditambahkan (Meja {$from}–{$to}).");
    }

    /** Nonaktifkan meja yang tidak dipakai (khusus pemilik). Meja yang sedang ditanami ditolak. */
    public function deactivate(ProductionTable $table)
    {
        $table->loadMissing('product');
        $back = redirect()->route('tables.index', ['sayur' => $table->product->plantType()]);

        if ($table->status !== 'kosong') {
            return $back->withErrors(['status' => "{$table->label()} sedang ditanami {$table->product->name}, jadi tidak bisa dinonaktifkan. Panen atau kosongkan dulu."]);
        }

        $table->update(['is_active' => false]);
        ActivityLog::record("Menonaktifkan {$table->label()} ({$table->product->shortName()})");

        return $back->with('success', "{$table->label()} dinonaktifkan dan tidak ditampilkan lagi.");
    }

    public function edit(ProductionTable $table)
    {
        return view('tables.edit', ['table' => $table->load('product')]);
    }

    public function update(Request $request, ProductionTable $table)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['kosong', 'tanam'])],
            'product_id' => ['nullable', $this->sameCrop($table)],
            'planted_at' => ['exclude_if:status,kosong', 'required', 'date', 'before_or_equal:today'],
        ], [
            'planted_at.required' => 'Isi tanggal mulai tanam (hari pertama biji ditanam).',
            'planted_at.before_or_equal' => 'Tanggal mulai tanam tidak boleh di masa depan.',
        ]);
        unset($data['product_id']); // jenis sayur meja tidak bisa diganti dari sini

        if ($data['status'] === 'kosong') {
            $data['planted_at'] = null;
        }

        $table->update($data);
        $table->syncStoredStatus();
        ActivityLog::record("Mengubah {$table->label()} ({$table->product->shortName()}) menjadi {$table->statusLabel()}");

        return redirect()->route('tables.index', ['sayur' => $table->product->plantType()])->with('success', "{$table->label()} diperbarui.");
    }

    /** Mulai tanam cepat dari kartu meja kosong: sayur sesuai jenis meja, tanggal mulai hari ini. */
    public function plant(Request $request, ProductionTable $table)
    {
        $request->validate(['product_id' => ['nullable', $this->sameCrop($table)]]);
        $table->loadMissing('product');

        if (! $table->is_active) {
            return back()->withErrors(['product_id' => "{$table->label()} sudah dinonaktifkan."]);
        }
        if ($table->status !== 'kosong') {
            return back()->withErrors(['product_id' => "{$table->label()} sedang ditanami. Pakai tombol Ubah untuk koreksi."]);
        }

        $table->update(['planted_at' => today()]);
        $table->syncStoredStatus();
        ActivityLog::record("Mulai tanam {$table->label()} · {$table->product->name}");

        return redirect()->route('tables.index', ['sayur' => $table->product->plantType()])
            ->with('success', "{$table->label()} mulai ditanami {$table->product->name}.")
            ->with('baru_ditanam', $table->id);
    }

    /** Meja pakcoy hanya boleh ditanami pakcoy, meja selada hanya selada. */
    private function sameCrop(ProductionTable $table): \Closure
    {
        return function ($attribute, $value, $fail) use ($table) {
            if ($value !== null && $value !== '' && (int) $value !== (int) $table->product_id) {
                $fail("{$table->label()} khusus untuk ".($table->product?->name ?? 'sayur lain').'. Sayur lain tidak bisa ditanam di meja ini.');
            }
        };
    }
}
