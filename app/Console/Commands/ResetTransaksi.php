<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Harvest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Bersihkan data transaksi hasil uji coba sebelum aplikasi dipakai sungguhan.
 * Pengguna, produk, area, dan meja produksi tidak disentuh.
 */
class ResetTransaksi extends Command
{
    protected $signature = 'tunika:reset-transaksi
        {--dengan-panen : Hapus juga riwayat panen}
        {--stok-selada=100 : Stok awal selada (kg)}
        {--stok-pakcoy=50 : Stok awal pakcoy (kg)}';

    protected $description = 'Hapus pesanan, pengeluaran, dan bukti transfer uji coba, lalu kembalikan stok awal';

    public function handle(): int
    {
        $stokSelada = $this->stock('stok-selada');
        $stokPakcoy = $this->stock('stok-pakcoy');
        if ($stokSelada === null || $stokPakcoy === null) {
            $this->error('Stok awal harus berupa angka 0 atau lebih.');

            return self::FAILURE;
        }

        // Pelanggan yang hanya pernah memesan lewat website dianggap berasal dari pesanan uji coba.
        $websiteCustomers = Customer::whereHas('orders')
            ->whereDoesntHave('orders', fn ($q) => $q->where('source', '!=', 'website'))
            ->pluck('id');

        $rows = [
            ['Pesanan', Order::count()],
            ['Item pesanan', OrderItem::count()],
            ['Pengeluaran', Expense::count()],
            ['Log aktivitas pesanan/pengeluaran', $this->logQuery()->count()],
            ['Pelanggan dari pesanan website', $websiteCustomers->count()],
            ['File bukti transfer', count(Storage::files('bukti-bayar'))],
        ];
        if ($this->option('dengan-panen')) {
            $rows[] = ['Riwayat panen', Harvest::count()];
        }

        $this->info('Data yang akan dihapus:');
        $this->table(['Data', 'Jumlah baris/file'], $rows);
        $this->line("Stok diatur ulang: selada {$stokSelada} kg, pakcoy {$stokPakcoy} kg. Pengguna, produk, area, dan meja produksi tetap.");

        if (! $this->confirm('Yakin hapus semua data pesanan dan pengeluaran? (yes/no)', false)) {
            $this->warn('Dibatalkan. Tidak ada data yang diubah.');

            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($websiteCustomers, $stokSelada, $stokPakcoy) {
                OrderItem::query()->delete();
                Order::query()->delete();
                Expense::query()->delete();
                $this->logQuery()->delete();
                Customer::whereIn('id', $websiteCustomers)->delete();
                if ($this->option('dengan-panen')) {
                    Harvest::query()->delete();
                }
                Product::where('name', 'like', 'Selada%')->update(['stock_kg' => $stokSelada]);
                Product::where('name', 'Pakcoy')->update(['stock_kg' => $stokPakcoy]);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Di luar transaksi: ALTER TABLE di MySQL otomatis meng-commit.
        $tables = ['orders', 'order_items', 'expenses'];
        if ($this->option('dengan-panen')) {
            $tables[] = 'harvests';
        }
        foreach ($tables as $table) {
            $this->resetAutoIncrement($table);
        }
        Storage::deleteDirectory('bukti-bayar');

        $this->info('Selesai. Pesanan berikutnya akan memakai kode TF-0001.');

        return self::SUCCESS;
    }

    private function stock(string $option): ?float
    {
        $value = str_replace(',', '.', (string) $this->option($option));

        return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
    }

    private function logQuery()
    {
        return ActivityLog::query()->where(function ($q) {
            foreach (['%TF-%', '%esanan%', '%engeluaran%', '%ukti%', '%embayaran%'] as $pattern) {
                $q->orWhere('message', 'like', $pattern);
            }
        });
    }

    private function resetAutoIncrement(string $table): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        } elseif ($driver === 'sqlite') {
            DB::statement('DELETE FROM sqlite_sequence WHERE name = ?', [$table]);
        }
    }
}
