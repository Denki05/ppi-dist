<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle ?? 'Laporan Register Customer' }}</title>
    <style>
        @page { margin: 14pt; }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1f2937;
        }

        h3 {
            text-align: center;
            margin: 0 0 3pt;
            font-size: 11.5pt;
        }

        .period {
            text-align: center;
            margin-bottom: 10pt;
            font-size: 9pt;
            color: #374151;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.4pt;
        }

        th, td {
            border: 0.5pt solid #6b7280;
            padding: 3pt 3pt;
            word-break: break-word;
        }

        th {
            background-color: #e5edf8;
            text-align: center;
            font-weight: bold;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .nowrap { white-space: nowrap; }
        .bg-total-kategori { background-color: #eef4ff; }
        .bg-total-global { background-color: #dbeafe; font-weight: bold; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <h3>{{ $reportTitle ?? 'LAPORAN REGISTER CUSTOMER' }}</h3>
    <div class="period">
        Periode: {{ $periodLabel ?? '-' }}
        @if(!empty($showNominal))
            &nbsp;|&nbsp; Menampilkan nominal
        @else
            &nbsp;|&nbsp; Tanpa nominal
        @endif
    </div>

    @if(empty($groupedData))
        <p class="text-center muted">Tidak ada data pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th rowspan="2">{{ $groupLabel ?? 'Kategori' }}</th>
                    <th rowspan="2">Customer</th>
                    @foreach ($brands as $brand)
                        <th colspan="{{ !empty($showNominal) ? 2 : 1 }}">{{ $brand }}</th>
                    @endforeach
                    <th colspan="{{ !empty($showNominal) ? 2 : 1 }}">Total</th>
                </tr>
                <tr>
                    @foreach ($brands as $brand)
                        <th>Qty</th>
                        @if(!empty($showNominal))
                            <th>Omset</th>
                        @endif
                    @endforeach
                    <th>Qty</th>
                    @if(!empty($showNominal))
                        <th>Omset</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($groupedData as $kategori => $group)
                    @php($customers = $group['items']->groupBy('customer_name'))
                    @foreach($customers as $customerName => $items)
                        <tr>
                            @if ($loop->first)
                                <td rowspan="{{ $customers->count() }}" class="text-left bold">{{ $kategori }}</td>
                            @endif
                            <td class="text-left">{{ $customerName }} ({{ $items->first()->customer_kota }})</td>
                            @foreach ($brands as $brand)
                                @php($brandItems = $items->where('invoice_brand', $brand))
                                <td class="text-right nowrap">{{ number_format($brandItems->sum('total_qty'), 0, ',', '.') }}</td>
                                @if(!empty($showNominal))
                                    <td class="text-right nowrap">{{ number_format($brandItems->sum('total_purchase'), 2, ',', '.') }}</td>
                                @endif
                            @endforeach
                            <td class="text-right bold nowrap">{{ number_format($items->sum('total_qty'), 0, ',', '.') }}</td>
                            @if(!empty($showNominal))
                                <td class="text-right bold nowrap">{{ number_format($items->sum('total_purchase'), 2, ',', '.') }}</td>
                            @endif
                        </tr>
                    @endforeach

                    <tr class="bg-total-kategori">
                        <td colspan="2" class="text-right bold" style="color:#1d4ed8;">Total {{ $kategori }}</td>
                        @foreach ($brands as $brand)
                            <td class="text-right bold nowrap" style="color:#1d4ed8;">{{ number_format($group['totals']["total_{$brand}_qty"] ?? 0, 0, ',', '.') }}</td>
                            @if(!empty($showNominal))
                                <td class="text-right bold nowrap" style="color:#1d4ed8;">{{ number_format($group['totals']["total_{$brand}_purchase"] ?? 0, 2, ',', '.') }}</td>
                            @endif
                        @endforeach
                        <td class="text-right bold nowrap">{{ number_format($group['totals']['total_customer_qty'] ?? 0, 0, ',', '.') }}</td>
                        @if(!empty($showNominal))
                            <td class="text-right bold nowrap">{{ number_format($group['totals']['total_customer_purchase'] ?? 0, 2, ',', '.') }}</td>
                        @endif
                    </tr>
                @endforeach

                <tr class="bg-total-global">
                    <td colspan="2" class="text-right bold" style="color:#b91c1c;">Total Keseluruhan</td>
                    @foreach ($brands as $brand)
                        <td class="text-right bold nowrap" style="color:#b91c1c;">{{ number_format($globalTotals["total_{$brand}_qty"] ?? 0, 0, ',', '.') }}</td>
                        @if(!empty($showNominal))
                            <td class="text-right bold nowrap" style="color:#b91c1c;">{{ number_format($globalTotals["total_{$brand}_purchase"] ?? 0, 2, ',', '.') }}</td>
                        @endif
                    @endforeach
                    <td class="text-right bold nowrap">{{ number_format($globalTotals['total_customer_qty'] ?? 0, 0, ',', '.') }}</td>
                    @if(!empty($showNominal))
                        <td class="text-right bold nowrap">{{ number_format($globalTotals['total_customer_purchase'] ?? 0, 2, ',', '.') }}</td>
                    @endif
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
