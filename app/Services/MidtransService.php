<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\MidtransTransaction;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransService
{
    public function __construct(private OrderService $orders) {}

    /** Buat (atau pakai ulang) transaksi Snap dari data session pending_order. */
    public function transaction(array $pending, Customer $customer): MidtransTransaction
    {
        $items = [];
        $goods = 0;
        foreach ($this->orders->buildItems($pending['qty']) as $item) {
            $subtotal = (int) round($item['qty'] * $item['product']->price_per_kg);
            $items[] = [
                'product_id' => $item['product']->id,
                'name' => $item['product']->name,
                'qty_kg' => $item['qty'],
                'price_per_kg' => $item['product']->price_per_kg,
                'subtotal' => $subtotal,
            ];
            $goods += $subtotal;
        }

        $payload = ['pending' => $pending, 'items' => $items, 'subtotal' => $goods];
        $hash = hash('sha256', $customer->id.json_encode($payload));

        $old = MidtransTransaction::where('payload_hash', $hash)
            ->whereIn('status', ['pending', 'paid'])->latest('id')->first();
        if ($old) {
            $this->sync($old);
            if ($old->status !== 'failed') {
                return $old;
            }
        }

        $id = 'TFM-'.now()->format('ymdHis').'-'.Str::upper(Str::random(5));
        $amount = (int) ($goods + $pending['shipping']['fee']);

        $token = Http::withBasicAuth(config('midtrans.server_key'), '')
            ->acceptJson()
            ->post($this->host('app').'/snap/v1/transactions', [
                'transaction_details' => ['order_id' => $id, 'gross_amount' => $amount],
                'customer_details' => ['first_name' => $customer->name, 'phone' => $customer->whatsapp],
            ])
            ->throw()
            ->json('token');

        return MidtransTransaction::create([
            'midtrans_order_id' => $id,
            'customer_id' => $customer->id,
            'amount' => $amount,
            'status' => 'pending',
            'snap_token' => $token,
            'payload_hash' => $hash,
            'payload' => $payload,
        ]);
    }

    /** Tanya status asli ke Midtrans; jika lunas, buat pesanannya. */
    public function sync(MidtransTransaction $trx): void
    {
        if ($trx->status !== 'pending') {
            return;
        }

        $res = Http::withBasicAuth(config('midtrans.server_key'), '')
            ->acceptJson()
            ->get($this->host('api')."/v2/{$trx->midtrans_order_id}/status")
            ->json();

        $status = $res['transaction_status'] ?? null;
        $paid = $status === 'settlement'
            || ($status === 'capture' && ($res['fraud_status'] ?? 'accept') === 'accept');

        if ($paid && (int) round((float) $res['gross_amount']) === $trx->amount) {
            $this->placeOrder($trx);
        } elseif (in_array($status, ['deny', 'cancel', 'expire', 'failure'], true)) {
            $trx->update(['status' => 'failed']);
        }

        $trx->refresh();
    }

    /** Sama dengan aturan OrderService::place, tetapi langsung lunas tanpa bukti unggahan. */
    private function placeOrder(MidtransTransaction $trx): void
    {
        DB::transaction(function () use ($trx) {
            // Kunci agar webhook dan redirect tidak membuat pesanan dobel.
            $trx = MidtransTransaction::lockForUpdate()->find($trx->id);
            if ($trx->status !== 'pending') {
                return;
            }

            $data = $trx->payload;
            $pending = $data['pending'];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);
                if (! $product || $product->stock_kg < $item['qty_kg']) {
                    $trx->update(['status' => 'perlu_refund']);
                    ActivityLog::record("Midtrans {$trx->midtrans_order_id} sudah dibayar tetapi stok habis, perlu refund", 'Midtrans');

                    return;
                }
            }

            $customer = Customer::findOrFail($trx->customer_id);
            $customer->update([
                'address' => $pending['landmark'],
                'latitude' => $pending['lat'],
                'longitude' => $pending['lng'],
            ]);

            $shipping = $pending['shipping'];
            $order = Order::create([
                'code' => Order::nextCode(),
                'customer_id' => $customer->id,
                'delivery_date' => $pending['delivery_date'],
                'status' => 'diproses',
                'payment_status' => 'lunas',
                'payment_submitted_at' => now(),
                'paid_at' => today(),
                'source' => 'website',
                'notes' => $pending['notes'] ?? null,
                'subtotal' => $data['subtotal'],
                'total' => $trx->amount,
                'shipping_fee' => $shipping['fee'],
                'shipping_distance_km' => $shipping['km'],
                'distance_source' => $shipping['source'],
                'dest_lat' => $shipping['lat'],
                'dest_lng' => $shipping['lng'],
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'qty_kg' => $item['qty_kg'],
                    'price_per_kg' => $item['price_per_kg'],
                    'subtotal' => $item['subtotal'],
                ]);
                Product::whereKey($item['product_id'])->decrement('stock_kg', $item['qty_kg']);
            }

            $trx->update(['status' => 'paid', 'order_id' => $order->id]);
            ActivityLog::record("Pesanan {$order->code} lunas lewat Midtrans (".rupiah($order->total).')', $customer->name);
        });
    }

    public function host(string $sub): string
    {
        $env = config('midtrans.is_production') ? '' : '.sandbox';

        return "https://{$sub}{$env}.midtrans.com";
    }
}
