<?php

namespace App\Http\Controllers\Superuser\Report;

use App\Entities\Account\Superuser;
use App\Entities\Master\BrandLokal;
use App\Entities\Master\CustomerOtherAddress;
use App\Entities\Master\Vendor;
use App\Http\Controllers\Controller;
use App\Services\MenuAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class ReportHubController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('superuser')->user();
        $catalog = config('report_catalog');

        $groups = [];
        foreach ($catalog['groups'] as $key => $meta) {
            $groups[$key] = $meta + ['reports' => []];
        }

        foreach ($catalog['reports'] as $report) {
            $subs = [];
            foreach ($report['subs'] as $sub) {
                if (!Route::has($sub['route'])) {
                    continue;
                }
                if (!$this->canSeeReport($user, $sub)) {
                    continue;
                }
                $sub['url'] = route($sub['route']);
                if (!empty($sub['pdf_route']) && Route::has($sub['pdf_route'])) {
                    $sub['pdf_url'] = route($sub['pdf_route']);
                }
                $subs[] = $sub;
            }

            if (count($subs) === 0) {
                continue;
            }

            $report['subs'] = $subs;
            $report['url'] = $subs[0]['url'];
            $groups[$report['group']]['reports'][] = $report;
        }

        $groups = array_filter($groups, function ($group) {
            return count($group['reports']) > 0;
        });

        // Parameter hanya diterima bila ada di daftar yang boleh dilihat user.
        // Tanpa parameter, kategori dan laporan sengaja kosong: user harus
        // memilih sendiri, bukan otomatis ke kategori pertama.
        $selectedGroup = $this->allowedParam($request->query('group'), array_keys($groups));

        $reports = $selectedGroup ? $groups[$selectedGroup]['reports'] : [];
        $selectedReport = $this->allowedParam($request->query('report'), array_column($reports, 'key'));

        $current = null;
        foreach ($reports as $report) {
            if ($report['key'] === $selectedReport) {
                $current = $report;
                break;
            }
        }

        $subKeys = $current ? array_column($current['subs'], 'key') : [];
        $selectedSub = $this->allowedParam($request->query('sub'), $subKeys);
        if ($selectedSub === null) {
            $selectedSub = count($subKeys) ? $subKeys[0] : null;
        }

        return view('superuser.report.hub.index', [
            'groups' => $groups,
            'division' => $user->division,
            'selectedGroup' => $selectedGroup,
            'reports' => $reports,
            'current' => $current,
            'selectedSub' => $selectedSub,
            'hubFilters' => $this->filterDefinitions(),
            'hubSources' => $this->filterSources($user, $groups),
        ]);
    }

    /**
     * Kembalikan nilai parameter bila termasuk daftar yang diizinkan.
     */
    private function allowedParam($value, array $allowed)
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        return in_array($value, $allowed, true) ? $value : null;
    }

    /**
     * Otorisasi laporan. MenuAccessService adalah sumber utama; laporan yang
     * belum terdaftar di setting_menu memakai daftar divisions pada catalog
     * sebagai cadangan agar tidak hilang diam-diam.
     */
    private function canSeeReport($user, array $sub)
    {
        if (!$user) {
            return false;
        }

        if ((int) ($user->is_superuser ?? 0) === 1) {
            return true;
        }

        if (MenuAccessService::menuKeyForRoute($sub['route']) !== null) {
            return MenuAccessService::canSeeRoute($user, $sub['route']);
        }

        if (!empty($sub['access_callback']) && is_callable($sub['access_callback'])) {
            return (bool) call_user_func($sub['access_callback'], $user);
        }

        $divisions = isset($sub['divisions']) ? $sub['divisions'] : [];

        return in_array($user->division, $divisions, true);
    }

    /**
     * Filter tambahan per laporan/jenis. Nilai dikirim ke halaman laporan
     * (mode embed) memakai nama parameter yang dibaca tiap DataTable.
     */
    private function filterDefinitions()
    {
        $customer = [
            'key' => 'customer', 'label' => 'Customer', 'param' => 'customer',
            'source' => 'customers', 'multiple' => true, 'placeholder' => 'Semua customer',
        ];
        $brand = function ($param, $placeholder = 'Semua brand', $required = false) {
            return [
                'key' => 'brand', 'label' => 'Brand', 'param' => $param,
                'source' => 'brands', 'multiple' => true, 'placeholder' => $placeholder,
                'required' => $required,
            ];
        };
        $packaging = function ($param = 'packaging') {
            return [
                'key' => 'packaging', 'label' => 'Kemasan', 'param' => $param,
                'source' => 'packaging', 'multiple' => true, 'placeholder' => 'Semua kemasan',
            ];
        };
        $productHistory = [
            'key' => 'product', 'label' => 'Produk', 'param' => 'product',
            'source' => 'products_customer_history', 'multiple' => true,
            'placeholder' => 'Semua produk', 'dependsOn' => ['brand', 'packaging'],
        ];
        $productPerformance = [
            'key' => 'product', 'label' => 'Produk', 'param' => 'product',
            'source' => 'products_product_performance', 'multiple' => true,
            'placeholder' => 'Semua produk', 'dependsOn' => ['brand'],
        ];
        // Summary Customer - Produk memakai endpoint produk sendiri (brand[]
        // dan mengembalikan id kemasan), bukan endpoint Product Performance.
        $productSummary = [
            'key' => 'product', 'label' => 'Produk', 'param' => 'product',
            'source' => 'products_summary', 'multiple' => true,
            'placeholder' => 'Semua produk', 'dependsOn' => ['brand'],
        ];
        $vendor = [
            'key' => 'vendor', 'label' => 'Vendor', 'param' => 'vendor',
            'source' => 'vendors', 'multiple' => true, 'placeholder' => 'Semua vendor',
        ];
        $vendorName = [
            'key' => 'vendor', 'label' => 'Vendor', 'param' => 'vendor_name',
            'source' => 'vendor_names', 'multiple' => false, 'placeholder' => 'Semua vendor',
        ];
        $type = function ($param = 'type', $placeholder = 'Semua tipe', $options = null) {
            return [
                'key' => 'type', 'label' => 'Tipe', 'param' => $param,
                'source' => 'static', 'multiple' => false, 'placeholder' => $placeholder,
                'default' => '1',
                'options' => $options ?: [
                    ['value' => '1', 'text' => 'Tipe 1'],
                    ['value' => '2', 'text' => 'Tipe 2'],
                ],
            ];
        };
        $nominal = function ($param = 'nominal') {
            return [
                'key' => 'nominal', 'label' => 'Nominal', 'param' => $param,
                'source' => 'static', 'multiple' => false, 'placeholder' => 'Semua nominal',
                'default' => '1',
                'options' => [
                    ['value' => '1', 'text' => 'Dengan nominal'],
                    ['value' => '2', 'text' => 'Tanpa nominal'],
                ],
            ];
        };
        $month = [
            'key' => 'month', 'label' => 'Bulan', 'param' => 'month',
            'source' => 'static', 'multiple' => false, 'placeholder' => 'Bulan ini',
            'options' => array_map(function ($i) {
                return [
                    'value' => sprintf('%02d', $i),
                    'text' => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$i - 1],
                ];
            }, range(1, 12)),
        ];
        $sales = [
            'key' => 'sales', 'label' => 'Sales', 'param' => 'sales',
            'source' => 'sales_names', 'multiple' => true, 'placeholder' => 'Semua sales',
        ];

        return [
            'piutang' => [
                'main' => [
                    $customer,
                    [
                        'key' => 'role', 'label' => 'Tipe Sales', 'param' => 'role',
                        'source' => 'static', 'multiple' => false, 'placeholder' => 'Semua tipe',
                        'options' => [
                            ['value' => 'sm', 'text' => 'SM / AM'],
                            ['value' => 'asm', 'text' => 'ASM'],
                            ['value' => 'ao', 'text' => 'AO / PIC'],
                        ],
                    ],
                    [
                        'key' => 'name', 'label' => 'Nama Sales', 'param' => 'name',
                        'source' => 'piutang_names', 'multiple' => true, 'placeholder' => 'Semua nama',
                    ],
                ],
            ],
            'unifra' => ['jual' => [$customer], 'beli' => [$customer]],
            'revenue' => ['main' => [$customer]],
            // Cashback Jual/Beli sudah memakai mode periode bulan, tidak perlu filter bulan tambahan.
            'araya' => ['cashback' => [$customer], 'jual' => [], 'beli' => []],
            'payment' => ['main' => []],
            'customer' => [
                'history' => [$customer, $brand('brand_name'), $packaging(), $productHistory],
                'zoning' => [],
                'summary' => [$customer, $brand('brand'), $productSummary],
                'sales' => [$customer, $brand('brand')],
            ],
            'product' => [
                'performance' => [$brand('brand'), $productPerformance],
                'high_sell' => [
                    $brand('brand_name', 'Pilih brand', true),
                    $packaging('kemasan'),
                    $productHistory,
                    $type('type', 'Ringkas (Default)', [
                        ['value' => '1', 'text' => 'Semester'],
                        ['value' => '2', 'text' => 'Zone'],
                    ]),
                ],
                'material' => [$vendor],
            ],
            'forecast' => ['main' => [$vendorName]],
            'register' => [
                'main' => [
                    $type('type', 'Semua tipe', [
                        ['value' => '1', 'text' => 'Customer Type Brand'],
                        ['value' => '2', 'text' => 'Customer by Zone (transaksi)'],
                    ]),
                    $nominal(),
                ],
            ],
            'uv' => [
                'main' => [
                    $type('type', 'Semua tipe', [
                        ['value' => '1', 'text' => 'Customer Type Brand UV'],
                        ['value' => '2', 'text' => 'Customer by Zone UV (transaksi)'],
                    ]),
                    $nominal(),
                ],
            ],
            'employee' => [
                // Nama param mengikuti radio di blade: radios-inline (PIC/Officer)
                // dan radios-inline-nominal (dengan/tanpa nominal).
                'omset' => [
                    [
                        'key' => 'type', 'label' => 'Jenis Omset', 'param' => 'radios-inline',
                        'source' => 'static', 'multiple' => false, 'placeholder' => 'Pilih jenis',
                        'options' => [
                            ['value' => '1', 'text' => 'Per PIC'],
                            ['value' => '2', 'text' => 'Per Officer'],
                        ],
                    ],
                    [
                        'key' => 'nominal', 'label' => 'Nominal', 'param' => 'radios-inline-nominal',
                        'source' => 'static', 'multiple' => false, 'placeholder' => 'Semua nominal',
                        'options' => [
                            ['value' => '1', 'text' => 'Dengan nominal'],
                            ['value' => '2', 'text' => 'Tanpa nominal'],
                        ],
                    ],
                ],
                'kinerja' => [$sales],
            ],
            'login_gps' => [
                'main' => [[
                    'key' => 'user', 'label' => 'User', 'param' => 'user_id',
                    'source' => 'users', 'multiple' => false, 'placeholder' => 'Semua user',
                ]],
            ],
        ];
    }

    /**
     * Daftar opsi untuk filter yang dirender langsung di hub.
     */
    /**
     * Sumber opsi filter. Hanya sumber yang benar-benar dipakai laporan yang
     * boleh dilihat user yang dimuat, dan daftar user hanya untuk Login GPS.
     */
    private function filterSources($user, array $groups)
    {
        $defsMap = $this->filterDefinitions();
        $needed = [];
        foreach ($groups as $group) {
            foreach ($group['reports'] as $report) {
                $rKey = $report['key'];
                foreach ($report['subs'] as $sub) {
                    $sKey = $sub['key'];
                    foreach ($defsMap[$rKey][$sKey] ?? [] as $def) {
                        $needed[$def['source']] = true;
                    }
                }
            }
        }

        $sources = [];

        if (isset($needed['customers'])) {
            $sources['customers'] = CustomerOtherAddress::get(['id', 'name', 'text_kota'])
                ->map(function ($row) {
                    return [
                        'value' => (string) $row->id,
                        'text' => trim($row->name . ' ' . $row->text_kota),
                    ];
                })->values();
        }

        if (isset($needed['brands'])) {
            $sources['brands'] = BrandLokal::get(['brand_name'])
                ->map(function ($row) {
                    return ['value' => $row->brand_name, 'text' => $row->brand_name];
                })->values();
        }

        if (isset($needed['vendors'])) {
            $sources['vendors'] = Vendor::where('type', 2)->get(['id', 'name'])
                ->map(function ($row) {
                    return ['value' => (string) $row->id, 'text' => $row->name];
                })->values();
        }

        if (isset($needed['vendor_names'])) {
            $sources['vendor_names'] = Vendor::where('type', 2)->get(['id', 'name'])
                ->map(function ($row) {
                    return ['value' => (string) $row->name, 'text' => $row->name];
                })->values();
        }

        $sources['sales_names'] = $this->hasReport($groups, 'employee')
            ? $this->salesNames()
            : [];

        $sources['users'] = $this->hasReport($groups, 'login_gps')
            ? Superuser::orderBy('username')->get(['id', 'username', 'name'])
                ->map(function ($row) {
                    $label = $row->name ? $row->name . ' (' . $row->username . ')' : $row->username;
                    return ['value' => (string) $row->id, 'text' => $label];
                })->values()
            : [];

        return $sources;
    }

    /**
     * Nama sales untuk filter Kinerja Sales, sama dengan sumber opsi di
     * ReportEmployeePerformanceProductController (penjualan_do.officer).
     */
    private function salesNames()
    {
        return DB::table('penjualan_do')
            ->select('officer')
            ->distinct()
            ->whereNotNull('officer')
            ->orderBy('officer')
            ->pluck('officer')
            ->filter(function ($name) {
                $name = trim((string) $name);

                return $name !== '' && $name !== '-';
            })
            ->map(function ($name) {
                return ['value' => (string) $name, 'text' => (string) $name];
            })
            ->values();
    }

    private function hasReport(array $groups, $reportKey)
    {
        foreach ($groups as $group) {
            foreach ($group['reports'] as $report) {
                if ($report['key'] === $reportKey) {
                    return true;
                }
            }
        }

        return false;
    }
}
