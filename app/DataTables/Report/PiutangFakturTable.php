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
     * Kolom peran sales pada member (master_customer_other_addresses) yang ikut
     * dicari oleh filter "User / Officer". Finance/management tidak perlu tahu
     * nama itu tercatat sebagai SM, ASM, PIC, atau Officer.
     */
    private const USER_ROLE_COLUMNS = [
        'member_officer',
    ];

    /**
     * Daftar nama unik (sudah dinormalkan alias) dari semua peran sales.
     */
    public static function userOptions()
    {
        $columns = CustomerOtherAddress::salesColumnMap();
        $names = collect();

        foreach (self::USER_ROLE_COLUMNS as $columnKey) {
            $column = $columns[$columnKey] ?? null;
            if (!$column || !Schema::hasColumn('master_customer_other_addresses', $column)) {
                continue;
            }

            $names = $names->merge(
                DB::table('master_customer_other_addresses')
                    ->whereNotNull($column)
                    ->whereRaw("TRIM({$column}) <> ''")
                    ->distinct()
                    ->pluck($column)
            );
        }

        return $names
            ->map(function ($name) {
                return self::displayOfficerName($name);
            })
            ->filter(function ($name) {
                return $name !== '';
            })
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * Get query source of dataTable.
     *
     */
    private function query(Request $request)
{
    $customer = $request->customer;

    // Jika customer bisa lebih dari 1 (array atau csv), ubah ke array
    if ($customer !== 'all') {
        if (!is_array($customer)) {
            $customer = explode(',', $customer);
        }
    }

    $model = Invoicing::where('finance_invoicing.status', 1)
        ->leftJoin('finance_payable_detail', 'finance_invoicing.id', '=', 'finance_payable_detail.invoice_id')
        ->leftJoin('finance_payable', 'finance_payable_detail.payable_id', '=', 'finance_payable.id')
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

            // ✅ FINAL FIX: subquery item * kurs - diskon + ongkir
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
            '),

            // ✅ FINAL FIX: status_faktur ikut formula yang sama
            DB::raw('
                CASE
                    WHEN (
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
                        ,0)
                        - (
                            SELECT COALESCE(SUM(fpd.total), 0)
                            FROM finance_payable_detail fpd
                            INNER JOIN finance_payable fp 
                                ON fp.id = fpd.payable_id
                            WHERE fpd.invoice_id = finance_invoicing.id
                        )
                    ) <= 100
                    THEN "PAID"
                    ELSE "UNPAID"
                END AS status_faktur
            ')
        )
        ->whereBetween('penjualan_so.so_date', [$request->startDate, $request->endDate])
        ->where(function ($query) use ($request) {
            $customers = $request->customer;
            if (is_string($customers)) {
                $customers = explode(',', $customers);
            }

            if (!empty($customers) && $customers !== 'all' && !in_array('all', (array) $customers, true)) {
                $query->whereIn('master_customer_other_addresses.id', (array) $customers);
            }
        })
        ->where('penjualan_so.type_so', 'nonppn')
        ->groupBy('finance_invoicing.id')
        ->havingRaw('
            (
                nilai_faktur - pembayaran
            ) > 100
            ')
            ->orderBy('master_customers.name', 'ASC') 
            ->orderBy('finance_invoicing.code', 'ASC')
            ->orderBy('customer_name')
            ->orderBy('customer_kota')
            ->orderBy('no_faktur');
            

        $this->applyUserFilters($model, $request);
        $this->applySelectedFilter($model, $request);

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
     * Filter "User / Officer": nama yang dipilih (mis. "Ridwan") dicocokkan ke
     * kolom officer pada member, termasuk semua varian alias (smjakarta001, dll).
     */
    private function applyUserFilters($query, Request $request)
    {
        $selected = $request->input('user');
        if (is_string($selected)) {
            $selected = explode(',', $selected);
        }
        $selected = array_values(array_filter(array_map(function ($value) {
            return strtolower(trim((string) $value));
        }, (array) $selected), function ($value) {
            return $value !== '' && $value !== 'all';
        }));

        if (empty($selected)) {
            return;
        }

        $variants = [];
        foreach (self::OFFICER_ALIASES as $variant => $displayName) {
            if (in_array(strtolower($displayName), $selected, true)) {
                $variants[] = $variant;
            }
        }
        $variants = array_values(array_unique(array_merge($variants, $selected)));

        $columns = CustomerOtherAddress::salesColumnMap();
        $searchColumns = [];
        foreach (self::USER_ROLE_COLUMNS as $columnKey) {
            $column = $columns[$columnKey] ?? null;
            if ($column && Schema::hasColumn('master_customer_other_addresses', $column)) {
                $searchColumns[] = "LOWER(TRIM(master_customer_other_addresses.{$column}))";
            }
        }

        if (empty($searchColumns)) {
            return;
        }

        $query->where(function ($query) use ($searchColumns, $variants) {
            foreach ($searchColumns as $column) {
                $query->orWhereIn(DB::raw($column), $variants);
            }
        });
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
        $orderColumn = (int) $request->input('order.0.column', -1);
        $orderField = $request->input("columns.{$orderColumn}.data");
        $orderDir = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($orderColumn >= 0 && in_array($orderField, $sortable, true)) {
            $rows = $rows->sortBy(function ($row) use ($orderField) {
                return $this->sortValue($row[$orderField]);
            }, SORT_REGULAR, $orderDir === 'desc')->values();
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $page = $length > 0 ? $rows->slice($start, $length)->values() : $rows;

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $page->all(),
            'summary' => $summary,
        ]);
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
