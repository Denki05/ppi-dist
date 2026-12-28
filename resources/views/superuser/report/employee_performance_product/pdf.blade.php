<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle }}</title>
    <style>
        @page { margin: 14pt; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8.5pt; color: #1f2937; }
        h3 { text-align: center; margin: 0 0 3pt; font-size: 12pt; }
        .period { text-align: center; margin-bottom: 10pt; color: #374151; }
        table { width: 100%; border-collapse: collapse; font-size: 7.9pt; }
        th, td { border: 0.5pt solid #6b7280; padding: 3pt; }
        th { background: #e5edf8; text-align: center; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .sales-row { background: #eef4ff; }
        .sales-total { background: #f8fbff; font-weight: bold; }
        .grand { background: #dbeafe; font-weight: bold; }
    </style>
</head>
<body>
    <h3>{{ $reportTitle }}</h3>
    <div class="period">Periode: {{ $periodLabel }}</div>

    @if($grouped->isEmpty())
        <p class="text-center">Tidak ada data pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width:4%;">No</th>
                    <th>Sales</th>
                    <th>Brand</th>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Omset</th>
                </tr>
            </thead>
            <tbody>
                @php($no = 0)
                @foreach($grouped as $salesName => $group)
                    <tr class="sales-row">
                        <td colspan="6" class="text-left bold">{{ $salesName }}</td>
                    </tr>
                    @foreach($group['items'] as $row)
                        <tr>
                            <td class="text-center">{{ ++$no }}</td>
                            <td class="text-left">{{ $salesName }}</td>
                            <td class="text-left">{{ $row->brand_name }}</td>
                            <td class="text-left">{{ $row->product_code }} - {{ $row->product_name }}</td>
                            <td class="text-right">{{ number_format($row->total_qty, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($row->total_omset, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="sales-total">
                        <td colspan="4" class="text-right">Subtotal {{ $salesName }}</td>
                        <td class="text-right">{{ number_format($group['total_qty'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($group['total_omset'], 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="grand">
                    <td colspan="4" class="text-right">Total Keseluruhan</td>
                    <td class="text-right">{{ number_format($grandQty, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($grandOmset, 2, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
