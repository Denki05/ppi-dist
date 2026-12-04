<?php

namespace App\Exports\Reports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PiutangFakturExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithStrictNullComparison
{
    private $rows;
    private $startDate;
    private $endDate;
    private $totalAmount = 0;
    private $totalDebt = 0;
    private $groupRows = [];
    private $subtotalRows = [];
    private $totalRow;

    public function __construct($rows, $startDate, $endDate)
    {
        $this->rows = $rows;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function array(): array
    {
        $data = [
            ['LAPORAN PIUTANG FAKTUR'],
            ['Periode: ' . Carbon::parse($this->startDate)->format('d-m-Y') . ' - ' . Carbon::parse($this->endDate)->format('d-m-Y')],
            ['No. Faktur', 'Tanggal Faktur', 'Jatuh Tempo', 'Nilai Faktur', 'Hutang (Asing)', 'Tempo', 'Status', 'Officer'],
        ];

        foreach ($this->rows->groupBy('customer') as $customer => $customerRows) {
            $customerAmount = $customerRows->sum('amount');
            $customerDebt = $customerRows->sum('debt');
            $this->totalAmount += $customerAmount;
            $this->totalDebt += $customerDebt;
            $this->groupRows[] = count($data) + 1;
            $data[] = [$customer, '', '', '', '', '', '', ''];

            foreach ($customerRows as $row) {
                $data[] = [
                    $row['invoice'],
                    $row['invoice_date'],
                    $row['due_date'],
                    $row['amount'],
                    $row['debt'],
                    $row['tempo'],
                    $row['status'],
                    $row['officer'],
                ];
            }

            $this->subtotalRows[] = count($data) + 1;
            $data[] = ['Total Customer', '', '', $customerAmount, $customerDebt, '', '', ''];
        }

        $this->totalRow = count($data) + 1;
        $data[] = ['TOTAL KESELURUHAN', '', '', $this->totalAmount, $this->totalDebt, '', '', ''];

        return $data;
    }

    public function columnFormats(): array
    {
        return [
            'D' => '#,##0.00',
            'E' => '#,##0.00',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:H' . $this->totalRow)->getFont()->setName('Arial')->setSize(11)->getColor()->setRGB('263445');
        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true)->setSize(18)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:H1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('17365D');
        $sheet->getStyle('A1:H1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->getStyle('A2:H2')->getFont()->setSize(11)->getColor()->setRGB('64748B');
        $sheet->getStyle('A2:H2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getStyle('A3:H3')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A3:H3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('17365D');
        $sheet->getStyle('A3:H3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(3)->setRowHeight(22);
        $sheet->getStyle('D4:E' . $this->totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        foreach ($this->groupRows as $row) {
            $sheet->mergeCells('A' . $row . ':H' . $row);
            $sheet->getStyle('A' . $row . ':H' . $row)->getFont()->setBold(true)->getColor()->setRGB('17365D');
            $sheet->getStyle('A' . $row . ':H' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EAF1F8');
            $sheet->getRowDimension($row)->setRowHeight(21);
        }

        foreach ($this->subtotalRows as $row) {
            $sheet->mergeCells('A' . $row . ':C' . $row);
            $sheet->getStyle('A' . $row . ':H' . $row)->getFont()->setBold(true)->getColor()->setRGB('176B67');
            $sheet->getStyle('A' . $row . ':H' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F8F7');
            $sheet->getStyle('A' . $row . ':C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getRowDimension($row)->setRowHeight(21);
        }

        $sheet->mergeCells('A' . $this->totalRow . ':C' . $this->totalRow);
        $sheet->getStyle('A' . $this->totalRow . ':H' . $this->totalRow)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A' . $this->totalRow . ':H' . $this->totalRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('17365D');
        $sheet->getStyle('A' . $this->totalRow . ':C' . $this->totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($this->totalRow)->setRowHeight(24);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageSetup()->setFitToPage(true);
        $sheet->getHeaderFooter()->setOddFooter('&L' . Carbon::now()->format('d/m/Y') . '&RPage &P of &N');
        $sheet->freezePane('A4');

        return [];
    }
}
