<?php

namespace App\DataTables\Report;

use App\DataTables\Table;
use App\Entities\Master\CustomerOtherAddress;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use DB;

class PiutangFakturTable extends Table
{
    private const OFFICER_ALIASES = [
        'eric' => 'Erick',
        'erick' => 'Erick',
        'mala' => 'Kumala',
        'kumala' => 'Kumala',
        'smjakarta001' => 'Ridwan',
        'ridwan' => 'Ridwan',
        'nia' => 'Kantor',
        'kantor' => 'Kantor',
    ];

    public static function displayOfficerName($officer)
    {
        $officer = trim((string) $officer);
        $key = strtolower($officer);

        return self::OFFICER_ALIASES[$key] ?? $officer;
    }

    /**
     * Jenis sales (parameter `role`) => kunci kolom member.
     */
    private const SALES_FILTER_MAP = [
        'sm' => 'member_sm',
        'asm' => 'member_asm',
        'ao' => 'member_officer',
    ];

    /**
     * Hasil query periode dalam satu request. Semua filter (customer, sales,
     * checklist) dan daftar opsi diturunkan dari hasil ini di PHP, sehingga
     * satu draw hanya menjalankan satu query berat (sebelumnya tiga).
     */
    private $baseRowsCache = null;

    /**
     * Query inti: periode + jenis SO, tanpa filter customer/sales/checklist.
     * Subquery pembayaran cukup satu karena status faktur dihitung dari
     * nilai_faktur & pembayaran yang sama di PHP (sebelumnya subquery yang
     * sama diulang dua kali untuk kolom status).
     */
    private function baseRows(Request $request)
    {
        if ($this->baseRowsCache !== null) {
            return $this->baseRowsCache;
        }

        $model = DB::table('finance_invoicing')
            ->where('finance_invoicing.status', 1)
            ->whereNull('finance_invoicing.deleted_at')
            ->leftJoin('master_customer_other_addresses', 'finance_invoicing.customer_other_address_id', '=', 'master_customer_other_addresses.id')
            ->leftJoin('penjualan_do', 'finance_invoicing.do_id', '=', 'penjualan_do.id')
            ->leftJoin('penjualan_so', 'penjualan_do.so_id', '=', 'penjualan_so.id')
            ->leftJoin('penjualan_do_details', 'penjualan_do.id', '=', 'penjualan_do_details.do_id')
            ->leftJoin('master_customers', 'finance_invoicing.customer_id', '=', 'master_customers.id')
            ->select(
                'master_customers.name AS customer_name',
                'master_customers.text_kota AS customer_kota',
                Schema::hasColumn('master_customer_other_addresses', 'officer')
                    ? 'master_customer_other_addresses.officer AS officer'
                    : DB::raw("'' AS officer"),
                'finance_invoicing.code AS no_faktur',
                DB::raw('MIN(master_customer_other_addresses.id) AS member_id'),
                DB::raw('
                    ROUND(
                        (
                            (
                                SELECT COALESCE(SUM(doi.total * penjualan_do.idr_rate), 0)
                                FROM penjualan_do_item doi
                                WHERE doi.do_id = penjualan_do.id
                            )
                            - COALESCE(penjualan_do_details.discount_1_idr, 0)
                            - COALESCE(penjualan_do_details.discount_2_idr, 0)
                            - COALESCE(penjualan_do_details.discount_idr, 0)
                            + (
                                CASE
                                    WHEN penjualan_so.so_date >= \'2025-01-01\'
                                    THEN COALESCE(penjualan_do_details.delivery_cost_idr, 0)
                                    ELSE 0
                                END
                            )
                        )
                    ,0) AS nilai_faktur
                '),
                'penjualan_do_details.delivery_cost_idr AS ongkos_kirim',
                'penjualan_so.so_date AS tanggal_faktur',
                'master_customers.tempo_limit AS tempo_limit',
                DB::raw('
                (
                    SELECT COALESCE(SUM(fpd.total),0)
                    FROM finance_payable_detail fpd
                    INNER JOIN finance_payable fp
                        ON fp.id = fpd.payable_id
                    WHERE fpd.invoice_id = finance_invoicing.id
                    AND fpd.deleted_at IS NULL
                    AND fp.deleted_at IS NULL
                    AND fp.status IN (1,2)
                ) AS pembayaran
                ')
            )
            ->whereBetween('penjualan_so.so_date', [$request->startDate, $request->endDate])
            ->where('penjualan_so.type_so', 'nonppn')
            ->groupBy('finance_invoicing.id')
            ->havingRaw('(nilai_faktur - pembayaran) > 100');

        $rows = $model->get();

        // Urutan default (nama customer, lalu no faktur, lalu kota — sama
        // dengan ORDER BY lama) disusun di PHP agar SQL tidak perlu filesort
        // pada hasil GROUP BY.
        $rows = $rows->sort(function ($a, $b) {
            $cmp = strcasecmp(trim((string) $a->customer_name), trim((string) $b->customer_name));
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = strcasecmp((string) $a->no_faktur, (string) $b->no_faktur);
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcasecmp(trim((string) $a->customer_kota), trim((string) $b->customer_kota));
        })->values();

        $this->attachMemberColumns($rows);

        return $this->baseRowsCache = $rows;
    }

    /**
     * Tempel nilai mentah kolom SM/ASM/AO milik member faktur (untuk filter
     * sales di PHP) dan officer dari member (menggantikan kolom officer hasil
     * join yang terpengaruh GROUP BY).
     */
    private function attachMemberColumns($rows)
    {
        $columns = CustomerOtherAddress::salesColumnMap();
        $select = [];
        foreach (self::SALES_FILTER_MAP as $key => $columnKey) {
            $column = $columns[$columnKey] ?? null;
            if ($column && Schema::hasColumn('master_customer_other_addresses', $column)) {
                $select[$key] = $column;
            }
        }

        $memberIds = $rows->pluck('member_id')->filter()->unique()->all();
        $members = empty($memberIds)
            ? collect()
            : DB::table('master_customer_other_addresses')
                ->whereIn('id', $memberIds)
                ->get(array_values(array_unique(array_merge(['id'], $select))))
                ->keyBy('id');

        foreach ($rows as $row) {
            $member = $members->get($row->member_id);

            foreach (self::SALES_FILTER_MAP as $key => $columnKey) {
                $column = $select[$key] ?? null;
                $row->{$key . '_raw'} = ($member && $column) ? (string) $member->{$column} : '';
            }

            if ($member && isset($select['ao'])) {
                $row->officer = $member->{$select['ao']};
            }

            // Status dihitung dari nilai & pembayaran yang sama dengan yang
            // ditampilkan (dulu memakai dua subquery tambahan di SQL).
            $row->status_faktur = ((float) $row->nilai_faktur - (float) $row->pembayaran) <= 100
                ? 'PAID'
                : 'UNPAID';
        }
    }

    /**
     * ID alamat customer yang dipilih; null berarti semua.
     */
    private function customerIds(Request $request)
    {
        $customers = $request->customer;
        if (is_string($customers)) {
            $customers = explode(',', $customers);
        }

        $customers = array_values(array_filter(array_map(function ($value) {
            return trim((string) $value);
        }, (array) $customers), function ($value) {
            return $value !== '' && $value !== 'all';
        }));

        return empty($customers) ? null : $customers;
    }

    private function matchesCustomer($row, $ids)
    {
        return $ids === null || in_array((string) $row->member_id, $ids, true);
    }

    /**
     * Filter jenis sales aktif; null berarti semua.
     */
    private function salesFilter(Request $request)
    {
        $role = strtolower(trim((string) $request->input('role', '')));
        if (!isset(self::SALES_FILTER_MAP[$role])) {
            return null;
        }

        $names = $this->selectedNames($request->input('name'));
        if (empty($names)) {
            return null;
        }

        return ['key' => $role, 'names' => $names];
    }

    /**
     * Cocokkan nilai mentah member dengan nama tampilan terpilih; alias ikut
     * dicocokkan (mis. "Ridwan" juga mengenai smjakarta001 / ridwan).
     */
    private function matchesSales($row, $filter)
    {
        if ($filter === null) {
            return true;
        }

        $raw = isset($row->{$filter['key'] . '_raw'}) ? (string) $row->{$filter['key'] . '_raw'} : '';
        $raw = strtolower(trim($raw));
        if ($raw === '') {
            return false;
        }

        return in_array($raw, $filter['names'], true)
            || in_array(strtolower(self::displayOfficerName($raw)), $filter['names'], true);
    }

    /**
     * Nilai pilihan yang sudah dinormalkan; kosong berarti "All".
     */
    private function selectedNames($value)
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        return array_values(array_unique(array_filter(array_map(function ($item) {
            return strtolower(trim((string) $item));
        }, (array) $value), function ($item) {
            return $item !== '' && $item !== 'all';
        })));
    }

    /**
     * Pasangan [no_faktur, member_id] dari checklist; member_id bisa kosong.
     */
    private function selectedPairs(Request $request)
    {
        $selected = $request->input('selected');
        if (is_string($selected)) {
            $selected = explode(',', $selected);
        }

        $pairs = [];
        foreach ((array) $selected as $key) {
            $parts = explode('|', trim((string) $key));
            if (($parts[0] ?? '') === '') {
                continue;
            }
            $pairs[] = [$parts[0], trim((string) ($parts[1] ?? ''))];
        }

        return $pairs;
    }

    private function matchesSelected($row, array $pairs)
    {
        if (empty($pairs)) {
            return true;
        }

        foreach ($pairs as $pair) {
            if ($row->no_faktur === $pair[0]
                && ($pair[1] === '' || (string) $row->member_id === $pair[1])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Baris report setelah semua filter aktif (customer + sales + checklist).
     */
    private function filteredRows(Request $request)
    {
        $customerIds = $this->customerIds($request);
        $sales = $this->salesFilter($request);
        $pairs = $this->selectedPairs($request);

        return $this->baseRows($request)->filter(function ($row) use ($customerIds, $sales, $pairs) {
            return $this->matchesCustomer($row, $customerIds)
                && $this->matchesSales($row, $sales)
                && $this->matchesSelected($row, $pairs);
        })->values();
    }

    /**
     * Daftar nama per jenis sales (SM/AM, ASM, AO/PIC) yang masih punya baris
     * report pada periode + customer terpilih, tanpa melihat pilihan sales
     * aktif.
     */
    private function roleOptions(Request $request, $base)
    {
        $options = ['sm' => [], 'asm' => [], 'ao' => []];
        $customerIds = $this->customerIds($request);

        foreach ($base as $row) {
            if (!$this->matchesCustomer($row, $customerIds)) {
                continue;
            }

            foreach (array_keys($options) as $role) {
                $raw = isset($row->{$role . '_raw'}) ? trim((string) $row->{$role . '_raw'}) : '';
                if ($raw === '') {
                    continue;
                }
                $options[$role][] = self::displayOfficerName($raw);
            }
        }

        foreach ($options as $role => $names) {
            $names = array_values(array_unique($names));
            sort($names, SORT_NATURAL | SORT_FLAG_CASE);
            $options[$role] = $names;
        }

        return $options;
    }

    /**
     * Daftar customer (alamat) yang punya baris report pada periode + filter
     * sales aktif, tanpa melihat pilihan customer saat ini.
     */
    private function customerOptions(Request $request, $base)
    {
        $sales = $this->salesFilter($request);

        return $base
            ->filter(function ($row) use ($sales) {
                return $this->matchesSales($row, $sales);
            })
            ->map(function ($row) {
                return [
                    'id' => (string) $row->member_id,
                    'name' => trim((string) $row->customer_name),
                    'text_kota' => trim((string) $row->customer_kota),
                ];
            })
            ->unique('id')
            ->sortBy(function ($customer) {
                return mb_strtolower($customer['name'] . ' ' . $customer['text_kota']);
            })
            ->values()
            ->all();
    }

    public function exportRows(Request $request)
    {
        $endDateTs = strtotime((string) $request->endDate);

        return $this->filteredRows($request)->map(function ($model) use ($endDateTs) {
            $invoiceTs = strtotime((string) $model->tanggal_faktur);
            $tempoLimit = (int) $model->tempo_limit;
            $dueTs = $tempoLimit > 0 ? $invoiceTs + $tempoLimit * 86400 : null;
            $amount = (float) $model->nilai_faktur;
            $debt = $amount - (float) $model->pembayaran;

            return [
                'customer' => trim($model->customer_name . ' ' . $model->customer_kota),
                'invoice' => $model->no_faktur,
                'invoice_date' => date('d-m-Y', $invoiceTs),
                'due_date' => $dueTs !== null ? date('d-m-Y', $dueTs) : 'N/A',
                'amount' => $amount,
                'debt' => $debt,
                'tempo' => $dueTs !== null ? intdiv($endDateTs - $dueTs, 86400) . ' Hari' : 'N/A',
                'status' => $model->status_faktur,
                'officer' => self::displayOfficerName($model->officer) ?: '-',
            ];
        })->values();
    }

    /**
     * Build DataTable class.
     *
     * Respons dibangun manual, bukan lewat engine collection yajra, karena
     * DataProcessor::flatten() meratakan setiap baris menjadi array tanpa nama
     * kolom. Akibatnya DataTables melaporkan "Requested unknown parameter".
     */
    public function build(Request $request)
    {
        $base = $this->baseRows($request);
        $endDateTs = strtotime((string) $request->endDate);

        $rows = $this->filteredRows($request)->map(function ($model) use ($endDateTs) {
            $invoiceTs = strtotime((string) $model->tanggal_faktur);
            $tempoLimit = (int) $model->tempo_limit;
            $nilaiFaktur = (float) $model->nilai_faktur;
            $dueTs = $tempoLimit > 0 ? $invoiceTs + $tempoLimit * 86400 : null;

            return [
                'row_key' => $model->no_faktur . '|' . $model->member_id,
                'account_customer' => trim($model->customer_name . ' ' . $model->customer_kota),
                'no_faktur' => $model->no_faktur,
                'tanggal_faktur' => date('d-m-Y', $invoiceTs),
                'jatuh_tempo' => $dueTs !== null ? date('d-m-Y', $dueTs) : 'N/A',
                'nilai_faktur' => $nilaiFaktur,
                'hutang_asing' => $nilaiFaktur - (float) $model->pembayaran,
                'diff_days' => $dueTs !== null ? intdiv($endDateTs - $dueTs, 86400) . ' Hari' : 'N/A',
                'status_faktur' => $model->status_faktur,
                'officer' => self::displayOfficerName($model->officer) ?: '-',
            ];
        })->values();

        $recordsTotal = $rows->count();

        $search = mb_strtolower(trim((string) $request->input('search.value', '')));
        if ($search !== '') {
            $rows = $rows->filter(function ($row) use ($search) {
                foreach (['account_customer', 'no_faktur', 'tanggal_faktur', 'jatuh_tempo', 'status_faktur', 'officer', 'diff_days'] as $field) {
                    if (mb_strpos(mb_strtolower((string) $row[$field]), $search) !== false) {
                        return true;
                    }
                }

                return false;
            })->values();
        }

        $recordsFiltered = $rows->count();

        // Total keseluruhan dihitung dari semua baris terfilter (bukan hanya
        // halaman aktif) agar footer tabel tidak berubah saat pindah halaman.
        $summary = [
            'nilai_faktur' => (float) $rows->sum('nilai_faktur'),
            'hutang_asing' => (float) $rows->sum('hutang_asing'),
        ];

        $sortable = ['account_customer', 'no_faktur', 'tanggal_faktur', 'jatuh_tempo', 'nilai_faktur', 'hutang_asing', 'diff_days', 'status_faktur', 'officer'];

        // Ikuti seluruh kolom urut yang dikirim DataTables (bukan hanya kolom
        // pertama), supaya urutan sekunder seperti No. Faktur tetap dipakai.
        $orders = [];
        foreach ((array) $request->input('order', []) as $order) {
            $column = (int) ($order['column'] ?? -1);
            $field = $column >= 0 ? $request->input("columns.{$column}.data") : null;

            if ($field && in_array($field, $sortable, true)) {
                $orders[] = [
                    'field' => $field,
                    'desc' => strtolower((string) ($order['dir'] ?? 'asc')) === 'desc',
                ];
            }
        }

        // usort dipakai (bukan sortBy) agar hasilnya deterministik: pada PHP 7
        // sortBy tidak stabil sehingga baris dengan customer sama bisa tertukar
        // dan No. Faktur tidak lagi berurutan.
        $rows = $rows->values()->all();
        usort($rows, function ($a, $b) use ($orders) {
            foreach ($orders as $order) {
                $result = $this->compareSortValues($order['field'], $a[$order['field']], $b[$order['field']]);
                if ($result !== 0) {
                    return $order['desc'] ? -$result : $result;
                }
            }

            // Penentu akhir: customer lalu nomor faktur secara natural, supaya
            // faktur dalam satu customer selalu urut walaupun kolom lain sama.
            $result = $this->compareSortValues('account_customer', $a['account_customer'], $b['account_customer']);
            if ($result !== 0) {
                return $result;
            }

            return $this->compareSortValues('no_faktur', $a['no_faktur'], $b['no_faktur']);
        });
        $rows = collect($rows);

        // Paging per grup customer: batas halaman hanya di antara customer,
        // sehingga satu customer tidak pernah terbelah dan subtotalnya utuh.
        $targetSize = (int) $request->input('length', 10);
        if ($targetSize < 1) {
            $targetSize = 10;
        }

        $pages = [];
        $currentRows = [];
        foreach ($rows->groupBy('account_customer') as $groupRows) {
            $groupRows = $groupRows->values();

            if (!empty($currentRows) && count($currentRows) + $groupRows->count() > $targetSize) {
                $pages[] = $currentRows;
                $currentRows = [];
            }

            $currentRows = array_merge($currentRows, $groupRows->all());
        }
        if (!empty($currentRows) || empty($pages)) {
            $pages[] = $currentRows;
        }

        $pageIndex = max(0, (int) $request->input('page', 0));
        $pageIndex = min($pageIndex, count($pages) - 1);

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $pages[$pageIndex],
            'summary' => $summary,
            'filterOptions' => $this->roleOptions($request, $base),
            'customerOptions' => $this->customerOptions($request, $base),
            'paging' => [
                'page' => $pageIndex,
                'pages' => count($pages),
                'total' => $recordsFiltered,
            ],
        ]);
    }

    /**
     * Bandingkan dua nilai pada kolom tertentu; No. Faktur dibandingkan
     * secara natural (6K046 < 6K047 < 6K054 < 6L003).
     */
    private function compareSortValues($field, $a, $b)
    {
        if ($field === 'no_faktur') {
            return strnatcasecmp((string) $a, (string) $b);
        }

        $a = $this->sortValue($a);
        $b = $this->sortValue($b);

        if ($a == $b) {
            return 0;
        }

        return $a < $b ? -1 : 1;
    }

    /**
     * Nilai pembanding untuk sorting: angka, tanggal dd-mm-Y, atau teks.
     */
    private function sortValue($value)
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        $value = (string) $value;
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $value)) {
            return Carbon::createFromFormat('d-m-Y', $value)->timestamp;
        }

        return mb_strtolower($value);
    }
}