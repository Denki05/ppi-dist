<?php

namespace App\Services\Report;

/**
 * Menyusun data laporan matriks (kategori -> customer -> brand) dari baris
 * laporan yang sudah tersimpan di tabel report_*.
 *
 * Dipakai oleh laporan Register Customer, UV, dan Customer Zoning agar
 * export PDF/Excel tidak lagi bergantung pada Crystal Report.
 */
class MatrixReportBuilder
{
    /**
     * Brand yang selalu ditampilkan lebih dulu. Brand lain yang muncul di
     * data tetap ditambahkan di belakang agar tidak hilang.
     */
    const DEFAULT_BRANDS = ['GCF', 'Senses', 'PPI FF', 'PPI NON FF', 'PPI X'];

    /**
     * @param  iterable  $rows
     * @param  string    $groupField  kolom pengelompokan kategori (customer_type / customer_zone)
     * @return array{groupedData: array, globalTotals: array, brands: array}
     */
    public static function build($rows, $groupField)
    {
        $rows = collect($rows);

        $brands = self::DEFAULT_BRANDS;
        $extraBrands = $rows->pluck('invoice_brand')
            ->filter(function ($brand) {
                return $brand !== null && $brand !== '';
            })
            ->unique()
            ->reject(function ($brand) use ($brands) {
                return in_array($brand, $brands, true);
            })
            ->values()
            ->all();

        $brands = array_values(array_merge($brands, $extraBrands));

        // $matrix[kategori][customer][brand] = ['qty' => x, 'purchase' => y, 'kota' => ...]
        $matrix = [];
        $globalTotals = self::emptyTotals($brands);

        foreach ($rows as $row) {
            $kategori = (string) ($row->{$groupField} ?? '');
            if ($kategori === '') {
                $kategori = '-';
            }

            $customer = (string) ($row->customer_name ?? '-');
            $brand = (string) ($row->invoice_brand ?? '-');
            $qty = (float) ($row->invoice_qty ?? 0);
            $purchase = (float) ($row->invoice_purchase ?? 0);

            if (!isset($matrix[$kategori][$customer][$brand])) {
                $matrix[$kategori][$customer][$brand] = [
                    'qty' => 0,
                    'purchase' => 0,
                    'kota' => (string) ($row->customer_kota ?? ''),
                ];
            }

            $matrix[$kategori][$customer][$brand]['qty'] += $qty;
            $matrix[$kategori][$customer][$brand]['purchase'] += $purchase;

            if (!isset($globalTotals["total_{$brand}_qty"])) {
                $globalTotals["total_{$brand}_qty"] = 0;
                $globalTotals["total_{$brand}_purchase"] = 0;
            }
            $globalTotals["total_{$brand}_qty"] += $qty;
            $globalTotals["total_{$brand}_purchase"] += $purchase;
            $globalTotals['total_customer_qty'] += $qty;
            $globalTotals['total_customer_purchase'] += $purchase;
        }

        $groupedData = [];
        foreach ($matrix as $kategori => $customers) {
            $items = collect();
            $totals = self::emptyTotals($brands);

            foreach ($customers as $customerName => $brandRows) {
                foreach ($brandRows as $brand => $values) {
                    $items->push((object) [
                        'customer_name' => $customerName,
                        'customer_kota' => $values['kota'],
                        'invoice_brand' => $brand,
                        'total_qty' => $values['qty'],
                        'total_purchase' => $values['purchase'],
                    ]);

                    if (!isset($totals["total_{$brand}_qty"])) {
                        $totals["total_{$brand}_qty"] = 0;
                        $totals["total_{$brand}_purchase"] = 0;
                    }
                    $totals["total_{$brand}_qty"] += $values['qty'];
                    $totals["total_{$brand}_purchase"] += $values['purchase'];
                    $totals['total_customer_qty'] += $values['qty'];
                    $totals['total_customer_purchase'] += $values['purchase'];
                }
            }

            $groupedData[$kategori] = [
                'items' => $items,
                'totals' => $totals,
            ];
        }

        // Pastikan brand yang tidak muncul di data tetap punya kunci total.
        foreach ($groupedData as $kategori => $group) {
            foreach ($brands as $brand) {
                if (!isset($groupedData[$kategori]['totals']["total_{$brand}_qty"])) {
                    $groupedData[$kategori]['totals']["total_{$brand}_qty"] = 0;
                    $groupedData[$kategori]['totals']["total_{$brand}_purchase"] = 0;
                }
            }
        }

        return [
            'groupedData' => $groupedData,
            'globalTotals' => $globalTotals,
            'brands' => $brands,
        ];
    }

    private static function emptyTotals(array $brands)
    {
        $totals = [];
        foreach ($brands as $brand) {
            $totals["total_{$brand}_qty"] = 0;
            $totals["total_{$brand}_purchase"] = 0;
        }
        $totals['total_customer_qty'] = 0;
        $totals['total_customer_purchase'] = 0;

        return $totals;
    }
}
