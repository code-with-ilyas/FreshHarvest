<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Daily cashbook (Phase 8).
 *
 * Cash in/out comes from the payments table (each POS split-payment leg,
 * ledger customer payment, supplier payment and refund is its own row with
 * its own method) plus cash expenses — so nothing is counted twice:
 * a POS cash receipt and a later ledger payment are distinct rows, and
 * bank/JazzCash/Easypaisa legs never enter the cash figures.
 */
class Cashbook
{
    public const IN_TYPES = ['customer_receipt', 'customer_payment'];

    public const OUT_TYPES = ['supplier_payment', 'customer_refund'];

    public static function forDate(string $date): array
    {
        $day = Carbon::parse($date)->toDateString();

        $openingBase = (float) (Setting::get('cash_opening_balance', '0') ?: 0);
        $beforeIn = (float) Payment::where('method', 'cash')->whereIn('type', self::IN_TYPES)
            ->whereDate('payment_date', '<', $day)->sum('amount');
        $beforeOut = (float) Payment::where('method', 'cash')->whereIn('type', self::OUT_TYPES)
            ->whereDate('payment_date', '<', $day)->sum('amount')
            + (float) Expense::where('payment_method', 'cash')
                ->whereDate('expense_date', '<', $day)->sum('amount');
        $opening = round($openingBase + $beforeIn - $beforeOut, 2);

        $payments = Payment::with(['customer', 'supplier'])
            ->where('method', 'cash')->whereDate('payment_date', $day)
            ->orderBy('created_at')->orderBy('id')->get();
        $expenses = Expense::with('category')
            ->where('payment_method', 'cash')->whereDate('expense_date', $day)
            ->orderBy('created_at')->orderBy('id')->get();

        $entries = collect();
        foreach ($payments as $payment) {
            $isIn = in_array($payment->type, self::IN_TYPES, true);
            $entries->push([
                'time' => $payment->created_at,
                'label' => self::paymentLabel($payment),
                'reference' => $payment->reference,
                'in' => $isIn ? (float) $payment->amount : 0.0,
                'out' => $isIn ? 0.0 : (float) $payment->amount,
            ]);
        }
        foreach ($expenses as $expense) {
            $entries->push([
                'time' => $expense->created_at,
                'label' => 'Expense — '.($expense->category?->name ?? 'General').': '.$expense->title,
                'reference' => null,
                'in' => 0.0,
                'out' => (float) $expense->amount,
            ]);
        }
        $entries = $entries->sortBy(fn ($e) => $e['time']?->timestamp ?? 0)->values();

        $balance = $opening;
        $entries = $entries->map(function ($entry) use (&$balance) {
            $balance = round($balance + $entry['in'] - $entry['out'], 2);
            $entry['balance'] = $balance;

            return $entry;
        });

        $cashIn = round((float) $entries->sum('in'), 2);
        $cashOut = round((float) $entries->sum('out'), 2);

        // Non-cash methods for the same day (information only).
        $otherMethods = [];
        foreach (['bank', 'jazzcash', 'easypaisa'] as $method) {
            $in = (float) Payment::where('method', $method)->whereIn('type', self::IN_TYPES)
                ->whereDate('payment_date', $day)->sum('amount');
            $out = (float) Payment::where('method', $method)->whereIn('type', self::OUT_TYPES)
                ->whereDate('payment_date', $day)->sum('amount')
                + (float) Expense::where('payment_method', $method)
                    ->whereDate('expense_date', $day)->sum('amount');
            $otherMethods[$method] = ['in' => round($in, 2), 'out' => round($out, 2)];
        }

        return [
            'date' => $day,
            'openingBase' => $openingBase,
            'opening' => $opening,
            'cashIn' => $cashIn,
            'cashOut' => $cashOut,
            'closing' => round($opening + $cashIn - $cashOut, 2),
            'entries' => $entries,
            'otherMethods' => $otherMethods,
        ];
    }

    private static function paymentLabel(Payment $payment): string
    {
        return match ($payment->type) {
            'customer_receipt' => 'Cash sale receipt'.($payment->customer ? ' — '.$payment->customer->name : ' (walk-in)'),
            'customer_payment' => 'Customer payment'.($payment->customer ? ' — '.$payment->customer->name : ''),
            'supplier_payment' => 'Supplier payment'.($payment->supplier ? ' — '.$payment->supplier->name : ''),
            'customer_refund' => 'Sale return refund'.($payment->customer ? ' — '.$payment->customer->name : ''),
            default => ucfirst(str_replace('_', ' ', $payment->type)),
        };
    }
}
