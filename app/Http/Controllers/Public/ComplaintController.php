<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Order;
use App\Services\ComplaintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function create(string $token)
    {
        $order = $this->find($token);
        if ($reason = $order->complaintBlockReason()) {
            return redirect()->route('order.status', $token)->withErrors(['status' => $reason]);
        }

        return view('public.complaint', compact('order'));
    }

    public function store(Request $request, string $token, ComplaintService $service)
    {
        $order = $this->find($token);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Complaint::TYPES))],
            'order_item_id' => ['nullable', Rule::in($order->items->pluck('id'))],
            'qty_kg' => ['nullable', 'required_with:order_item_id', 'numeric', 'min:0.1'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'photo' => [Rule::requiredIf(in_array($request->input('type'), Complaint::NEEDS_PHOTO, true)), 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'requested' => ['required', Rule::in(array_keys(Complaint::SOLUTIONS))],
            'refund_account' => ['nullable', 'required_if:requested,refund', 'string', 'max:100'],
        ], [
            'type.required' => 'Pilih jenis masalahnya.',
            'qty_kg.required_with' => 'Isi berapa kg yang bermasalah.',
            'description.required' => 'Ceritakan apa yang salah.',
            'description.min' => 'Ceritakan lebih lengkap, minimal 10 huruf.',
            'photo.required' => 'Sertakan foto sayur yang bermasalah.',
            'photo.mimes' => 'Foto harus berupa JPG atau PNG.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.uploaded' => 'Unggahan gagal. Coba lagi dengan file yang lebih kecil.',
            'requested.required' => 'Pilih penyelesaian yang kamu inginkan.',
            'refund_account.required_if' => 'Isi nama bank dan nomor rekening untuk uang kembali.',
        ]);

        $item = $order->items->firstWhere('id', (int) ($data['order_item_id'] ?? 0));
        if ($item && $data['qty_kg'] > $item->qty_kg) {
            return back()->withInput()->withErrors(['qty_kg' => 'Paling banyak '.fmt_kg($item->qty_kg).' sesuai pesananmu.']);
        }
        if (! $item) {
            $data['order_item_id'] = $data['qty_kg'] = null;
        }
        unset($data['photo']);

        $service->file($order, $data, $request->file('photo'));

        return redirect()->route('order.status', $token)->with('success', 'Komplain terkirim. Staf akan meninjaunya.');
    }

    public function photo(Complaint $complaint)
    {
        abort_unless($complaint->order->customer_id === Auth::guard('customer')->id(), 404);
        abort_unless($complaint->photo && Storage::exists($complaint->photo), 404);

        return Storage::response($complaint->photo);
    }

    private function find(string $token): Order
    {
        return Order::with('items.product', 'customer')
            ->where('track_token', $token)
            ->where('customer_id', Auth::guard('customer')->id())
            ->firstOrFail();
    }
}
