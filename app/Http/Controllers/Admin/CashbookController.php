<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashReconciliation;
use App\Models\Setting;
use App\Support\Cashbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Daily Cashbook + reconciliation (Phase 8). */
class CashbookController extends Controller
{
    public function index(Request $request): View
    {
        $date = $this->date($request);
        $book = Cashbook::forDate($date);
        $reconciliation = CashReconciliation::whereDate('reconciliation_date', $date)->first();

        return view('admin.cashbook.index', compact('book', 'reconciliation'));
    }

    public function print(Request $request): View
    {
        $date = $this->date($request);
        $book = Cashbook::forDate($date);
        $reconciliation = CashReconciliation::whereDate('reconciliation_date', $date)->first();
        return view('admin.cashbook.print', [
            'book' => $book,
            'reconciliation' => $reconciliation,
            'shopName' => Setting::shopName(),
            'logoUrl' => Setting::logoUrl(),
        ]);
    }

    public function storeReconciliation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'counted_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $book = Cashbook::forDate($data['date']);
        $counted = round((float) $data['counted_cash'], 2);

        $reconciliation = CashReconciliation::whereDate('reconciliation_date', $book['date'])->first()
            ?? new CashReconciliation(['reconciliation_date' => $book['date']]);
        $reconciliation->fill([
                'system_closing' => $book['closing'],
                'counted_cash' => $counted,
                'difference' => round($counted - $book['closing'], 2),
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ])->save();

        return redirect()->route('admin.cashbook.index', ['date' => $book['date']])
            ->with('success', 'Cash reconciliation saved.');
    }

    public function updateOpening(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'cash_opening_balance' => ['required', 'numeric', 'min:0'],
        ]);

        Setting::set('cash_opening_balance', (string) round((float) $data['cash_opening_balance'], 2));

        return redirect()->route('admin.cashbook.index', ['date' => $data['date']])
            ->with('success', 'Opening cash balance saved.');
    }

    private function date(Request $request): string
    {
        $date = (string) $request->query('date', today()->toDateString());

        return strtotime($date) !== false ? date('Y-m-d', strtotime($date)) : today()->toDateString();
    }
}
