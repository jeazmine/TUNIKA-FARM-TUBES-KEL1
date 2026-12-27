<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');

        $complaints = Complaint::with('order.customer', 'item.product')
            ->when($status === 'aktif', fn ($q) => $q->whereIn('status', Complaint::OPEN))
            ->when(array_key_exists((string) $status, Complaint::STATUSES), fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(15)->withQueryString();

        return view('complaints.index', compact('complaints', 'status'));
    }

    public function show(Complaint $complaint)
    {
        $complaint->load('order.customer', 'order.items.product', 'item.product');

        return view('complaints.show', compact('complaint'));
    }

    public function process(Request $request, Complaint $complaint, ComplaintService $service)
    {
        $data = $request->validate([
            'resolution' => ['required', Rule::in(array_keys(Complaint::SOLUTIONS))],
            'refund_amount' => ['nullable', 'required_if:resolution,refund', 'integer', 'min:1'],
            'replacement_date' => ['nullable', 'required_if:resolution,kirim_ulang', 'date', 'after_or_equal:today'],
            'staff_note' => ['nullable', 'string', 'max:300'],
        ], [
            'refund_amount.required_if' => 'Isi jumlah uang yang dikembalikan.',
            'replacement_date.required_if' => 'Pilih tanggal kirim pengganti.',
            'replacement_date.after_or_equal' => 'Tanggal pengganti tidak boleh sudah lewat.',
        ]);

        $service->process($complaint, $data + ['refund_amount' => null, 'replacement_date' => null]);

        return back()->with('success', 'Komplain diproses. Pembeli bisa melihat penyelesaiannya.');
    }

    public function finish(Complaint $complaint, ComplaintService $service)
    {
        $service->finish($complaint);

        return back()->with('success', 'Komplain selesai.');
    }

    public function reject(Request $request, Complaint $complaint, ComplaintService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']], [
            'reason.required' => 'Tulis alasan penolakan supaya pembeli paham.',
            'reason.min' => 'Alasan terlalu singkat.',
        ]);

        $service->reject($complaint, $data['reason']);

        return back()->with('success', 'Komplain ditolak.');
    }

    public function photo(Complaint $complaint)
    {
        abort_unless($complaint->photo && Storage::exists($complaint->photo), 404);

        return Storage::response($complaint->photo);
    }
}
