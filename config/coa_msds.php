<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dokumen COA / MSDS per produk per batch (modul transaksi)
    |--------------------------------------------------------------------------
    |
    | File disimpan di storage privat (bukan public, bukan Design Drive).
    | Hanya versi is_active yang dapat diunduh; versi lama tampil di
    | history sebagai metadata tanpa bisa diunduh.
    |
    */

    'enabled' => env('COA_MSDS_ENABLED', false),

    'storage_path' => 'product-documents',

    'max_size_kb' => (int) env('COA_MSDS_MAX_KB', 20480),

    'allowed_mimes' => ['pdf', 'xlsx', 'xls', 'doc', 'docx', 'jpg', 'jpeg', 'png'],

    'doc_types' => [
        'coa' => 'COA',
        'msds' => 'MSDS',
    ],

];
