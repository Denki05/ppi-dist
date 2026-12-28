<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload dokumen PL / PD ke Design Drive
    |--------------------------------------------------------------------------
    |
    | Menambah brand atau jenis dokumen cukup menambah entri di 'slots'.
    | Slot dengan folder null tidak dirender, sehingga tidak pernah menulis
    | ke path yang belum dikonfirmasi.
    |
    */

    'enabled' => env('DESIGN_DRIVE_UPLOAD_ENABLED', false),

    'base_url' => rtrim(env('MODULE_DSG_URL', 'https://drive.lssoft88.xyz'), '/'),

    'upload_path' => '/api/upload',

    'file_path' => '/api/file',

    'timeout' => (int) env('DESIGN_DRIVE_TIMEOUT', 30),

    'list_timeout' => (int) env('DESIGN_DRIVE_LIST_TIMEOUT', 8),

    'connect_timeout' => (int) env('DESIGN_DRIVE_CONNECT_TIMEOUT', 5),

    'max_size_kb' => (int) env('DESIGN_DRIVE_MAX_KB', 20480),

    'allowed_mimes' => ['pdf'],

    'max_versions' => (int) env('DESIGN_DRIVE_MAX_VERSIONS', 10),

    'slots' => [

        'pl_gcf' => [
            'label' => 'Price List GCF',
            'brand' => 'GCF',
            'doc_type' => 'price_list',
            'folder' => '01_PRODUCTS/04_PL_GCF',
        ],

        'pl_senses' => [
            'label' => 'Price List Senses',
            'brand' => 'Senses',
            'doc_type' => 'price_list',
            'folder' => '01_PRODUCTS/05_PL_SENSES',
        ],

        'pd_gcf' => [
            'label' => 'Product List GCF',
            'brand' => 'GCF',
            'doc_type' => 'product_list',
            'folder' => '01_PRODUCTS/04_PL_GCF',
        ],

        'pd_senses' => [
            'label' => 'Product List Senses',
            'brand' => 'Senses',
            'doc_type' => 'product_list',
            'folder' => '01_PRODUCTS/05_PL_SENSES',
        ],

        'pl_ppi_ff' => [
            'label' => 'Price List PPI FF',
            'brand' => 'PPI FF',
            'doc_type' => 'price_list',
            'folder' => '01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE',
        ],

        'pl_ppi_non_ff' => [
            'label' => 'Price List PPI NON FF',
            'brand' => 'PPI NON FF',
            'doc_type' => 'price_list',
            'folder' => '01_PRODUCTS/03_PROJECT/02_NON FINE FRAGRANCE',
        ],

        'pd_ppi_ff' => [
            'label' => 'Product List PPI FF',
            'brand' => 'PPI FF',
            'doc_type' => 'product_list',
            'folder' => '01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE',
        ],

        'pd_ppi_non_ff' => [
            'label' => 'Product List PPI NON FF',
            'brand' => 'PPI NON FF',
            'doc_type' => 'product_list',
            'folder' => '01_PRODUCTS/03_PROJECT/02_NON FINE FRAGRANCE',
        ],

    ],

];
