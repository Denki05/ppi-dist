<?php

namespace App\DataTables\Report;

use App\DataTables\Table;
use App\Entities\Finance\Invoicing;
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
     * Cache nilai mentah per kolom sales selama satu request.
     */
    private static $rawColumnCache = [];

    /**
     * Get query source of dataTable.
     *
     * $applySales  false => abaikan pilihan Jenis/Nama (dipakai untuk menyusun
     *              daftar opsi filter supaya pilihan lain tetap bisa muncul).
     * $applySelected false => abaikan checklist baris (khusus export).
     * $applyCustomer false => abaikan pilihan customer (dipakai untuk menyusun
     *              ulang daftar opsi customer sesuai periode + sales aktif).
     */
    private function query(Request $request, $applySales = true, $applySelected = true, $applyCustomer = true)
    {
        $model = Invoicing::where('finance_invoicing.status', 1)
            ->leftJoin('finance_payable_detail', 'finance_invoicing.id', '=', 'finance_payable_detail.invoice_id')
            ->leftJoin('finance_payable', 'finance_payable_detail.payable_id', '=', 'finance_payable.id')
            ->leftJoin('master_customer_other_addresses', 'finance_invoicing.customer_other_address_id', '=', 'master_customer_other_addresses.id')
            ->leftJoin('penjualan_do', 'finance_invoicing.do_id', '=', 'penjualan_do.id')
            ->leftJoin('penjualan_so', 'penjualan_do.so_id', '=', 'penjualan_so.id')
            ->leftJoin('penjualan_do_details', 'penjualan_do.id', '=', 'penjualan_do_details.do_id')
            ->leftJoin('master_customers', 'master_customer_other_addresses.customer_id', '=', 'master_customers.id')
            ->leftJoin('penjualan_retur', 'penjualan_do.id', '=', 'penjualan_retur.do_id')
            ->leftJoin('penjualan_retur_cost', 'penjualan_retur.id', '=', 'penjualan_retur_cost.retur_id')
            ->select(
                'master_customer_other_addresses.name AS customer_name', 
                'master_customer_other_addresses.text_kota AS customer_kota',
                Schema::hasColumn('master_customer_other_addresses', 'officer')
                    ? 'master_customer_other_addresses.officer AS officer'
                    : DB::raw("'' AS officer"),
                'finance_invoicing.code AS no_faktur',
                DB::raw('MIN(master_customer_other_addresses.id) AS member_id'),
                DB::raw('
                    CASE
                        WHEN (penjualan_do_details.grand_total_idr = 
                            (COALESCE(penjualan_do_details.purchase_total_idr,0) + COALESCE(penjualan_do_details.delivery_cost_idr,0)))
                        THEN penjualan_do_details.grand_total_idr
                        ELSE (penjualan_do_details.purchase_total_idr + penjualan_do_details.delivery_cost_idr)
                    END
                AS nilai_faktur'),
                'penjualan_do_details.delivery_cost_idr AS ongkos_kirim',
                'penjualan_so.so_date AS tanggal_faktur', 
                'master_customers.tempo_limit AS tempo_limit', 
                DB::raw('IFNULL(SUM(finance_payable_detail.total), 0) AS pembayaran'),
                DB::raw('
                    CASE
                        WHEN penjualan_do_details.grand_total_idr - IFNULL(SUM(finance_payable_detail.total), 0) - COALESCE(penjualan_retur_cost.purchase_total_idr, 0) <= 0 THEN "PAID"
                        ELSE "UNPAID"
                    END AS status_faktur
                ')
            )
            ->whereBetween('penjualan_so.so_date', [$request->startDate, $request->endDate])
            ->where('penjualan_so.type_so', 'nonppn')
            ->groupBy('finance_invoicing.code')
            ->having('status_faktur', '=', 'UNPAID')
            ->orderBy('customer_name')
            ->orderBy('customer_kota')
            ->orderBy('no_faktur');

        if ($applyCustomer) {
            $model->where(function ($query) use ($request) {
                $customers = $request->customer;
                if (is_string($customers)) {
                    $customers = explode(',', $customers);
                }

                if (!empty($customers) && $customers !== 'all' && !in_array('all', (array) $customers, true)) {
                    $query->whereIn('master_customer_other_addresses.id', (array) $customers);
                }
            });
        }

        if ($applySales) {
            $this->applySalesFilters($model, $request);
        }
        if ($applySelected) {
            $this->applySelectedFilter($model, $request);
        }

        $rows = $model->get();

        // Data officer diambil dari member (store) yang dipakai faktur.
        // Kolom member di query bisa terpengaruh GROUP BY, jadi ambil langsung
        // per member_id agar nilainya pasti milik member faktur itu.
        $officerColumn = CustomerOtherAddress::salesColumnMap()['member_officer'] ?? null;
        $members = !$officerColumn
            ? collect()
            : DB::table('master_customer_other_addresses')
                ->whereIn('id', $rows->pluck('member_id')->filter()->unique()->all())
                ->get(['id', $officerColumn])
                ->keyBy('id');

        foreach ($rows as $row) {
            $member = $members->get($row->member_id);
            $row->officer = $member ? $member->{$officerColumn} : $row->officer;
        }

        return $rows;
    }

    /**
     * Filter jenis sales. Parameter `role` (sm|asm|ao) menentukan kolom yang
     * difilter, `name` berisi nama tampilan yang dipilih (mis. "Ridwan",
     * "Kantor"); dicocokkan kembali ke semua nilai mentah yang menampilkan
     * nama tersebut (ridwan, smjakarta001, nia, ...).
     */
    private function applySalesFilters($query, Request $request)
    {
        $role = strtolower(trim((string) $request->input('role', '')));
        $columnKey = self::SALES_FILTER_MAP[$role] ?? null;
        $column = $columnKey ? (CustomerOtherAddress::salesColumnMap()[$columnKey] ?? null) : null;
        $selected = $this->selectedNames($request->input('name'));

        if (!$column || empty($selected)) {
            return;
        }
        if (!Schema::hasColumn('master_customer_other_addresses', $column)) {
            return;
        }

        $query->whereIn(
            DB::raw("LOWER(TRIM(master_customer_other_addresses.{$column}))"),
            $this->rawVariants($column, $selected)
        );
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
     * Semua nilai mentah pada $column yang tampil sebagai salah satu nama
     * terpilih. Contoh: "Ridwan" => [ridwan, smjakarta001].
     */
    private function rawVariants($column, array $selectedLower)
    {
        if (!isset(self::$rawColumnCache[$column])) {
            self::$rawColumnCache[$column] = DB::table('master_customer_other_addresses')
                ->whereNotNull($column)
                ->whereRaw("TRIM({$column}) <> ''")
                ->distinct()
                ->pluck($column);
        }

        $variants = [];
        foreach (self::$rawColumnCache[$column] as $raw) {
            $raw = trim((string) $raw);
            if ($raw === '') {
                continue;
            }
            if (in_array(strtolower(self::displayOfficerName($raw)), $selectedLower, true)) {
                $variants[] = strtolower($raw);
            }
        }

        return array_values(array_unique(array_merge($variants, $selectedLower)));
    }

    /**
     * Daftar nama per jenis sales (SM/AM, ASM, AO/PIC) yang masih punya baris
     * report pada periode + customer terpilih, tanpa melihat pilihan sales
     * aktif. Dipakai frontend untuk mengisi drop-down Nama sesuai Jenis.
     */
    private function roleOptions(Request $request)
    {
        $options = ['sm' => [], 'asm' => [], 'ao' => []];

        $memberIds = $this->query($request, false, false)
            ->pluck('member_id')
            ->filter()
            ->unique()
            ->values();

        if ($memberIds->isEmpty()) {
            return $options;
        }

        $columns = CustomerOtherAddress::salesColumnMap();
        $select = [];
        foreach (self::SALES_FILTER_MAP as $role => $columnKey) {
            $column = $columns[$columnKey] ?? null;
            if ($column && Schema::hasColumn('master_customer_other_addresses', $column)) {
                $select[$role] = $column;
            }
        }

        if (empty($select)) {
            return $options;
        }

        $records = DB::table('master_customer_other_addresses')
            ->whereIn('id', $memberIds->all())
            ->get(array_values($select));

        foreach ($records as $record) {
            foreach ($select as $role => $column) {
                $name = self::displayOfficerName($record->{$column});
                if ($name !== '') {
                    $options[$role][] = $name;
                }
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
     * sales aktif, tanpa melihat pilihan customer saat ini. Dipakai frontend
     * untuk menyusun ulang dropdown customer agar selalu berisi customer yang
     * memang ada datanya pada rentang tanggal terpilih.
     */
    private function customerOptions(Request $request)
    {
        return $this->query($request, true, false, false)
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

    /**
     * Opsi filter (customer & nama sales per jenis) untuk dipakai hub report
     * sebelum tabel dimuat.
     */
    public function filterOptions(Request $request)
    {
        // Hub report hanya memakai daftar nama sales; customerOptions() tidak
        // dihitung agar query piutang tidak dijalankan dua kali.
        return [
            'roles' => $this->roleOptions($request),
        ];
    }

    /**
     * Baris terpilih (checklist) dari datatable: "no_faktur|member_id".
     * Kosong berarti semua baris sesuai filter.
     */
    private function selectedKeys(Request $request)
    {
        $selected = $request->input('selected');
        if (is_string($selected)) {
            $selected = explode(',', $selected);
        }

        return array_values(array_filter(array_map('trim', (array) $selected)));
    }

    private function applySelectedFilter($query, Request $request)
    {
        $keys = $this->selectedKeys($request);
        if (empty($keys)) {
            return;
        }

        $pairs = [];
        foreach ($keys as $key) {
            $parts = explode('|', $key);
            if (($parts[0] ?? '') === '') {
                continue;
            }
            $pairs[] = [$parts[0], $parts[1] ?? null];
        }

        if (empty($pairs)) {
            return;
        }

        $query->where(function ($query) use ($pairs) {
            foreach ($pairs as $pair) {
                list($code, $memberId) = $pair;

                $query->orWhere(function ($query) use ($code, $memberId) {
                    $query->where('finance_invoicing.code', $code);
                    if ($memberId !== null && $memberId !== '') {
                        $query->where('master_customer_other_addresses.id', $memberId);
                    }
                });
            }
        });
    }

    public function exportRows(Request $request)
    {
        return $this->query($request)->map(function ($model) use ($request) {
            $invoiceDate = Carbon::parse($model->tanggal_faktur);
            $dueDate = $model->tempo_limit > 0
                ? $invoiceDate->copy()->addDays($model->tempo_limit)
                : null;
            $endDate = Carbon::parse($request->endDate);
            $amount = (float) $model->nilai_faktur;
            $debt = $amount - (float) $model->pembayaran;

            return [
                'customer' => trim($model->customer_name . ' ' . $model->customer_kota),
                'invoice' => $model->no_faktur,
                'invoice_date' => $invoiceDate->format('d-m-Y'),
                'due_date' => $dueDate ? $dueDate->format('d-m-Y') : 'N/A',
                'amount' => $amount,
                'debt' => $debt,
                'tempo' => $dueDate ? $dueDate->diffInDays($endDate, false) . ' Hari' : 'N/A',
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
        // Query sudah di-groupBy, jadi sorting & paging dilakukan di collection
        // agar tidak mengubah agregat (SUM pembayaran) per faktur.
        $rows = $this->query($request)->map(function ($model) use ($request) {
            $tanggalBuat = Carbon::parse($model->tanggal_faktur);
            $tempoLimit = (int) $model->tempo_limit;
            $nilaiFaktur = (float) $model->nilai_faktur;

            return [
                'row_key' => $model->no_faktur . '|' . $model->member_id,
                'account_customer' => trim($model->customer_name . ' ' . $model->customer_kota),
                'no_faktur' => $model->no_faktur,
                'tanggal_faktur' => $tanggalBuat->format('d-m-Y'),
                'jatuh_tempo' => $tempoLimit > 0
                    ? $tanggalBuat->copy()->addDays($tempoLimit)->format('d-m-Y')
                    : 'N/A',
                'nilai_faktur' => $nilaiFaktur,
                'hutang_asing' => $nilaiFaktur - (float) $model->pembayaran,
                'diff_days' => $tempoLimit > 0
                    ? $tanggalBuat->copy()->addDays($tempoLimit)->diffInDays(Carbon::parse($request->endDate), false) . ' Hari'
                    : 'N/A',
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
        // Halaman diisi grup utuh sampai mendekati target; grup yang lebih
        // besar dari target menempati halaman sendiri.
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
            'filterOptions' => $this->roleOptions($request),
            // Halaman laporan memakai customerOptions; hub report tidak
            // (flag fromHub) agar query piutang tidak dijalankan dua kali.
            'customerOptions' => $request->boolean('fromHub') ? [] : $this->customerOptions($request),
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