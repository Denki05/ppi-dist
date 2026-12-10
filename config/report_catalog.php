<?php

$all = ['Developer', 'Management', 'Finance', 'Admin'];
$fin = ['Developer', 'Management', 'Finance'];
$mgmt = ['Developer', 'Management'];

return [
    'groups' => [
        'accounting' => ['label' => 'Accounting', 'icon' => 'fa-calculator', 'color' => 'info'],
        'finance' => ['label' => 'Finance', 'icon' => 'fa-coins', 'color' => 'success'],
        'operasional' => ['label' => 'Operasional', 'icon' => 'fa-shopping-cart', 'color' => 'primary'],
        'management' => ['label' => 'Management', 'icon' => 'fa-line-chart', 'color' => 'danger'],
    ],

    'reports' => [
        [
            'key' => 'unifra', 'group' => 'accounting', 'title' => 'Unifra Report',
            'desc' => 'Laporan invoice pajak penjualan dan pembelian.',
            'divisions' => $fin, 'period' => 'month', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'jual', 'title' => 'Jual', 'desc' => 'Invoice pajak penjualan.', 'route' => 'superuser.accounting.invoice_tax.pageReportJual', 'type' => ['Tabel'], 'periods' => ['month']],
                ['key' => 'beli', 'title' => 'Beli', 'desc' => 'Invoice pajak pembelian.', 'route' => 'superuser.accounting.invoice_tax.pageReportBeli', 'type' => ['Tabel'], 'periods' => ['month']],
            ],
        ],
        [
            'key' => 'revenue', 'group' => 'accounting', 'title' => 'Laporan Pendapatan',
            'desc' => 'Pendapatan per periode dan customer.',
            'divisions' => $fin, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'main', 'title' => 'Pendapatan', 'desc' => 'Pendapatan per customer.', 'route' => 'superuser.report.revenue.index', 'type' => ['Tabel', 'Excel', 'PDF']],
            ],
        ],

        [
            'key' => 'araya', 'group' => 'finance', 'title' => 'Araya Report',
            'desc' => 'Rekap cashback customer, pembelian dan penjualan.',
            'divisions' => $fin, 'period' => 'month', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'cashback', 'title' => 'Cashback', 'desc' => 'Rekap cashback per customer.', 'route' => 'superuser.finance.cashback.pageReport', 'type' => ['Tabel']],
                ['key' => 'beli', 'title' => 'Beli', 'desc' => 'Rekap cashback pembelian.', 'route' => 'superuser.finance.cashback.pageReportBeli', 'type' => ['Tabel', 'Excel', 'PDF'], 'periods' => ['month']],
                ['key' => 'jual', 'title' => 'Jual', 'desc' => 'Rekap cashback penjualan.', 'route' => 'superuser.finance.cashback.pageReportJual', 'type' => ['Tabel', 'Excel', 'PDF'], 'periods' => ['month']],
            ],
        ],
        [
            'key' => 'payment', 'group' => 'finance', 'title' => 'Laporan Pembayaran',
            'desc' => 'Rekap pembayaran hutang.',
            'divisions' => $fin, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'main', 'title' => 'Pembayaran', 'desc' => 'Daftar pembayaran per periode.', 'route' => 'superuser.finance.payable.pageReport', 'type' => ['Tabel']],
            ],
        ],
        [
            'key' => 'piutang', 'group' => 'finance', 'title' => 'Piutang Faktur',
            'desc' => 'Piutang per periode, customer dan sales.',
            'divisions' => $fin, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'main', 'title' => 'Piutang Faktur', 'desc' => 'Daftar piutang faktur.', 'route' => 'superuser.finance.invoicing.pageReport', 'type' => ['Tabel', 'Excel', 'PDF']],
            ],
        ],

        [
            'key' => 'sales', 'group' => 'operasional', 'title' => 'Omset Penjualan',
            'desc' => 'Order dan invoice cash/tempo per periode.',
            'divisions' => $all, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'main', 'title' => 'Omset Penjualan', 'desc' => 'Order dan invoice cash/tempo.', 'route' => 'superuser.report.sales.index', 'type' => ['Tabel', 'Excel', 'PDF']],
            ],
        ],
        [
            'key' => 'customer', 'group' => 'operasional', 'title' => 'Customer',
            'desc' => 'Riwayat, ringkasan dan zona customer.',
            'divisions' => $all, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'history', 'title' => 'Customer History', 'desc' => 'Riwayat order per brand dan produk.', 'route' => 'superuser.report.customer_order_variant.index', 'type' => ['Tabel', 'Excel', 'PDF']],
                ['key' => 'zoning', 'title' => 'Customer - Zoning', 'desc' => 'Customer per zona wilayah.', 'route' => 'superuser.report.customer_type_zone.index', 'type' => ['PDF']],
                ['key' => 'summary', 'title' => 'Summary Customer - Produk', 'desc' => 'Ringkasan produk per customer.', 'route' => 'superuser.report.summary_customer_product.index', 'type' => ['PDF']],
            ],
        ],
        [
            'key' => 'product', 'group' => 'operasional', 'title' => 'Produk',
            'desc' => 'Performa dan ranking produk.',
            'divisions' => $all, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'performance', 'title' => 'Produk - Customer', 'desc' => 'Kuantitas produk per customer.', 'route' => 'superuser.report.product_performance.index', 'type' => ['Tabel', 'Excel', 'PDF']],
                ['key' => 'high_sell', 'title' => 'Produk Penjualan Tertinggi', 'desc' => 'Ranking produk per semester atau zona.', 'route' => 'superuser.report.product_high_sell.index', 'type' => ['Tabel', 'Excel', 'PDF']],
                ['key' => 'material', 'title' => 'Produk - Material', 'desc' => 'Material, produk dan harga per vendor.', 'route' => 'superuser.master.product.pageReport', 'type' => ['Tabel'], 'divisions' => $mgmt],
            ],
        ],

        [
            'key' => 'forecast', 'group' => 'management', 'title' => 'Forecasting Principle',
            'desc' => 'Forecast per vendor dan semester.',
            'divisions' => $mgmt, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'main', 'title' => 'Forecasting', 'desc' => 'Forecast kebutuhan per vendor.', 'route' => 'superuser.report.forecast_supplier.index', 'type' => ['PDF']],
            ],
        ],
        [
            'key' => 'register', 'group' => 'management', 'title' => 'Register Customer',
            'desc' => 'Customer per tipe dan brand.',
            'divisions' => $mgmt, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'main', 'title' => 'Register Customer', 'desc' => 'Customer per tipe dan brand.', 'route' => 'superuser.report.customer_type_brand.index', 'type' => ['PDF', 'Excel']],
            ],
        ],
        [
            'key' => 'employee', 'group' => 'management', 'title' => 'Penjualan Sales',
            'desc' => 'Omset dan kinerja sales.',
            'divisions' => $mgmt, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'omset', 'title' => 'Omset Sales', 'desc' => 'Omset per PIC atau officer.', 'route' => 'superuser.report.employee_performance.index', 'type' => ['PDF']],
                ['key' => 'kinerja', 'title' => 'Kinerja Sales', 'desc' => 'Kinerja produk per sales.', 'route' => 'superuser.report.employee_performance_product.index', 'type' => ['PDF']],
            ],
        ],
        [
            'key' => 'uv', 'group' => 'management', 'title' => 'UV',
            'desc' => 'Customer UV per tipe dan zona.',
            'divisions' => $mgmt, 'period' => 'range', 'periods' => ['month', 'year'],
            'subs' => [
                ['key' => 'main', 'title' => 'UV', 'desc' => 'Customer UV per tipe dan zona.', 'route' => 'superuser.report.customer_type_brand_uv.index', 'type' => ['PDF', 'Excel']],
            ],
        ],
        [
            'key' => 'login_gps', 'group' => 'management', 'title' => 'Login GPS',
            'desc' => 'Riwayat login GPS sales.',
            'divisions' => $mgmt, 'period' => 'day', 'periods' => ['day', 'month'],
            'subs' => [
                ['key' => 'main', 'title' => 'Login GPS', 'desc' => 'Riwayat login GPS sales.', 'route' => 'superuser.account.login_gps.index', 'type' => ['Tabel']],
            ],
        ],
    ],
];
