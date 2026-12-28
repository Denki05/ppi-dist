<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle }}</title>
    <style>
        @page { margin: 16pt; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #1f2937; }
        h3 { text-align: center; margin: 0 0 3pt; font-size: 12pt; }
        .period { text-align: center; margin-bottom: 12pt; color: #374151; }
        table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        th, td { border: 0.5pt solid #6b7280; padding: 4pt; }
        th { background: #e5edf8; text-align: center; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .grand { background: #dbeafe; font-weight: bold; }
    </style>
</head>
<body>
    <h3>{{ $reportTitle }}</h3>
    <div class="period">Periode: {{ $periodLabel }}</div>

    @if($rows->isEmpty())
        <p class="text-center">Tidak ada data pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width:4%;">No</th>
                    <th style="width:9%;">Date</th>
                    <th style="width:13%;">SO</th>
                    <th style="width:11%;">Brand</th>
                    <th style="width:13%;">Invoice</th>
                    <th>Customer</th>
                    <th style="width:12%;">Cash</th>
                    <th style="width:12%;">Tempo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $i => $row)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td class="text-center">{{ $row->so_date ? \Carbon\Carbon::parse($row->so_date)->format('d/m/Y') : '-' }}</td>
                        <td>{{ $row->so_code }}</td>
                        <td>{{ $row->invoice_brand }}</td>
                        <td>{{ $row->invoice_code }}</td>
                        <td>{{ trim($row->customer_name . ' ' . $row->customer_city) }}</td>
                        <td class="text-right">{{ number_format((float) $row->invoice_cash, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format((float) $row->invoice_tempo, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="grand">
                    <td colspan="6" class="text-right">Total</td>
                    <td class="text-right">{{ number_format((float) $totalCash, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format((float) $totalTempo, 0, ',', '.') }}</td>
                </tr>
                <tr class="grand">
                    <td colspan="7" class="text-right">Subtotal</td>
                    <td class="text-right">{{ number_format((float) ($totalCash + $totalTempo), 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
