<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $category = $request->query('kategori', 'semua');

        $query = Expense::with('user')
            ->when($q !== '', fn ($x) => $x->where('description', 'like', "%$q%"))
            ->when(in_array($category, Expense::CATEGORIES), fn ($x) => $x->where('category', $category));

        return view('expenses.index', [
            'total' => (clone $query)->sum('amount'),
            'expenses' => $query->latest('spent_at')->latest('id')->paginate(15)->withQueryString(),
            'categories' => Expense::CATEGORIES,
            'q' => $q,
            'category' => $category,
        ]);
    }

    public function store(Request $request)
    {
        $expense = Expense::create($this->validated($request) + ['user_id' => auth()->id()]);
        ActivityLog::record("Mencatat pengeluaran {$expense->description} ".rupiah($expense->amount));

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran tersimpan.');
    }

    public function edit(Expense $expense)
    {
        return view('expenses.edit', ['expense' => $expense, 'categories' => Expense::CATEGORIES]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));
        ActivityLog::record("Mengubah pengeluaran {$expense->description}");

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran diperbarui.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();
        ActivityLog::record("Menghapus pengeluaran {$expense->description}");

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran dihapus.');
    }

    private function validated(Request $request): array
    {
        $request->merge(['amount' => str_replace(['.', ' ', 'Rp'], '', (string) $request->input('amount'))]);

        return $request->validate([
            'spent_at' => ['required', 'date', 'before_or_equal:today'],
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'description' => ['required', 'string', 'min:3', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ]);
    }
}
