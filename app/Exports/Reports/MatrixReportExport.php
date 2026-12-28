<?php

namespace App\Exports\Reports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MatrixReportExport implements FromArray, WithHeadings, WithStyles
{
    protected $groupedData;
    protected $globalTotals;
    protected $brands;
    protected $groupLabel;
    protected $showNominal;

    public function __construct($groupedData, $globalTotals, $brands, $groupLabel = 'Kategori', $showNominal = true)
    {
        $this->groupedData = $groupedData;
        $this->globalTotals = $globalTotals;
        $this->brands = $brands;
        $this->groupLabel = $groupLabel;
        $this->showNominal = (bool) $showNominal;
    }

    public function array(): array
    {
        $output = [];

        foreach ($this->groupedData as $kategori => $data) {
            $customers = $data['items']->groupBy('customer_name');

            $output[] = [$kategori];

            foreach ($customers as $customerName => $items) {
                $row = ['', $customerName . ' (' . $items->first()->customer_kota . ')'];

                foreach ($this->brands as $brand) {
                    $row[] = (float) $items->where('invoice_brand', $brand)->sum('total_qty');
                    if ($this->showNominal) {
                        $row[] = (float) $items->where('invoice_brand', $brand)->sum('total_purchase');
                    }
                }

                $row[] = (float) $items->sum('total_qty');
                if ($this->showNominal) {
                    $row[] = (float) $items->sum('total_purchase');
                }

                $output[] = $row;
            }

            $totalRow = ['', 'Total ' . $kategori];
            foreach ($this->brands as $brand) {
                $totalRow[] = (float) ($data['totals']["total_{$brand}_qty"] ?? 0);
                if ($this->showNominal) {
                    $totalRow[] = (float) ($data['totals']["total_{$brand}_purchase"] ?? 0);
                }
            }
            $totalRow[] = (float) ($data['totals']['total_customer_qty'] ?? 0);
            if ($this->showNominal) {
                $totalRow[] = (float) ($data['totals']['total_customer_purchase'] ?? 0);
            }
            $output[] = $totalRow;
        }

        $grandTotalRow = ['', 'Total Keseluruhan'];
        foreach ($this->brands as $brand) {
            $grandTotalRow[] = (float) ($this->globalTotals["total_{$brand}_qty"] ?? 0);
            if ($this->showNominal) {
                $grandTotalRow[] = (float) ($this->globalTotals["total_{$brand}_purchase"] ?? 0);
            }
        }
        $grandTotalRow[] = (float) ($this->globalTotals['total_customer_qty'] ?? 0);
        if ($this->showNominal) {
            $grandTotalRow[] = (float) ($this->globalTotals['total_customer_purchase'] ?? 0);
        }
        $output[] = $grandTotalRow;

        return $output;
    }

    public function headings(): array
    {
        $headings = [$this->groupLabel, 'Customer'];

        foreach ($this->brands as $brand) {
            $headings[] = $brand . ' Qty';
            if ($this->showNominal) {
                $headings[] = $brand . ' Omset';
            }
        }

        $headings[] = 'Total Qty';
        if ($this->showNominal) {
            $headings[] = 'Total Omset';
        }

        return $headings;
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:Z1')->applyFromArray([
            'font' => ['bold' => true],
        ]);

        foreach ($sheet->getRowIterator() as $row) {
            $rowIndex = $row->getRowIndex();
            $cellValue = $sheet->getCell('B' . $rowIndex)->getValue();

            if (is_string($cellValue) && stripos($cellValue, 'Total ') !== false) {
                $sheet->getStyle("A{$rowIndex}:Z{$rowIndex}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => 'solid',
                        'color' => ['argb' => 'FFD9E1F2'],
                    ],
                ]);
            }
        }

        return [];
    }
}
