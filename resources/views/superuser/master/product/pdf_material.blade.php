<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Produk - Material</title>
    <style>
        @page { margin: 14pt; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8.5pt; color: #1f2937; }
        h3 { text-align: center; margin: 0 0 3pt; font-size: 12pt; }
        .meta { text-align: center; margin-bottom: 10pt; font-size: 8.5pt; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; font-size: 8pt; }
        th, td { border: 0.5pt solid #6b7280; padding: 3pt 4pt; vertical-align: top; }
        th { background: #e5edf8; text-align: center; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <h3>LAPORAN PRODUK - MATERIAL</h3>
    <div class="meta">{{ $vendorLabel }} &nbsp;|&nbsp; Dicetak: {{ $printedAt }}</div>

    @if($rows->isEmpty())
        <p class="text-center">Tidak ada data material untuk filter ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width:4%;">No</th>
                    <th>Vendor</th>
                    <th>Material</th>
                    <th>Searah</th>
                    <th>Brand</th>
                    <th>Produk</th>
                    <th>Harga</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $i => $row)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>{{ $row->vendor_name }}</td>
                        <td>{{ $row->material }}</td>
                        <td>{{ $row->searah_name }}</td>
                        <td>{{ $row->brand }}</td>
                        <td>{{ $row->produk }}</td>
                        <td class="text-right nowrap">{{ number_format((float) $row->harga, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="meta" style="margin-top:8pt;">Total baris: {{ $rows->count() }}</p>
    @endif
</body>
</html>
