<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Statement — {{ $customer->name }} — {{ $shopName }}</title>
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
        .totals { margin-left: auto; width: 320px; margin-top: 16px; font-size: 13px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .grand { border-top: 2px solid #15803D; font-weight: 800; font-size: 15px; color: #166534; }
        .due { font-weight: 800; color: #DC2626; font-size: 15px; }
        .foot { margin-top: 28px; font-size: 11px; color: #94A3B8; text-align: center; }
        .actions { margin-bottom: 16px; display: flex; gap: 8px; }
        .actions a, .actions button { background: #15803D; color: #fff; border: 0; border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .actions a.wa { background: #166534; }
        @media print { body { margin: 12px; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">Print / Save PDF</button>
        @if ($whatsappUrl)<a class="wa" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">WhatsApp Balance</a>@endif
    </div>
    <div class="head">
        <div>
            @if ($logoUrl)<img src="{{ $logoUrl }}" alt="" style="height:48px;margin-bottom:6px">@endif
            <div class="shop">{{ $shopName }}</div>
            <div class="tag">Kaju, Pista, Badam — Fresh & Pure</div>
        </div>
        <div class="inv">
            <b>Customer Statement</b><br>
            {{ $customer->name }}<br>
            @if ($customer->phone){{ $customer->phone }}<br>@endif
            @if ($customer->address){{ $customer->address }}<br>@endif
            Date: {{ now()->format(config('freshharvest.date_format')) }}
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Date</th><th>Detail</th><th class="right">Debit (Rs)</th><th class="right">Credit (Rs)</th><th class="right">Balance (Rs)</th></tr>
        </thead>
        <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($entry['date'])->format(config('freshharvest.date_format')) }}</td>
                    <td>{{ $entry['label'] }}</td>
                    <td class="right">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '—' }}</td>
                    <td class="right">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '—' }}</td>
                    <td class="right"><b>{{ number_format($entry['balance'], 2) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;color:#64748B">No entries yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="totals">
        <div><span>Total Debit (udhar)</span><span>Rs {{ number_format($totalDebit, 2) }}</span></div>
        <div><span>Total Credit (payments)</span><span>Rs {{ number_format($totalCredit, 2) }}</span></div>
        <div class="grand"><span>Balance</span><span>Rs {{ number_format((float) $customer->current_balance, 2) }}</span></div>
        @if ((float) $customer->current_balance > 0)
            <div class="due"><span>Due (Baqaya)</span><span>Rs {{ number_format((float) $customer->current_balance, 2) }}</span></div>
        @endif
    </div>

    <div class="foot">{{ $shopName }} · Customer statement for {{ $customer->name }} · {{ now()->format(config('freshharvest.date_format')) }}</div>

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 250));
        window.onafterprint = () => { if (window.opener) window.close(); };
    </script>
</body>
</html>
