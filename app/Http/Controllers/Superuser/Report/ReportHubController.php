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
                $divisions = isset($sub['divisions']) ? $sub['divisions'] : $report['divisions'];
                if (!in_array($user->division, $divisions, true) || !Route::has($sub['route'])) {
                    continue;
                }
                if (!MenuAccessService::canSeeRoute($user, $sub['route'])) {
                    continue;
                }
                $sub['url'] = route($sub['route']);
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

        $selectedGroup = $request->query('group');
        if (!isset($groups[$selectedGroup])) {
            $selectedGroup = array_key_first($groups);
        }

        $selectedReport = $request->query('report');
        $reports = $selectedGroup ? $groups[$selectedGroup]['reports'] : [];
        $reportKeys = array_column($reports, 'key');
        if (!in_array($selectedReport, $reportKeys, true)) {
            $selectedReport = count($reports) ? $reports[0]['key'] : null;
        }

        $current = null;
        foreach ($reports as $report) {
            if ($report['key'] === $selectedReport) {
                $current = $report;
                break;
            }
        }

        $selectedSub = $request->query('sub');
        $subKeys = $current ? array_column($current['subs'], 'key') : [];
        if (!in_array($selectedSub, $subKeys, true)) {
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
            'hubSources' => $this->filterSources(),
        ]);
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
        $packaging = [
            'key' => 'packaging', 'label' => 'Kemasan', 'param' => 'packaging',
            'source' => 'packaging', 'multiple' => true, 'placeholder' => 'Semua kemasan',
        ];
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
        $vendor = [
            'key' => 'vendor', 'label' => 'Vendor', 'param' => 'vendor',
            'source' => 'vendors', 'multiple' => true, 'placeholder' => 'Semua vendor',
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
            'araya' => ['cashback' => [$customer], 'beli' => [], 'jual' => []],
            'payment' => ['main' => [$customer]],
            'sales' => ['main' => [$customer, $brand('brand')]],
            'customer' => [
                'history' => [$customer, $brand('brand_name'), $packaging, $productHistory],
                'zoning' => [],
                'summary' => [],
            ],
            'product' => [
                'performance' => [$brand('brand'), $productPerformance],
                'high_sell' => [$brand('brand', 'Pilih brand', true)],
                'material' => [$vendor],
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
    private function filterSources()
    {
        return [
            'customers' => CustomerOtherAddress::get(['id', 'name', 'text_kota'])
                ->map(function ($row) {
                    return [
                        'value' => (string) $row->id,
                        'text' => trim($row->name . ' ' . $row->text_kota),
                    ];
                })->values(),
            'brands' => BrandLokal::get(['brand_name'])
                ->map(function ($row) {
                    return ['value' => $row->brand_name, 'text' => $row->brand_name];
                })->values(),
            'vendors' => Vendor::where('type', 2)->get(['id', 'name'])
                ->map(function ($row) {
                    return ['value' => (string) $row->id, 'text' => $row->name];
                })->values(),
            'users' => Superuser::orderBy('username')->get(['id', 'username', 'name'])
                ->map(function ($row) {
                    $label = $row->name ? $row->name . ' (' . $row->username . ')' : $row->username;
                    return ['value' => (string) $row->id, 'text' => $label];
                })->values(),
        ];
    }
}
