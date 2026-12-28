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
                    <th style="width:5%;">No</th>
                    <th>Nama</th>
                    <th>Total Qty</th>
                    @if($showNominal)
                        <th>Total Omset</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $i => $row)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>{{ $row->name }}</td>
                        <td class="text-right">{{ number_format($row->total_qty, 0, ',', '.') }}</td>
                        @if($showNominal)
                            <td class="text-right">{{ number_format($row->total_omset, 2, ',', '.') }}</td>
                        @endif
                    </tr>
                @endforeach
                <tr class="grand">
                    <td colspan="2" class="text-right">Total Keseluruhan</td>
                    <td class="text-right">{{ number_format($grandQty, 0, ',', '.') }}</td>
                    @if($showNominal)
                        <td class="text-right">{{ number_format($grandOmset, 2, ',', '.') }}</td>
                    @endif
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
