<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Cashbook — {{ $book['date'] }} — {{ $shopName }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1E293B; margin: 32px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #15803D; padding-bottom: 14px; }
        .shop { font-size: 24px; font-weight: 800; color: #166534; }
        .tag { font-size: 12px; color: #64748B; }
        .inv { text-align: right; font-size: 13px; }
        .inv b { font-size: 16px; color: #166534; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 13px; }
        th { background: #166534; color: #fff; text-align: left; padding: 8px 10px; }
        td { padding: 8px 10px; border-bottom: 1px solid #E2E8F0; }
        .right { text-align: right; }
        .totals { margin-left: auto; width: 340px; margin-top: 16px; font-size: 13px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .grand { border-top: 2px solid #15803D; font-weight: 800; font-size: 15px; color: #166534; }
        .foot { margin-top: 28px; font-size: 11px; color: #94A3B8; text-align: center; }
        .actions { margin-bottom: 16px; }
        .actions button { background: #15803D; color: #fff; border: 0; border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 700; cursor: pointer; }
        @media print { body { margin: 12px; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions"><button onclick="window.print()">Print / Save PDF</button></div>
    <div class="head">
        <div>
            @if ($logoUrl)<img src="{{ $logoUrl }}" alt="" style="height:48px;margin-bottom:6px">@endif
            <div class="shop">{{ $shopName }}</div>
            <div class="tag">Kaju, Pista, Badam — Fresh & Pure</div>
        </div>
        <div class="inv">
            <b>Daily Cashbook</b><br>
            Date: {{ \Illuminate\Support\Carbon::parse($book['date'])->format('d-m-Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Detail</th><th>Reference</th><th class="right">Cash In (Rs)</th><th class="right">Cash Out (Rs)</th><th class="right">Balance (Rs)</th></tr>
        </thead>
        <tbody>
            <tr>
                <td><b>Opening cash</b></td><td>—</td><td class="right">—</td><td class="right">—</td>
                <td class="right"><b>{{ number_format($book['opening'], 2) }}</b></td>
            </tr>
            @forelse ($book['entries'] as $entry)
                <tr>
                    <td>{{ $entry['label'] }}</td>
                    <td>{{ $entry['reference'] ?? '—' }}</td>
                    <td class="right">{{ $entry['in'] > 0 ? number_format($entry['in'], 2) : '—' }}</td>
                    <td class="right">{{ $entry['out'] > 0 ? number_format($entry['out'], 2) : '—' }}</td>
                    <td class="right"><b>{{ number_format($entry['balance'], 2) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;color:#64748B">No cash entries on this date.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="totals">
        <div><span>Opening Cash</span><b>Rs {{ number_format($book['opening'], 2) }}</b></div>
        <div><span>Cash In</span><b>Rs {{ number_format($book['cashIn'], 2) }}</b></div>
        <div><span>Cash Out</span><b>Rs {{ number_format($book['cashOut'], 2) }}</b></div>
        <div class="grand"><span>Closing Cash</span><span>Rs {{ number_format($book['closing'], 2) }}</span></div>
        @if ($reconciliation)
            <div><span>Counted Cash</span><b>Rs {{ number_format((float) $reconciliation->counted_cash, 2) }}</b></div>
            <div><span>Difference</span><b>Rs {{ number_format((float) $reconciliation->difference, 2) }}</b></div>
        @endif
    </div>

    <p class="foot">{{ $shopName }} — Daily Cashbook {{ \Illuminate\Support\Carbon::parse($book['date'])->format('d-m-Y') }}</p>
    <script>
        window.addEventListener('afterprint', function () { window.close(); });
    </script>
</body>
</html>
