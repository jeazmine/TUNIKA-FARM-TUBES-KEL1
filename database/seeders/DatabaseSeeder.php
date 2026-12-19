<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Harvest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductionTable;
use App\Models\User;
use App\Services\ShippingService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create(['name' => 'Iklil', 'email' => 'pemilik@tunika.id', 'password' => 'pemilik123', 'role' => 'pemilik']);
        $staff = User::create(['name' => 'Nendi', 'email' => 'staf@tunika.id', 'password' => 'staf123', 'role' => 'staf']);

        $selada = Product::create(['name' => 'Selada Keriting Hijau', 'price_per_kg' => 25000, 'stock_kg' => 150, 'min_stock_kg' => 30]);
        $pakcoy = Product::create(['name' => 'Pakcoy', 'price_per_kg' => 22000, 'stock_kg' => 60, 'min_stock_kg' => 30]);

        // Koordinat kebun (Cibadak, Sukabumi) dari FARM_LAT/FARM_LNG; cadangan jika .env belum diisi.
        if (! is_numeric(config('tunika.farm.lat')) || ! is_numeric(config('tunika.farm.lng'))) {
            config(['tunika.farm.lat' => -6.8800625, 'tunika.farm.lng' => 106.7757969]);
        }

        $customers = collect([
            ['Resto Sari Rasa', 'Resto', '081234567801', 'Jl. Merdeka No. 12', -6.8905, 106.7850],
            ['CV Hijau Segar', 'Supplier', '081234567802', 'Pasar Induk Blok C-4', -6.9100, 106.8100],
            ['Pak Dedi', 'Broker', '081234567803', 'Jl. Kenanga No. 7', -6.8600, 106.7400],
            ['Kedai Daun', 'Resto', '081234567804', 'Jl. Sudirman No. 45', -6.9300, 106.7600],
            ['Toko Sayur Bu Ani', 'Supplier', '081234567805', 'Jl. Melati No. 3', -6.8750, 106.8300],
        ])->map(fn ($c) => Customer::create(['name' => $c[0], 'whatsapp' => $c[2], 'address' => $c[3], 'latitude' => $c[4], 'longitude' => $c[5]]));

        // 20 meja produksi: 14 selada, 6 pakcoy
        $this->call(ProductionTableSeeder::class);

        // Riwayat panen
        $emptyTables = ProductionTable::empty()->orderBy('id')->get();
        foreach (range(0, 5) as $i) {
            Harvest::create([
                'production_table_id' => $emptyTables[$i % 2]->id,
                'product_id' => $emptyTables[$i % 2]->product_id,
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
        // Garis lurus saja: seeding tidak boleh memanggil OSRM.
        $quote = app(ShippingService::class)->quoteForPoint((float) $customer->latitude, (float) $customer->longitude, true);
        $order->update(['subtotal' => $total, 'shipping_fee' => $quote['fee'], 'shipping_distance_km' => $quote['km'], 'distance_source' => $quote['source'], 'dest_lat' => $quote['lat'], 'dest_lng' => $quote['lng'], 'total' => $total + $quote['fee'], 'created_at' => \Illuminate\Support\Carbon::parse($date)->subDays(2)]);
    }
}
