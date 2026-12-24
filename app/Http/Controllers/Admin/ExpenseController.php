<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Expenses + expense categories (Phase 8). */
class ExpenseController extends Controller
{
    public const METHODS = ['cash', 'bank', 'jazzcash', 'easypaisa'];

    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $expenses = Expense::with('category')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%")));
            })
            ->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.expenses._table', compact('expenses'))->render()]);
        }

        $summary = [
            'today' => (float) Expense::whereDate('expense_date', today())->sum('amount'),
            'month' => (float) Expense::whereBetween('expense_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount'),
            'monthCash' => (float) Expense::where('payment_method', 'cash')
                ->whereBetween('expense_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount'),
            'byCategory' => Expense::query()
                ->leftJoin('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
                ->whereBetween('expenses.expense_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->groupBy('expense_categories.name')
                ->selectRaw('expense_categories.name as name, SUM(expenses.amount) as total')
                ->orderByDesc('total')->limit(5)->get(),
        ];

        return view('admin.expenses.index', compact('expenses', 'search', 'summary'));
    }

    public function create(): View
    {
        return view('admin.expenses.form', [
            'expense' => new Expense(['expense_date' => today(), 'payment_method' => 'cash']),
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Expense::create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.expenses.index')->with('success', 'Expense recorded.');
    }

    public function edit(Expense $expense): View
    {
        return view('admin.expenses.form', [
            'expense' => $expense,
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $expense->update($this->validated($request));

        return redirect()->route('admin.expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }

    // ---- Expense categories ----

    public function categories(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $categories = ExpenseCategory::withCount('expenses')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.expenses._categories_table', compact('categories'))->render()]);
        }

        return view('admin.expenses.categories', compact('categories', 'search'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:expense_categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        ExpenseCategory::create($data + ['is_active' => true]);

        return back()->with('success', 'Expense category created.');
    }

    public function updateCategory(Request $request, ExpenseCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('expense_categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $category->update($data);

        return back()->with('success', 'Expense category updated.');
    }

    public function toggleCategory(ExpenseCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->is_active ? 'Category activated.' : 'Category deactivated.');
    }

    public function destroyCategory(ExpenseCategory $category): RedirectResponse
    {
        if ($category->expenses()->exists()) {
            return back()->with('error', 'This category has expenses. Deactivate it instead of deleting.');
        }
        $category->delete();

        return back()->with('success', 'Expense category deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(self::METHODS)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
