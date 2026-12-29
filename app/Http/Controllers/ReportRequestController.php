<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Entities\Master\ProductPack;
use Illuminate\Support\Facades\Log;
use DB;

class ReportRequestController extends Controller
{
    private $baseReportPath  = 'cr/MIS/';
    private $exportBasePath = 'C:\\xampp\\htdocs\\ppi-dist\\public\\cr\\MIS\\export';

    /**
     * ============================================================
     * 1. Entry Point
     * ============================================================
     */
    public function handle(Request $r)
    {
        try {
            $type = $r->type;
            $sub  = $r->sub;
    
            // ⬅️ TAMBAHAN DEBUG: lihat RAW payload yang diterima dari frontend
            \Log::info('[DEBUG REPORT] Raw request payload', [
                'type'      => $r->type,
                'sub'       => $r->sub,
                'officer'   => $r->officer,
                'officer_type' => gettype($r->officer),
                'brands'    => $r->brands,
                'varians'   => $r->varians,
                'customers' => $r->customers,
                'start'     => $r->start,
                'end'       => $r->end,
            ]);
    
            $config = $this->loadReportConfig($type, $sub);
            $rptPath = !empty($config['full_path'])
                ? public_path($config['full_path'])
                : public_path($this->baseReportPath . $config['file']);

            // Format export: 'pdf' (default) atau 'excel' (.xls).
            // Crystal ExportFormatType: 31 = PDF.
            // Excel punya beberapa varian:
            //   36 = Excel 97-2003 formatted -> memunculkan dialog
            //        "Excel Format Options"; dialog di-dismiss otomatis oleh
            //        watcher di server (tools/crystal_excel_dialog_watcher.ps1).
            //   38 = Excel 97-2003 data only.
            //   30/29/28 = Excel 8.0/7.0 tabular (data per baris-kolom).
            // 'excel' dan 'excel_fmt' sama-sama prioritaskan formatted;
            // bedanya hanya nama format yang dikirim klien.
            $formatRaw = strtolower((string) $r->input('format', 'pdf'));
            $isExcel = in_array($formatRaw, ['excel', 'excel_data', 'excel_fmt'], true);
            $ext      = $isExcel ? 'xls' : 'pdf';
            $mime     = $isExcel ? 'application/vnd.ms-excel' : 'application/pdf';

            // Nama file unik per request: time() saja bisa tabrakan bila 2 user
            // cetak sub yang sama di detik yang sama (terbaca PDF orang lain).
            $pdfFileName = "{$sub}_" . date('YmdHis') . '_' . uniqid() . ".{$ext}";
            $pdfOutputPath = $this->exportBasePath . '\\' . $pdfFileName;
            if (!file_exists($this->exportBasePath)) {
                mkdir($this->exportBasePath, 0777, true);
            }
    
            $usedFormatType = 31;
            // Override manual untuk debugging: format=excel & ft=<angka>
            // memungkinkan tes FormatType satu per satu via API langsung.
            $ftOverride = $r->input('ft');
            if ($isExcel) {
                if ($ftOverride !== null && $ftOverride !== '') {
                    $excelFormatTypes = [(int) $ftOverride];
                } else {
                    // Urutan FormatType untuk Excel — formatted (36) didahulukan
                    // karena menghasilkan .xls terformat (font/border/header
                    // mengikuti report). Dialog "Excel Format Options" yang muncul
                    // di-dismiss otomatis oleh watcher di server.
                    // Fallback: 38 (data-only), lalu 30/29/28 (tabular lama).
                    // Catatan: foreach hanya lanjut bila Export MELEMPAR error;
                    // dialog yang muncul tetap memblokir bila watcher mati.
                    $excelFormatTypes = [36, 38, 30, 29, 28];
                }
                $lastEx = null;
                foreach ($excelFormatTypes as $ft) {
                    try {
                        $this->runCrystalCom($rptPath, $pdfOutputPath, $r, $config, $ft);
                        $usedFormatType = $ft;
                        $lastEx = null;
                        break;
                    } catch (\Exception $ex) {
                        $lastEx = $ex;
                        \Log::warning("[DEBUG REPORT] Export FormatType {$ft} gagal, coba berikutnya: " . $ex->getMessage());
                        @unlink($pdfOutputPath);
                    }
                }
                if ($lastEx !== null) {
                    throw $lastEx;
                }
            } else {
                $this->runCrystalCom($rptPath, $pdfOutputPath, $r, $config, 31);
            }
    
            \Log::info("[DEBUG REPORT] Export selesai. FormatType={$usedFormatType} File={$pdfFileName}");

            if (!file_exists($pdfOutputPath)) {
                throw new \Exception("File export gagal dibuat. COM error.");
            }
    
            $pdfBinary = file_get_contents($pdfOutputPath);
            $pdfBase64 = base64_encode($pdfBinary);
            @unlink($pdfOutputPath);
    
            return response()->json([
                'status'      => true,
                'file_base64' => $pdfBase64,
                'pdf_base64'  => $pdfBase64, // backward compatibility
                'mime'        => $mime,
                'ext'         => $ext,
                'format_type' => $usedFormatType,
            ]);
    
        } catch (\Exception $e) {
            \Log::error('[DEBUG REPORT] Exception: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * ============================================================
     * 2. KONFIGURASI TIAP REPORT (semua proses dipisah di sini)
     * ============================================================
     */
    private function loadReportConfig($type, $sub)
    {
        $map = [
            // ================================
            // GROUP: PENJUALAN
            // ================================
            'target' => [
                // ============================================
                // V1: Report PIC - Varian - Customer
                // ============================================
                'v1' => [
                    'file'           => 'sales_performence_v2.rpt',
                    'date_field'     => '{penjualan_so1.so_date}',
                    'officer_field'  => '{master_customer_other_addresses1.officer}',
                    // Pengaman ganda: selain filter nama officer, saring juga
                    // via id alamat (exact match, kebal beda huruf besar/kecil
                    // atau spasi) agar AO lain tidak bocor masuk laporan.
                    'officer_address_field' => '{master_customer_other_addresses1.id}',
                    'officer_id_dual' => true,
                    'brand_field'    => '{master_products.brand_name}',
                    'varian_field'   => '{master_products.id}',
                    'customer_field' => '{master_customer_other_addresses1.id}',
                    'uses_command'   => false,
                    'needs_officer'  => true,
                ],

                // ============================================
                // V2: Report PIC - Customer - Varian
                // ============================================
                'v2' => [
                    'file'           => 'sales_performence_v3.rpt',
                    // ⚠️ UBAH NAMA-NAMA DI BAWAH INI SESUAI ISI FILE v3.rpt
                    // Contoh jika aliasnya berbeda:
                    'date_field'     => '{penjualan_so1.so_date}', 
                    'officer_field'  => '{master_customer_other_addresses1.officer}',
                    'officer_address_field' => '{master_customer_other_addresses1.id}',
                    'officer_id_dual' => true,
                    'brand_field'    => '{master_products.brand_name}',
                    'varian_field'   => '{master_products.id}',
                    'customer_field' => '{master_customer_other_addresses1.id}',
                    'uses_command'   => false, // Ubah jadi true jika RPT pakai SQL Command
                    'needs_officer'  => true,
                ],

                // ============================================
                // V3: Report PIC - Varian - PIC
                // ============================================
                'v3' => [
                    'file'           => 'sales_performence_v4.rpt',
                    // ⚠️ UBAH NAMA-NAMA DI BAWAH INI SESUAI ISI FILE v4.rpt
                    'date_field'     => '{penjualan_so1.so_date}',
                    'officer_field'  => '{master_customer_other_addresses1.officer}',
                    'officer_address_field' => '{master_customer_other_addresses1.id}',
                    'officer_id_dual' => true,
                    'brand_field'    => '{master_products.brand_name}',
                    'varian_field'   => '{master_products.id}',
                    // Jika di V3 tidak ada filter customer, kosongkan stringnya agar tidak dilempar ke Crystal Report
                    'customer_field' => '', 
                    'uses_command'   => false,
                    'needs_officer'  => true,
                ],
            ],

            // ================================
            // GROUP: PENJUALAN (file .rpt baru:
            // penjualan_prod_cust / penjualan_cust_prod)
            // Field diasumsikan sama seperti sales_performence_v2/v3.
            // ================================
            'penjualan' => [
                // Produk -> Customer
                'prod_cust' => [
                    'file'           => 'penjualan_prod_cust.rpt',
                    'date_field'     => '{penjualan_so1.so_date}',
                    'officer_field'  => '{master_customer_other_addresses1.officer}',
                    'officer_address_field' => '{master_customer_other_addresses1.id}',
                    'officer_id_dual' => true,
                    'brand_field'    => '{master_products.brand_name}',
                    'varian_field'   => '{master_products.id}',
                    'customer_field' => '{master_customer_other_addresses1.id}',
                    'uses_command'   => false,
                    'needs_officer'  => false,
                ],

                // Customer -> Produk
                'cust_prod' => [
                    'file'           => 'penjualan_cust_prod.rpt',
                    'date_field'     => '{penjualan_so1.so_date}',
                    'officer_field'  => '{master_customer_other_addresses1.officer}',
                    'officer_address_field' => '{master_customer_other_addresses1.id}',
                    'officer_id_dual' => true,
                    'brand_field'    => '{master_products.brand_name}',
                    'varian_field'   => '{master_products.id}',
                    'customer_field' => '{master_customer_other_addresses1.id}',
                    'uses_command'   => false,
                    'needs_officer'  => false,
                ],

                // Customer Order History (dari modul operasional/customer_order_variant)
                'cust_history' => [
                    'file'                  => 'customer_order_variant.rpt',
                    'full_path'             => 'cr/report/operasional/customer_order_variant/customer_order_variant.rpt',
                    'date_field'            => '{penjualan_so.so_date}',
                    'officer_field'         => '{master_customer_other_addresses.officer}',
                    'officer_address_field' => '{master_customer_other_addresses.id}',
                    'officer_id_dual'       => true,
                    'brand_field'           => '{penjualan_so.brand_name}',
                    'varian_field'          => '{master_products_packaging.id}',
                    'customer_field'        => '{master_customer_other_addresses.id}',
                    'uses_command'          => false,
                    'needs_officer'         => false,
                ],
            ],

            // ================================
            // GROUP: OMSET (baru)
            // ================================
            'omset' => [

                'pembayaran' => [
                    'file'       => 'laporan_pembayaran.rpt',   // sama seperti target
                    'date_field' => '{finance_payable1.pay_date}',
                    'officer_field' => '{master_customer_other_addresses1.officer}',
                    'officer_address_field' => '{master_customer_other_addresses1.id}',
                    'officer_id_dual' => true,
                    'uses_command' => false,
                    'needs_officer' => true,
                ],

                'penjualan' => [
                    'file'       => 'laporan_penjualan2.rpt',   // sama seperti target
                    'date_field' => '{penjualan_so1.so_date}',
                    'officer_field' => '{master_customer_other_addresses1.officer}',
                    'officer_address_field' => '{master_customer_other_addresses1.id}',
                    'officer_id_dual' => true,
                    'uses_command' => false,
                    'needs_officer' => true,
                ],
            ],

            // ================================
            // GROUP: MANAGEMENT (baru)
            // ================================
            'management' => [

                'management_by_brand' => [
                    'file'       => 'customer_type_brand.rpt',
                    'date_field' => '{report_customer_type_brand.invoice_date}',
                    // Officer tetap difilter walau RPT market tidak punya UI AO khusus:
                    // diambil dari AO global yang dikirim frontend (mis. "Lindy").
                    // Field ini sama seperti yang dipakai export_officer().
                    'officer_field' => '{report_customer_type_brand.officer}',
                    // Fallback TANPA tambah kolom: saring via other_address_id
                    // (id dari master_customer_other_addresses) yang sudah ada
                    // di tabel report. Jadi tidak wajib ALTER TABLE / Verify RPT.
                    'officer_address_field' => '{report_customer_type_brand.other_address_id}',
                    'uses_command' => false,
                    'needs_officer' => true,
                    'force_date_formula' => false,

                    // ⬇️ TAMBAHAN PENTING
                    'display_date_param' => true,
                ],


                'management_by_zone' => [
                    'file'       => 'report_zone_customer.rpt',   // sama seperti target
                    'date_field' => '{report_customer_type_brand.invoice_date}',
                    'officer_field' => '{report_customer_type_brand.officer}',
                    'officer_address_field' => '{report_customer_type_brand.other_address_id}',
                    'uses_command' => false,
                    'needs_officer' => true,
                    'force_date_formula' => false,

                    // ⬇️ TAMBAHAN PENTING
                    'display_date_param' => true,
                ],
            ],


            // ================================
            // GROUP: AKTIVITAS (opsional bila dibutuhkan)
            // ================================
            'aktivitas' => [
                'visit' => [
                    'file'       => 'laporan_visit.rpt',
                    'date_field' => '{activity.date}',
                    'officer_field' => '{activity.officer}',
                    'uses_command' => false,
                    'needs_officer' => true,
                ],

                'followup' => [
                    'file'       => 'laporan_followup.rpt',
                    'date_field' => '{activity.date}',
                    'officer_field' => '{activity.officer}',
                    'uses_command' => false,
                    'needs_officer' => true,
                ],

                'sampling' => [
                    'file'       => 'laporan_sampling.rpt',
                    'date_field' => '{activity.date}',
                    'officer_field' => '{activity.officer}',
                    'uses_command' => false,
                    'needs_officer' => true,
                ],
            ],
        ];

        if (!isset($map[$type][$sub])) {
            throw new \Exception("Report type/sub tidak ditemukan: {$type} / {$sub}");
        }

        return $map[$type][$sub];
    }

    /**
     * ============================================================
     * 3. FUNGSI EKSEKUSI CRYSTAL REPORT
     * ============================================================
     */
    private function runCrystalCom($rptPath, $outputPath, Request $r, $config, $formatType = 31)
    {
        // 1. Cek COM sedini mungkin
        if (!class_exists('COM')) {
            \Log::error('[DEBUG REPORT] PHP COM tidak aktif atau tidak terinstall.');
            throw new \Exception("PHP COM tidak aktif.");
        }
    
        $start = $r->start;
        $end   = $r->end;
        $ao    = $r->officer ?? null;

        // Validasi tanggal sedini mungkin: tanpa ini strtotime(null) = false
        // lalu date() diam-diam jadi 1970-01-01 dan laporan tercetak ngawur.
        if (empty($start) || empty($end)) {
            throw new \Exception("Gagal Memproses: Rentang tanggal (start/end) belum diisi.");
        }
        if (strtotime($start) === false || strtotime($end) === false) {
            throw new \Exception("Gagal Memproses: Format tanggal tidak valid.");
        }

        // Normalisasi officer: frontend MIS kadang kirim string ("Lindy"),
        // kadang array (["Lindy"]), kadang "all" / "pilih_officer" / comma-separated.
        if (is_string($ao) && strpos($ao, ',') !== false) {
            $ao = array_map('trim', explode(',', $ao));
        }

        // Normalisasi brands/varians/customers: bisa string tunggal ("Senses")
        // atau array. Tanpa ini, payload string membuat filter diam-diam
        // dilewati (is_array gagal) dan laporan tercetak tanpa filter.
        $normList = function ($v) {
            if ($v === null) return [];
            $arr = is_array($v) ? $v : [$v];
            return array_values(array_filter(array_map(function ($x) {
                return trim((string) $x);
            }, $arr), function ($x) {
                return $x !== '' && strtolower($x) !== 'null';
            }));
        };
        // Aturan yang sama dengan officer: 'all' gugur bila tercampur pilihan
        // asli (['GCF','all'] -> saring GCF, bukan tampil semua brand).
        // Kosong = semua (tanpa filter).
        $effectiveList = function (array $arr) {
            $w = array_values(array_filter($arr, function ($x) {
                return strtolower($x) !== 'all';
            }));
            return $w;
        };
        $brandsList    = $normList($r->brands);
        $variansList   = $normList($r->varians);
        $customersList = $normList($r->customers);
        $brandsEff     = $effectiveList($brandsList);
        $variansEff    = $effectiveList($variansList);
        $customersEff  = $effectiveList($customersList);

        \Log::info('[DEBUG REPORT] Masuk ke runCrystalCom. Path: ' . $rptPath);

        // TAMBAHKAN VALIDASI INI:
        // 'all' (huruf kecil/besar) dianggap valid = tampilkan semua AO.
        // Yang ditolak hanya kosong / 'null' / 'pilih_officer'.
        $aoForCheck = is_array($ao) ? array_filter($ao) : [$ao];
        $aoForCheckLower = array_map(function ($v) { return strtolower(trim((string) $v)); }, $aoForCheck);
        $aoIsEmpty = empty(array_filter($aoForCheckLower, function ($v) {
            return $v !== '' && $v !== 'null' && $v !== 'pilih_officer';
        }));
        if (!empty($config['needs_officer']) && $aoIsEmpty) {
            throw new \Exception("Gagal Memproses: Account Officer (AO) belum terpilih atau tidak terbaca oleh sistem.");
        }
    
        // ⬅️ TAMBAHAN DEBUG: cek nilai $ao tepat setelah diambil dari request
        \Log::info('[DEBUG REPORT] Officer value in runCrystalCom', [
            'ao_raw'     => $ao,
            'ao_type'    => gettype($ao),
            'ao_is_array'=> is_array($ao),
            'needs_officer_config' => $config['needs_officer'] ?? null,
            'officer_field_config' => $config['officer_field'] ?? null,
        ]);
    
        $startDt = date('Y-m-d', strtotime($start));
        $endDt   = date('Y-m-d', strtotime($end));
        // Format display untuk header laporan (RPT market pakai d-m-Y).
        $dispStart = date('d-m-Y', strtotime($start));
        $dispEnd   = date('d-m-Y', strtotime($end));

        // Mapping alias officer -> nilai asli di DB (sinkron dengan formula rename di .rpt).
        // Contoh: RPT menampilkan "Nia" sebagai "Kantor", jadi pilih "Kantor"
        // harus menyaring officer "Kantor" + "Nia".
        $officerAliasMap = [
            'Kantor' => ['Kantor', 'Nia'],
        ];
    
        try {
            $crapp = new \COM("CrystalDesignRunTime.Application");
            $creport = $crapp->OpenReport($rptPath, 1);
    
            \Log::info('[DEBUG REPORT] Report berhasil dibuka.');

            // Database setup
            if (empty($config['uses_command'])) {
                foreach ($creport->Database->Tables as $table) {
                    $table->SetLogOnInfo("LOCAL_3", "ppi_araya", "root", "");
                }
            }
    
            // Urutan penting: reset data tersimpan + matikan prompting DULU,
            // baru isi parameter. (Dugaan: DiscardSavedData setelah Set bisa
            // me-reset nilai param pada sebagian versi runtime.)
            $creport->DiscardSavedData();
            $creport->VerifyOnEveryPrint = false;
            $creport->EnableParameterPrompting = false;

            // ============================================================
            // INJECT PARAMETER
            // Prinsip: SEMUA parameter tanggal/RPT harus terisi apa pun namanya,
            // untuk SEMUA jenis laporan (dulu fallback hanya untuk market).
            // Klasifikasi per nama: officer -> dilewati (kecuali dipilih spesifik),
            // range/awal/akhir -> diisi tanggal. Setiap Set dibungkus try/catch
            // agar satu param bertipe tak terduga tidak menggagalkan seluruh PDF.
            // (RecordSelectionFormula sudah dioverride di bawah, jadi param RPT
            // hanya dipakai untuk tampilan/header — aman diisi.)
            // ============================================================
            $paramCount = $creport->ParameterFields->Count;
            \Log::info("[DEBUG REPORT] Jumlah Parameter terdeteksi: " . $paramCount);

            // Set penanda param yang sudah ditangani agar fallback tidak menimpa.
            $paramHandled = [];

            $isOfficerParam = function ($c) {
                static $keys = ['officer','officersearch','officer_search','ao','pic','salesman','sales','marketing','petugas','karyawan','employee','pengguna','user','username'];
                return in_array($c, $keys, true);
            };
            // Catatan urutan: cek start/end SEBELUM range, karena
            // 'periode_start' mengandung kata 'periode' tapi maksudnya awal.
            $isStartParam = function ($c) {
                static $exact = ['start','from','awal','dari','mulai','pertama','start_date','startdate','tgl_awal','tglawal','tanggalawal','tanggal_awal','daritanggal','tanggaldari','datefrom','fromdate','periodestart','periodestartdate','periode_start','periodeawal','periode_awal','awalperiode'];
                if (in_array($c, $exact, true)) return true;
                foreach (['start','awal','mulai','pertama','dari','from'] as $k) {
                    if (strpos($c, $k) !== false) return true;
                }
                return false;
            };
            $isEndParam = function ($c) {
                static $exact = ['end','to','akhir','sampai','hingga','selesai','terakhir','end_date','enddate','tgl_akhir','tglakhir','tanggalakhir','tanggal_akhir','sampaitanggal','tanggalsampai','dateto','todate','dateend','enddate','periodeend','periodeenddate','periode_end','periodeakhir','periode_akhir','akhirperiode'];
                if (in_array($c, $exact, true)) return true;
                foreach (['akhir','sampai','hingga','selesai','terakhir','end'] as $k) {
                    if (strpos($c, $k) !== false) return true;
                }
                return false;
            };
            $isRangeParam = function ($c) {
                // Nama yang jelas-jelas penanda awal/akhir (mis. periode_start)
                // BUKAN range, walau mengandung kata 'periode'.
                foreach (['start','awal','mulai','pertama','dari','from','akhir','sampai','hingga','selesai','terakhir','end','dateto','todate'] as $k) {
                    if (strpos($c, $k) !== false) return false;
                }
                static $exact = ['range_date','rangedate','date_range','daterange','periode','period','rentang','rentangtanggal','periodedate','dateperiode','tanggalperiode','periodetanggal','rangeperiode'];
                if (in_array($c, $exact, true)) return true;
                foreach (['range','periode','period','rentang'] as $k) {
                    if (strpos($c, $k) !== false) return true;
                }
                return false;
            };
            // Isi tanggal dengan 2x percobaan format (display d-m-Y dulu,
            // lalu ISO Y-m-d bila RPT memakai param bertipe Date).
            $setDateParam = function ($param, $idx, $kind, $disp, $iso) use (&$paramHandled) {
                try {
                    $param->SetCurrentValue($disp);
                    $paramHandled[$idx] = true;
                    \Log::info("[DEBUG REPORT] ---> Berhasil Set Param {$kind}: {$disp}");
                    return true;
                } catch (\Exception $ex1) {
                    try {
                        $param->SetCurrentValue($iso);
                        $paramHandled[$idx] = true;
                        \Log::info("[DEBUG REPORT] ---> Berhasil Set Param {$kind} (format ISO): {$iso}");
                        return true;
                    } catch (\Exception $ex2) {
                        \Log::info("[DEBUG REPORT] Set Param {$kind} gagal: " . $ex2->getMessage());
                        return false;
                    }
                }
            };
            // Isi RANGE dengan beberapa percobaan format (Crystal COM rewel soal
            // format tanggal; tiap gagal dicoba format berikut, semua dicatat).
            $setRangeParam = function ($param, $idx, $tag) use ($startDt, $endDt, $dispStart, $dispEnd, &$paramHandled) {
                try {
                    $param->ClearCurrentValueAndRange();
                } catch (\Exception $ex) {
                    \Log::info("[DEBUG REPORT] Clear range #{$idx} gagal (lanjut): " . $ex->getMessage());
                }
                foreach (['m/d/Y', 'Y-m-d', 'd-m-Y'] as $fmt) {
                    $s = date($fmt, strtotime($startDt));
                    $e = date($fmt, strtotime($endDt));
                    try {
                        $param->AddCurrentRange($s, $e, 3);
                        $paramHandled[$idx] = true;
                        \Log::info("[DEBUG REPORT] ---> Berhasil Set Param Range ({$fmt}): {$s} s/d {$e}");
                        return true;
                    } catch (\Exception $ex) {
                        \Log::info("[DEBUG REPORT] AddCurrentRange {$fmt} gagal: " . $ex->getMessage());
                    }
                }
                // Terakhir: param string tunggal "01-01-2026 - 25-09-2026".
                try {
                    $param->SetCurrentValue($dispStart . ' - ' . $dispEnd);
                    $paramHandled[$idx] = true;
                    \Log::info("[DEBUG REPORT] ---> Berhasil Set Param Range (string): {$dispStart} - {$dispEnd}");
                    return true;
                } catch (\Exception $ex2) {
                    \Log::warning("[DEBUG REPORT] Set Param Range #{$idx} gagal total: " . $ex2->getMessage());
                    return false;
                }
            };
            // Isi param multi-nilai (selectBrand/selectProduct/selectCustomer):
            // tiap pilihan di-Add satu per satu; bila user pilih 'semua',
            // diisi label 'Semua' agar header tidak kosong.
            $setMultiParam = function ($param, $idx, $kind, array $values) use (&$paramHandled) {
                $vals = !empty($values) ? array_values($values) : ['Semua'];
                try {
                    $param->ClearCurrentValueAndRange();
                } catch (\Exception $ex) {
                    \Log::info("[DEBUG REPORT] Clear {$kind} #{$idx} gagal (lanjut): " . $ex->getMessage());
                }
                $ok = 0;
                foreach ($vals as $v) {
                    try {
                        $param->AddCurrentValue($v);
                        $ok++;
                    } catch (\Exception $ex) {
                        \Log::info("[DEBUG REPORT] AddCurrentValue {$kind} '{$v}' gagal: " . $ex->getMessage());
                    }
                }
                if ($ok > 0) {
                    $paramHandled[$idx] = true;
                    \Log::info("[DEBUG REPORT] ---> Berhasil Set Param {$kind}: {$ok} nilai");
                    return true;
                }
                \Log::info("[DEBUG REPORT] Param {$kind} #{$idx} tidak ada nilai yang masuk.");
                return false;
            };

            // Normalisasi daftar officer sekali untuk dipakai param + formula.
            $officersNorm = is_array($ao) ? $ao : [$ao];
            $officersNorm = array_values(array_filter(array_map(function ($v) {
                return trim((string) $v);
            }, $officersNorm), function ($v) {
                return $v !== '' && strtolower($v) !== 'null' && strtolower($v) !== 'pilih_officer';
            }));
            // 'all' yang tercampur nama asli (mis. ['all','Lindy']) harus gugur:
            // sebelumnya campuran ini dianggap "semua" sehingga filter hilang
            // dan AO lain bocor masuk laporan.
            $withoutAll = array_values(array_filter($officersNorm, function ($v) {
                return strtolower($v) !== 'all';
            }));
            if (!empty($withoutAll)) {
                $officersNorm = $withoutAll;
            }
            $isAllOfficer = empty($withoutAll);
            // Perluas alias (Kantor -> Kantor+Nia) agar konsisten dengan RPT.
            $expandedOfficers = [];
            foreach ($officersNorm as $off) {
                if (isset($officerAliasMap[$off])) {
                    $expandedOfficers = array_merge($expandedOfficers, $officerAliasMap[$off]);
                } else {
                    // cocokkan case-insensitive untuk alias key juga
                    $matched = false;
                    foreach ($officerAliasMap as $aliasKey => $aliasVals) {
                        if (strcasecmp($aliasKey, $off) === 0) {
                            $expandedOfficers = array_merge($expandedOfficers, $aliasVals);
                            $matched = true;
                            break;
                        }
                    }
                    if (!$matched) $expandedOfficers[] = $off;
                }
            }
            $expandedOfficers = array_values(array_unique($expandedOfficers));

            // Putaran 1: cocokkan by-name (exact). Setiap Set dibungkus
            // try/catch + format ganda via $setDateParam.
            for ($i = 1; $i <= $paramCount; $i++) {
                $param = $creport->ParameterFields->Item($i);

                // 1. BERSIHKAN NAMA: Hilangkan {? } supaya tinggal 'start_date' atau 'start'
                $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $param->Name));

                \Log::info("[DEBUG REPORT] Memproses Parameter #{$i}: '{$param->Name}' (dibersihkan jadi: '{$cleanName}')");

                if ($cleanName === 'selectbrand' || $cleanName === 'brand') {
                    // ── PARAMETER PILIHAN BRAND (multi-nilai) ──
                    $setMultiParam($param, $i, 'Brand', $brandsEff);
                } elseif ($cleanName === 'selectproduct' || $cleanName === 'product' || $cleanName === 'varian') {
                    // ── PARAMETER PILIHAN VARIAN/PRODUK (multi-nilai) ──
                    $setMultiParam($param, $i, 'Product', $variansEff);
                } elseif ($cleanName === 'selectcustomer' || $cleanName === 'customer') {
                    // ── PARAMETER PILIHAN CUSTOMER (multi-nilai) ──
                    $setMultiParam($param, $i, 'Customer', $customersEff);
                } elseif ($isOfficerParam($cleanName)) {
                    // ── PARAMETER OFFICER ──
                    $paramHandled[$i] = true;
                    $officerParamVal = count($expandedOfficers) > 0 ? $expandedOfficers[0] : '';
                    if (!empty($officerParamVal) && strtolower($officerParamVal) !== 'all') {
                        try {
                            $param->SetCurrentValue($officerParamVal);
                            \Log::info("[DEBUG REPORT] ---> Berhasil Set Param Officer: {$officerParamVal}");
                        } catch (\Exception $ex) {
                            \Log::info("[DEBUG REPORT] Skip Param Officer (mungkin multi-value): " . $ex->getMessage());
                        }
                    }
                } elseif ($isStartParam($cleanName) && !$isRangeParam($cleanName)) {
                    // ── PARAMETER TANGGAL AWAL ──
                    $setDateParam($param, $i, 'Start', $dispStart, $startDt);
                } elseif ($isEndParam($cleanName) && !$isRangeParam($cleanName)) {
                    // ── PARAMETER TANGGAL AKHIR ──
                    $setDateParam($param, $i, 'End', $dispEnd, $endDt);
                } elseif ($isRangeParam($cleanName)) {
                    // ── PARAMETER RANGE (Crystal range value: awal–akhir) ──
                    $setRangeParam($param, $i, 'Range');
                } else {
                    \Log::info("[DEBUG REPORT] Parameter tidak dikenali, dilewati pada putaran 1: '{$cleanName}'");
                }
            }

            // Putaran 2 (pengaman untuk RPT sales v1/v2/v3 dkk): param tanggal
            // yang luput dari putaran 1 (nama tak standar) tetap diisi agar
            // header periode tidak kosong. Param officer TIDAK PERNAH disentuh
            // di sini — hanya yang berbau tanggal.
            for ($i = 1; $i <= $paramCount; $i++) {
                if (!empty($paramHandled[$i])) continue;
                $param = $creport->ParameterFields->Item($i);
                $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $param->Name));
                if ($isOfficerParam($cleanName)) {
                    $paramHandled[$i] = true;
                    continue;
                }
                if ($cleanName === 'selectbrand' || $cleanName === 'brand') {
                    $setMultiParam($param, $i, 'Brand(fallback)', $brandsEff);
                } elseif ($cleanName === 'selectproduct' || $cleanName === 'product' || $cleanName === 'varian') {
                    $setMultiParam($param, $i, 'Product(fallback)', $variansEff);
                } elseif ($cleanName === 'selectcustomer' || $cleanName === 'customer') {
                    $setMultiParam($param, $i, 'Customer(fallback)', $customersEff);
                } elseif ($isRangeParam($cleanName)) {
                    $setRangeParam($param, $i, 'Range(fallback)');
                } elseif ($isEndParam($cleanName)) {
                    $setDateParam($param, $i, 'End(fallback)', $dispEnd, $endDt);
                } elseif ($isStartParam($cleanName)) {
                    $setDateParam($param, $i, 'Start(fallback)', $dispStart, $startDt);
                } else {
                    \Log::warning("[DEBUG REPORT] Parameter #{$i} '{$param->Name}' tidak dikenali sebagai tanggal/officer — dibiarkan kosong. Laporkan nama ini agar ditambahkan.");
                }
            }

            $creport->EnableParameterPrompting = false;

            // Fallback index-based (warisan RPT market: ParameterFields(2)=awal,
            // (3)=akhir). Hanya jalan bila kedua index itu belum tertangani
            // dan namanya bukan param officer — anti salah tembak.
            if (!empty($config['display_date_param']) && $paramCount >= 3) {
                foreach ([2 => [$dispStart, $startDt, 'Start'], 3 => [$dispEnd, $endDt, 'End']] as $idx => $cfg) {
                    if (!empty($paramHandled[$idx])) continue;
                    try {
                        $p = $creport->ParameterFields($idx);
                        $cn = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $p->Name));
                        if ($isOfficerParam($cn)) {
                            $paramHandled[$idx] = true;
                            continue;
                        }
                        $setDateParam($p, $idx, $cfg[2] . '(idx)', $cfg[0], $cfg[1]);
                    } catch (\Exception $ex) {
                        \Log::info("[DEBUG REPORT] Fallback idx{$idx} gagal: " . $ex->getMessage());
                    }
                }
            }
    
            // Cek defensif: filter officer via kolom officer hanya dipakai bila
            // kolom report_customer_type_brand.officer benar-benar ada di DB.
            // Kalau belum ada, dipakai fallback via other_address_id (tanpa
            // ALTER TABLE / Verify RPT) — lihat helper di bawah.
            $officerColumnExists = true;
            try {
                $officerColumnExists = \Schema::hasColumn('report_customer_type_brand', 'officer');
            } catch (\Exception $ex) {
                $officerColumnExists = true;
            }

            // Helper: ubah daftar nama officer -> daftar other_address_id
            // via master_customer_other_addresses. Mengembalikan array id string.
            $resolveOfficerAddressIds = function (array $officerNames) {
                try {
                    return DB::table('master_customer_other_addresses')
                        ->whereIn('officer', $officerNames)
                        ->pluck('id')
                        ->map(function ($v) { return trim((string) $v); })
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();
                } catch (\Exception $ex) {
                    \Log::warning('[DEBUG REPORT] Gagal resolve officer->address: ' . $ex->getMessage());
                    return [];
                }
            };

            // Helper: tambahkan filter officer ke $formula (by reference).
            // - Kolom officer (nama): dipakai bila ada (untuk market: hanya bila
            //   kolomnya benar-benar ada di DB, agar tidak error di Crystal).
            // - Dual ID (target penjualan): bila config punya officer_id_dual,
            //   tambahkan juga saringan other_address_id IN [...] (exact match
            //   dari DB, kebal beda case/spasi) agar AO lain tidak bocor.
            // - Fallback market tanpa kolom officer: hanya saringan ID.
            $applyOfficerFilter = function (&$formula) use ($config, $expandedOfficers, $officersNorm, $officerColumnExists, $resolveOfficerAddressIds) {
                \Log::info('[DEBUG REPORT] Officer setelah expand alias', [
                    'original' => $officersNorm,
                    'expanded' => $expandedOfficers,
                ]);
                $isMarketOfficerField = isset($config['officer_field'])
                    && strpos($config['officer_field'], 'report_customer_type_brand') !== false;
                $nameApplied = false;
                if (!empty($config['officer_field']) && (!$isMarketOfficerField || $officerColumnExists)) {
                    $officerList = implode("', '", $expandedOfficers);
                    $formula .= " AND {$config['officer_field']} IN ['$officerList']";
                    $nameApplied = true;
                }
                if (!empty($config['officer_address_field'])) {
                    $needIds = !$nameApplied || !empty($config['officer_id_dual']);
                    if ($needIds) {
                        $addressIds = $resolveOfficerAddressIds($expandedOfficers);
                        \Log::info('[DEBUG REPORT] Officer filter via other_address_id', [
                            'count' => count($addressIds),
                            'sample' => array_slice($addressIds, 0, 10),
                        ]);
                        if (!empty($addressIds)) {
                            $idList = implode("', '", $addressIds);
                            $formula .= " AND {$config['officer_address_field']} IN ['$idList']";
                        } else {
                            // Officer dipilih tapi tidak punya alamat: paksa kosong
                            // agar tidak jatuh kembali ke "semua AO".
                            $formula .= " AND 1 = 0";
                        }
                    }
                }
            };

            // Selection formula: tanggal selalu difilter; officer/brand/varian/
            // customer ditambahkan bila config menyediakannya dan user tidak pilih 'all'.
            // (Cabang force_date_formula dipertahankan untuk kompatibilitas, tapi
            //  sekarang ikut menerapkan filter officer — versi lama mengabaikannya
            //  sehingga "pilih Lindy tapi tercetak semua AO".)
            if (!empty($config['force_date_formula'])) {

                $formula = "({$config['date_field']}>=#$startDt# AND {$config['date_field']}<=#$endDt#)";

                if (!$isAllOfficer && !empty($expandedOfficers)) {
                    $applyOfficerFilter($formula);
                }

                \Log::info('[DEBUG REPORT] FINAL FORMULA (force_date) sebelum dikirim ke Crystal Report', [
                    'formula' => $formula,
                ]);

                $creport->RecordSelectionFormula = $formula;

            } elseif (!empty($config['date_field'])) {

                $formula = "({$config['date_field']} >= #$startDt# AND {$config['date_field']} <= #$endDt#)";

                if (!empty($config['needs_officer']) && !$isAllOfficer && !empty($expandedOfficers)) {
                    $applyOfficerFilter($formula);
                }
    
                if (!empty($brandsEff) && !empty($config['brand_field'])) {
                    $brandList = implode("', '", $brandsEff);
                    $formula .= " AND {$config['brand_field']} IN ['$brandList']";
                }
    
                if (!empty($variansEff) && !empty($config['varian_field'])) {
                    $varianList = implode("', '", $variansEff);
                    $formula .= " AND {$config['varian_field']} IN ['$varianList']";
                }
    
                if (!empty($customersEff) && !empty($config['customer_field'])) {
                    $customerList = implode("', '", $customersEff);
                    $formula .= " AND {$config['customer_field']} IN ['$customerList']";
                }
    
                // ⬅️ TAMBAHAN DEBUG: INI YANG PALING PENTING — formula final yang dieksekusi
                \Log::info('[DEBUG REPORT] FINAL FORMULA sebelum dikirim ke Crystal Report', [
                    'formula' => $formula,
                ]);
    
                $creport->RecordSelectionFormula = $formula;
            }
    
            $creport->ExportOptions->DiskFileName = $outputPath;
            $creport->ExportOptions->DestinationType = 1;
            // 31 = PDF, 36 = Excel formatted, 38 = Excel data-only
            $creport->ExportOptions->FormatType = $formatType;

            // ── SUPPRESS DIALOG "Excel Format Options" ──
            // Untuk format Excel (36/38), runtime menampilkan dialog opsi
            // bila properti Excel* belum diisi. Isi dengan nilai default di
            // sini agar export jalan tanpa interaksi. Tiap properti diisolasi
            // try/catch karena nama properti bisa beda antar versi runtime.
            if (in_array($formatType, [36, 38], true)) {
                $eo = $creport->ExportOptions;
                $excelDefaults = [
                    'ExcelUseConstantColumnWidth'        => false,
                    'ExcelConstantColumnWidth'            => 9.5,
                    'ExcelShowGridLines'                  => false,
                    'ExcelShowGridlines'                  => false,
                    'ExcelTabHasColumnHeadings'           => false,
                    'ExcelPageBreaks'                     => false,
                    'ExcelConvertDateToString'            => false,
                    'ExcelConvertDateValuesToString'      => false,
                    'ExcelMaintainRelativeObjectPosition' => false,
                    'ExcelMaintainColumnAlignment'        => false,
                    'ExcelExportAllPages'                 => true,
                    'ExcelUsePageRange'                   => false,
                    'ExcelUseWorksheetFunctions'          => false,
                    'ExcelUseFormatInDataOnly'            => false,
                    'ExcelExportImagesInDataOnly'         => false,
                ];
                foreach ($excelDefaults as $prop => $val) {
                    try {
                        $eo->$prop = $val;
                        \Log::info("[DEBUG REPORT] Set Excel option {$prop} = " . var_export($val, true));
                    } catch (\Exception $ex) {
                        // Properti tidak ada di runtime ini — abaikan.
                    }
                }
            }

            $creport->Export(false);
    
            $creport = null;
            $crapp = null;
    
        } catch (\Exception $e) {
            if (isset($creport)) $creport = null;
            if (isset($crapp)) $crapp = null;
            throw $e;
        }
    }

    public function getProductPack()
    {
        $results = DB::table('master_products')
            ->select(
                'id',
                'code AS product_code',
                'name AS product_name',
                'brand_name'   // ⬅️ TAMBAHAN: dibutuhkan untuk filter dependency Brand -> Varian di frontend
            )
            ->get();
        return response()->json($results);
    }
}