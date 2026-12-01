<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Harvest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductionTable;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data awal untuk demo. Jalankan dengan:
 *   php artisan migrate:fresh --seed
 *
 * Akun demo:
 *   Pemilik : pemilik@tunika.id / pemilik123
 *   Staf    : staf@tunika.id    / staf123
 *
 * Nama pelanggan, harga, dan angka transaksi adalah CONTOH.
 * Ganti dengan data asli dari Tunika Farm sebelum demo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create(['name' => 'A. Iklil', 'email' => 'pemilik@tunika.id', 'password' => 'pemilik123', 'role' => 'pemilik']);
        $staff = User::create(['name' => 'Nendi', 'email' => 'staf@tunika.id', 'password' => 'staf123', 'role' => 'staf']);

        $selada = Product::create(['name' => 'Selada Keriting Hijau', 'price_per_kg' => 25000, 'stock_kg' => 150, 'min_stock_kg' => 30]);
        $pakcoy = Product::create(['name' => 'Pakcoy', 'price_per_kg' => 22000, 'stock_kg' => 60, 'min_stock_kg' => 30]);

        // Area contoh dulu, supaya setiap pelanggan contoh punya area.
        $this->call(AreaSeeder::class);
        $areas = Area::orderBy('id')->get();

        $customers = collect([
            ['Resto Sari Rasa', 'Resto', '081234567801', 'Jl. Merdeka No. 12'],
            ['CV Hijau Segar', 'Supplier', '081234567802', 'Pasar Induk Blok C-4'],
            ['Pak Dedi', 'Broker', '081234567803', 'Jl. Kenanga No. 7'],
            ['Kedai Daun', 'Resto', '081234567804', 'Jl. Sudirman No. 45'],
            ['Toko Sayur Bu Ani', 'Supplier', '081234567805', 'Jl. Melati No. 3'],
        ])->map(fn ($c, $i) => Customer::create(['name' => $c[0], 'type' => $c[1], 'whatsapp' => $c[2], 'address' => $c[3], 'area_id' => $areas[$i % $areas->count()]->id]));

        // 14 meja produksi: 7 siap panen, 3 tanam, 2 semai, 2 kosong
        $layout = [
            ['siap_panen', $selada, 30], ['siap_panen', $selada, 32], ['siap_panen', $selada, 30],
            ['siap_panen', $selada, 29], ['siap_panen', $selada, 31], ['siap_panen', $pakcoy, 30],
            ['siap_panen', $pakcoy, 28], ['tanam', $selada, 14], ['tanam', $selada, 10],
            ['tanam', $pakcoy, 12], ['semai', $selada, 5], ['semai', $pakcoy, 4],
            ['kosong', null, null], ['kosong', null, null],
        ];
        foreach ($layout as $i => [$status, $product, $age]) {
            ProductionTable::create([
                'number' => $i + 1,
                'status' => $status,
                'product_id' => $product?->id,
                'planted_at' => $age ? today()->subDays($age) : null,
            ]);
        }

        // Riwayat panen
        $emptyTables = ProductionTable::where('status', 'kosong')->pluck('id');
        foreach (range(0, 5) as $i) {
            Harvest::create([
                'production_table_id' => $emptyTables[$i % 2],
                'product_id' => $i % 2 ? $pakcoy->id : $selada->id,
                'user_id' => $staff->id,
                'harvested_at' => today()->subDays($i * 4 + 1),
                'weight_kg' => 28 + ($i % 4),
            ]);
        }

        // 20 pesanan lama (sudah selesai) pada hari kirim Senin/Rabu/Jumat
        $pastDates = [];
        $d = today()->subDay();
        while (count($pastDates) < 20) {
            if (in_array($d->dayOfWeekIso, [1, 3, 5])) {
                $pastDates[] = $d->copy();
            }
            $d = $d->subDay();
        }
        $pastDates = array_reverse($pastDates);

        foreach ($pastDates as $i => $date) {
            $items = [[$selada, 15 + ($i * 7 % 4) * 5]];
            if ($i % 3 !== 0) {
                $items[] = [$pakcoy, 10 + ($i * 3 % 3) * 5];
            }
            $this->order($customers[$i % 5], $items, $date, 'selesai', $date, $i % 2 ? 'website' : 'whatsapp');
        }

        // 5 pesanan aktif: 3 menunggu verifikasi, 2 sudah diproses
        $next = Order::deliveryDates(2);
        $this->order($customers[0], [[$selada, 20]], $next[0], 'menunggu_verifikasi', null, 'website', 'Kirim sebelum jam 9 pagi');
        $this->order($customers[1], [[$selada, 40], [$pakcoy, 30]], $next[0], 'menunggu_verifikasi', null, 'website');
        $this->order($customers[2], [[$pakcoy, 25]], $next[1], 'menunggu_verifikasi', null, 'whatsapp');
        $this->order($customers[3], [[$selada, 15], [$pakcoy, 10]], $next[0], 'diproses', today(), 'website');
        $this->order($customers[4], [[$selada, 30]], $next[1], 'diproses', today(), 'whatsapp');

        // Pengeluaran rutin 9 minggu terakhir
        foreach (range(0, 8) as $w) {
            Expense::create(['spent_at' => today()->subDays($w * 7 + 2), 'category' => 'Nutrisi', 'description' => 'Nutrisi AB Mix 10 liter', 'amount' => 420000, 'user_id' => $staff->id]);
            Expense::create(['spent_at' => today()->subDays($w * 7 + 4), 'category' => 'Transportasi', 'description' => 'Bensin antar pesanan', 'amount' => 150000, 'user_id' => $staff->id]);
            if ($w % 2 === 0) {
                Expense::create(['spent_at' => today()->subDays($w * 7 + 5), 'category' => 'Bibit & Benih', 'description' => 'Benih selada dan pakcoy', 'amount' => 185000, 'user_id' => $owner->id]);
            }
        }
        foreach (range(0, 2) as $m) {
            Expense::create(['spent_at' => today()->subMonthsNoOverflow($m)->startOfMonth(), 'category' => 'Listrik & Air', 'description' => 'Listrik pompa dan lampu', 'amount' => 350000, 'user_id' => $owner->id]);
        }

        ActivityLog::create(['actor' => 'Sistem', 'message' => 'Data contoh dimuat']);
    }

    private function order(Customer $customer, array $items, $date, string $status, $paidAt, string $source, ?string $notes = null): void
    {
        $order = Order::create([
            'code' => Order::nextCode(),
            'customer_id' => $customer->id,
            'delivery_date' => $date,
            'status' => $status,
            'payment_status' => $paidAt ? 'lunas' : 'belum',
            // Semua pesanan contoh sudah masuk panel; yang paidAt null menunggu dicek staf.
            'payment_submitted_at' => now(),
            'paid_at' => $paidAt,
            'source' => $source,
            'notes' => $notes,
        ]);
        $total = 0;
        foreach ($items as [$product, $qty]) {
            $subtotal = $qty * $product->price_per_kg;
            $order->items()->create(['product_id' => $product->id, 'qty_kg' => $qty, 'price_per_kg' => $product->price_per_kg, 'subtotal' => $subtotal]);
            $total += $subtotal;
        }
        $order->update(['total' => $total, 'created_at' => \Illuminate\Support\Carbon::parse($date)->subDays(2)]);
    }
}
