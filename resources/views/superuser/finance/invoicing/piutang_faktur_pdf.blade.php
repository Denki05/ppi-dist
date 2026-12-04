<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 22px 24px 34px; }
        body { font-family: Arial, sans-serif; font-size: 11px; color: #263445; }
        h2 { margin: 0 0 5px; color: #17365D; font-size: 21px; font-weight: bold; text-align: center; }
        .period { margin-bottom: 16px; color: #64748B; font-size: 11px; text-align: center; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { padding: 8px 4px; color: #fff; background: #17365D; text-align: left; font-size: 10px; font-weight: bold; }
        td { padding: 6px 4px; vertical-align: middle; }
        .customer td { padding-top: 8px; padding-bottom: 8px; color: #17365D; background: #EAF1F8; font-size: 12px; font-weight: bold; }
        .detail td { border-bottom: 1px solid #E5EAF0; font-size: 11px; }
        .subtotal td { padding-top: 8px; padding-bottom: 9px; color: #176B67; background: #F1F8F7; font-size: 11px; font-weight: bold; border-bottom: 1px solid #D7E8E6; }
        .subtotal-label, .grand-total-label { text-align: right; }
        .grand-total td { padding-top: 9px; padding-bottom: 9px; color: #fff; background: #17365D; font-size: 11px; font-weight: bold; }
        .number { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
    </style>
</head>
<body>
    <h2>Laporan Piutang Faktur</h2>
    <div class="period">Periode: {{ \Carbon\Carbon::parse($startDate)->format('d-m-Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d-m-Y') }}</div>
    <table>
        <colgroup>
            <col style="width: 11%">
            <col style="width: 12%">
            <col style="width: 12%">
            <col style="width: 15%">
            <col style="width: 16%">
            <col style="width: 11%">
            <col style="width: 11%">
            <col style="width: 12%">
        </colgroup>
        <thead>
            <tr>
                <th>No. Faktur</th>
                <th>Tanggal Faktur</th>
                <th>Jatuh Tempo</th>
                <th class="number">Nilai Faktur</th>
                <th class="number">Hutang (Asing)</th>
                <th class="center">Tempo</th>
                <th class="center">Status</th>
                <th class="center">Officer</th>
            </tr>
        </thead>
        <tbody>
            @php($grandAmount = 0)
            @php($grandDebt = 0)
            @foreach ($rows->groupBy('customer') as $customer => $customerRows)
                @php($customerAmount = $customerRows->sum('amount'))
                @php($customerDebt = $customerRows->sum('debt'))
                @php($grandAmount += $customerAmount)
                @php($grandDebt += $customerDebt)
                <tr class="customer">
                    <td colspan="8">{{ $customer }}</td>
                </tr>
                @foreach ($customerRows as $row)
                    <tr class="detail">
                        <td>{{ $row['invoice'] }}</td>
                        <td>{{ $row['invoice_date'] }}</td>
                        <td>{{ $row['due_date'] }}</td>
                        <td class="number">{{ number_format($row['amount'], 2, ',', '.') }}</td>
                        <td class="number">{{ number_format($row['debt'], 2, ',', '.') }}</td>
                        <td class="center">{{ $row['tempo'] }}</td>
                        <td class="center">{{ $row['status'] }}</td>
                        <td class="center">{{ $row['officer'] }}</td>
                    </tr>
                @endforeach
                <tr class="subtotal">
                    <td colspan="3" class="subtotal-label">Total Customer</td>
                    <td class="number">{{ number_format($customerAmount, 2, ',', '.') }}</td>
                    <td class="number">{{ number_format($customerDebt, 2, ',', '.') }}</td>
                    <td colspan="3"></td>
                </tr>
            @endforeach
            <tr class="grand-total">
                <td colspan="3" class="grand-total-label">TOTAL KESELURUHAN</td>
                <td class="number">{{ number_format($grandAmount, 2, ',', '.') }}</td>
                <td class="number">{{ number_format($grandDebt, 2, ',', '.') }}</td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
