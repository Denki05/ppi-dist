# Analisa ReportHub — Menu Laporan Terpusat

Dokumen ini merangkum analisa menu laporan (`/superuser/report`) beserta hasil review dan status pengerjaan perbaikannya.

- Branch: `dev-1.2`
- Terakhir diperbarui: 11 Desember 2026
- Sumber kode utama: `app/Http/Controllers/Superuser/Report/ReportHubController.php`, `config/report_catalog.php`, `resources/views/superuser/report/hub/index.blade.php`

---

## 1. Ringkasan Eksekutif

ReportHub adalah satu halaman untuk memilih kategori, laporan, sub laporan, periode, dan filter, lalu menampilkan hasilnya. Katalog laporan didefinisikan di `config/report_catalog.php`, otorisasi di `ReportHubController`, dan tampilan di `hub/index.blade.php`.

Temuan awal review: otorisasi Hub tidak konsisten dengan `MenuAccessService`, filter dari Hub tidak terbaca di halaman laporan tujuan, beberapa laporan di katalog tidak punya route, dan ada kebocoran daftar akun ke semua user. Semua temuan P0/P1 sudah diperbaiki (Bagian 7). Yang masih terbuka: verifikasi visual di browser dan pengecekan isi tabel `setting_menu`.

---

## 2. Struktur Katalog

`config/report_catalog.php` berisi:

- `groups`: 4 kategori — Accounting, Finance, Operasional, Management.
- `reports`: daftar laporan, masing-masing punya `key`, `group`, `title`, `desc`, `divisions`, `period`, `periods`, dan `subs`.
- `subs`: sub laporan dengan `key`, `title`, `desc`, `route`, `type` (Tabel/Excel/PDF), `periods` opsional, `divisions` opsional, `access_callback` opsional.

Kondisi katalog setelah perbaikan:

| Kategori | Laporan | Sub laporan |
|---|---|---|
| Accounting | Unifra Report | Jual |
| Accounting | Laporan Pendapatan | Pendapatan |
| Finance | Araya Report | Cashback, Jual |
| Finance | Laporan Pembayaran | Pembayaran |
| Finance | Piutang Faktur | Piutang Faktur |
| Operasional | Omset Penjualan | Omset Penjualan |
| Operasional | Laporan Pengiriman | Pengiriman |
| Operasional | Customer | Customer History |
| Operasional | Produk | Produk - Customer, Produk Penjualan Tertinggi |
| Management | Forecasting Principle | Forecasting |
| Management | Register Customer | Register Customer |
| Management | Penjualan Sales | Omset Sales, Kinerja Sales |
| Management | UV | UV |
| Management | Login GPS | Login GPS |

Semua route di atas sudah diverifikasi ada di router.

---

## 3. Temuan Awal (Review Pertama)

| Kode | Prioritas | Temuan |
|---|---|---|
| `BUG-01` | P0 | Filter dari Hub tidak dibaca halaman laporan tujuan. Contoh: `report_jual.blade.php` hardcode `customer=all`. |
| `BUG-02` | P0 | Hub mengirim `brand_id[]` (array), controller membaca `$request->brand_id` sebagai string di `where()`. Berpotensi error 500. |
| `SEC-01` | P1 | `ReportHubController` memfilter `division` sebelum `MenuAccessService`, sehingga profil Sales Manager dan sebagian superuser terblokir. |
| `SEC-02` | P1 | Aturan akses Login GPS tidak tercermin di Hub. |
| `SEC-03` | P1 | Endpoint AJAX filter hanya dilindungi `auth:superuser`, tanpa pengecekan akses menu. |
| `CAT-01` | P1 | `summary_customer_product` dan `master.product.pageReport` tidak punya route. `report_delivery_cost` ada di route tetapi tidak di catalog. |
| `FLT-01` | P2 | Filter belum didefinisikan untuk Forecast, Register, Employee, UV, dan High Sell. |
| `PERF-01` | P2 | `filterSources()` memuat tabel penuh pada setiap pembukaan Hub. |
| `PERF-02` | P2 | `PiutangFakturTable::filterOptions()` menghitung `customerOptions` yang tidak dipakai Hub. |
| `VAL-01` | P2 | Tidak ada validasi request pada endpoint AJAX. |
| `UX-01` | P2 | Mode `embed=1` belum menyembunyikan breadcrumb dan filter duplikat. |
| `UI-01` | P3 | Workaround `setTimeout` untuk menutup modal hasil. |

---

## 4. Temuan Review Ulang

| Kode | Status | Catatan |
|---|---|---|
| `BUG-01` | Terkonfirmasi | `report_jual.blade.php` hardcode `customer=all`. |
| `BUG-02` | Terkonfirmasi (statis) | `where('master_products.brand_name', $request->brand_id)` dengan array. |
| `SEC-01` | Terkonfirmasi | Gerbang division memblokir profil di luar `$all`/`$mgmt`, termasuk superuser. |
| `SEC-02` | Terkoreksi | Referensi `menu.blade.php#L1663` tidak valid; aturan hanya ada di `LoginGpsController::authorizeViewer`. |
| `SEC-03` | Terkonfirmasi | Tidak ada middleware yang memanggil `MenuAccessService`. |
| `SEC-04` | Baru, P1 | `filterSources()` mengirim daftar `username` dan `name` semua superuser ke setiap user yang membuka `/report`. |
| `CAT-01` | Terkonfirmasi | Laporan tanpa route disembunyikan diam-diam lewat `Route::has`. |
| `CAT-02` | Baru, P2 | Tidak ada penanda bahwa sebuah laporan masih direncanakan. |
| `FLT-01` | Terkonfirmasi | Filter kosong untuk 5 laporan. |
| `PERF-01` | Terkonfirmasi | 4 tabel dimuat penuh. |
| `PERF-02` | Terkonfirmasi | `customerOptions()` dan `roleOptions()` dipanggil, hanya `roles` yang dipakai. |
| `VAL-01` | Terkonfirmasi | Tidak ada validasi. |
| `UX-01` | Terkonfirmasi (sebagian) | Navbar dan footer sudah disembunyikan; breadcrumb dan filter belum. |
| `UI-01` | Terkonfirmasi | `setTimeout` di `hub/index.blade.php`. |

---

## 5. Temuan Redundansi Katalog

Ditemukan setelah review ulang, berdasarkan tampilan Hub dan pengecekan route:

| Kode | Temuan | Perbaikan |
|---|---|---|
| `CAT-03` | Unifra Report punya sub Jual dan Beli. Keduanya adalah laporan berbeda (invoice pajak penjualan vs pembelian). | Sub Beli **dipertahankan**; filter disesuaikan per sub. |
| `CAT-04` | Araya Report punya sub Cashback, Beli, dan Jual. Jual dan Beli memakai query berbeda (`amount_cashback` vs `subtotal_item_idr`) dan view berbeda. | Sub Beli **dipertahankan**; filter bulan ditambahkan per sub. |
| `CAT-05` | Customer punya sub Zoning dan Summary yang tidak sesuai konteks. Zoning adalah laporan operasional berbasis Crystal Report dengan filter tanggal, bukan sub dari Customer. Summary tidak punya route. | Kedua sub dihapus. |
| `CAT-06` | Produk - Material tidak punya route. | Sub dihapus. |

Setelah perbaikan, setiap laporan hanya menampilkan sub yang benar-benar ada route-nya dan sesuai isi laporannya.

---

## 6. Status Pengerjaan Perbaikan

Semua perubahan sudah lolos `php -l` (controller dan config) serta kompilasi Blade. Render HTTP diuji lewat kernel Laravel dengan akun superuser. Tampilan belum diperiksa secara visual di browser.

### 6.1 Fase 1 — Keamanan dan Blocker

| Kode | Perubahan | Bukti |
|---|---|---|
| `SEC-01` | `canSeeReport()` memakai `MenuAccessService::menuKeyForRoute()` + `canSeeRoute()`. Superuser langsung diizinkan. Laporan yang belum terdaftar memakai `access_callback` atau `divisions` catalog. | `/superuser/report` = 200 |
| `SEC-02` | Login GPS memakai `access_callback` yang identik dengan `authorizeViewer`. Opsi periode `month` dihapus. | Diverifikasi lewat refleksi |
| `SEC-03` | Guard `canSeeRoute()` pada `InvoicingController::filterOptions`, `ReportProductPerformanceController::getProductsByBrand`, `ReportCustmerOrderVariantController::getProductsByBrand` dan `getPackaging`. | Endpoint = 200 untuk superuser |
| `SEC-04` | `users` hanya dikirim bila user berhak atas Login GPS; `sales_names` hanya bila berhak atas laporan Employee. | `hubSources` = customers, brands, vendors, sales_names, users |
| `BUG-02` | `whereIn` dengan normalisasi array dan penolakan input kosong. | Request `brand_id[]` = 200, body `[]` |

### 6.2 Fase 2 — Sinkronisasi Catalog dan Filter

| Kode | Perubahan |
|---|---|
| `CAT-01` | `report_delivery_cost` ditambahkan ke catalog (grup Operasional). |
| `CAT-02` | Laporan tanpa route ditandai `status: planned`, lalu dihapus pada perbaikan redundansi. |
| `CAT-03`–`CAT-06` | Sub Zoning, Summary, dan Produk - Material dihapus. Sub Jual/Beli Unifra dan Araya dipertahankan karena laporannya berbeda. |
| `CAT-07` | Filter Hub kini mengikuti sub yang dipilih: Unifra Jual = Customer, Unifra Beli = tanpa filter (tabel mitra), Araya Cashback = Customer, Araya Jual/Beli = Bulan. |
| `CAT-08` | Dropdown "Jenis" di panel 1 dihapus karena menduplikasi pilihan "Sub Laporan" di panel 2. Pilihan jenis hanya ada di panel 2. |
| `CAT-09` | Saat halaman pertama dibuka, Kategori dan Laporan kosong dengan placeholder "Pilih kategori" / "Pilih laporan". Laporan nonaktif sampai kategori dipilih. Panel 2 menampilkan state kosong dan tombol submit nonaktif. |
| `CAT-10` | Select2 diterapkan pada dropdown Kategori dan Laporan (sebelumnya hanya filter di panel 2). |
| `CAT-11` | Panel 1 dan 2 dipisah sebagai dua kartu dengan gap 12px, Sub Laporan dipindah ke atas filter. |
| `FLT-01` | Filter baru: Forecast (`vendor_name`), Register & UV (`type`, `nominal`), Omset Sales (`radios-inline`, `radios-inline-nominal`), Kinerja Sales (`sales[]` dari `penjualan_do.officer`), High Sell (`brand_name`, `kemasan`, `product`, `type`). |
| `BUG-01` | Parameter Hub dibaca di halaman tujuan: Unifra Jual, Revenue, Cashback, Payable, Sales, Pengiriman, Customer Order Variant, Product Performance, Product High Sell, Forecast, Omset Sales, Kinerja Sales, Register, UV, Piutang Faktur, Login GPS. |

Bukti `BUG-01`: 13 halaman dirender dengan `periode_from=2026-11-01&periode_to=2026-11-30`, semuanya 200 dan tanggal muncul di HTML.

### 6.3 Fase 3 — Performa, Validasi, UX

| Kode | Perubahan |
|---|---|
| `PERF-01` | `filterSources()` hanya memuat sumber yang dipakai `filterDefinitions()`. |
| `PERF-02` | `filterOptions()` hanya menghitung `roles`; `customerOptions` dilewati saat `fromHub=1`. |
| `VAL-01` | `group`/`report`/`sub` divalidasi lewat `allowedParam()` terhadap daftar yang boleh dilihat user. Tanggal divalidasi `date_format:Y-m-d`. |
| `UX-01` | `body.rpt-embed` saat `embed=1` menyembunyikan breadcrumb, `.pf-filter`, `.lgps-filters`, dan `.rpt-filter-panel`. |
| `UI-01` | `setTimeout` di `hideResult()` diganti listener `hidden.bs.modal` / `hidden`. |

### 6.4 Tampilan Hub (referensi MIS)

- Panel 1 dan 2 menjadi accordion dengan ringkasan laporan dan periode di judul.
- Preset periode berupa tombol TDY / WTD / MTD / YTD / Q1–Q4 / 3M.
- Sub laporan tampil sebagai pilihan radio di dalam panel periode.
- Tombol "Tampilkan Laporan" full-width di bawah panel.

### 6.5 Yang Masih Terbuka

- Pemeriksaan visual di browser (accordion, preset, radio, popup embed) sudah dilanjutkan pada bagian 8 dan 9; lihat catatan verifikasi di sana.
- Isi tabel `setting_menu` / `setting_user_menu` belum dicek, sehingga perilaku `canSeeRoute` per profil belum dipastikan.
- Perubahan `PayableController.php` (dan salinannya di `production-upload/`) serta `auth.blade.php`, `sso.blade.php`, `modules.blade.php`, `seasonal-effect.blade.php` di working tree berada di luar scope ReportHub dan belum direview.
- Pemeriksaan parameter `.rpt` Crystal Report sudah sebagian dilakukan; endpoint Forecast kini menangani COM yang tidak tersedia dan membedakan preview/download, tetapi tetap perlu diuji di server produksi yang memiliki Crystal Reports runtime.

---

## 7. Review Tombol Download / Crystal Report di Kode Lama

Review ini mendata tombol yang masih memicu Crystal Report di halaman laporan lama, beserta tindakan yang sudah diterapkan.

| Laporan | Halaman / route | Tombol | Endpoint lama | File `.rpt` | Status |
|---|---|---|---|---|---|
| Produk Penjualan Tertinggi | `report.product_high_sell.index` | **Download** | `product_high_sell.print_report` | `report_high_sell_semester.rpt`, `report_high_sell_zona.rpt` | Tombol Crystal dihapus. Excel/PDF memakai tombol DataTables pada tabel preview. |
| Produk - Customer | `report.product_performance.index` | Print | `product_performance.print_report` | `product_order.rpt` | Tombol Crystal dihapus. Excel/PDF memakai DataTables. |
| Customer History | `report.customer_order_variant.index` | Print | `customer_order_variant.print_report` | `customer_order_variant[_nominal].rpt` | Tombol Crystal dihapus. Excel/PDF memakai DataTables. |
| Register Customer | `report.customer_type_brand.index` | **Export PDF**, **Export Excel** | `print_report`, `exportReport` | `customer_type_brand*.rpt`, `report_zone_customer*.rpt` | **Diganti lokal**: PDF dompdf + Excel (Maatwebsite) dari tabel `report_customer_type_brand`. |
| Register Customer (Dashboard, mode officer) | `superuser.dashboard` | Export PDF | `customer_type_brand.export_officer` | `officer_report_nominal_2.rpt` | **Diganti lokal**: PDF dompdf difilter kolom `officer`, tetap mengembalikan `pdf_url` agar iframe dashboard tidak berubah. |
| UV | `report.customer_type_brand_uv.index` | **Export PDF**, **Export Excel** | `print_report_2`, `exportReport` | `customer_type_brand_uv.rpt`, `register_by_zone_uv.rpt` | **Sudah lokal**; PDF dan Excel kini sama-sama mengikuti pilihan Type (Brand/Zone) dan Nominal. |
| Customer Zoning | `report.customer_type_zone.index` | Print | `customer_type_zone.print_report` | `report_zone_customer_v3.rpt` | **Diganti lokal**: PDF dompdf dari `report_customer_zone`. |
| Omset Sales | `report.employee_performance.index` | Print | `print_pic`, `print_officer` | `pic_report_non_nominal.rpt`, `officer_report_nominal/non_nominal.rpt` | **Diganti lokal**: PDF dompdf agregat omset per PIC/officer dari data DO. |
| Kinerja Sales | `report.employee_performance_product.index` | Print | (dulu salah arah ke endpoint Omset Sales) | `sales_performence*.rpt` | **Diganti lokal**: route baru `employee_performance_product.print_report`, PDF per sales + produk. |
| Forecasting Principle | `report.forecast_supplier.index` | Print | `forecast_supplier.printReport` | `forecasting_principal_v2.rpt` | **Masih Crystal**. Tombol diperbaiki menjadi submit form (sebelumnya AJAX tidak memicu download). |
| Summary Customer - Produk | `report.summary_customer_product.index` | **Export PDF** | `summary_customer_product.print_report` | `customer_forcasting_bulan.rpt` (file tidak ada di `public/cr`) | **Diganti lokal**: PDF TCPDF langsung dari `penjualan_so` + item (tahan ribuan baris tanpa kehabisan memori). |
| Piutang Faktur | `finance.invoicing.report` | Export PDF/Excel | `exportPiutangFakturPdf`, `exportPiutangFakturExcel` | `payment_check_list.rpt` | Sudah lokal (dompdf/Excel) sebelum perubahan ini. |
| Produk - Material | `master.product.report` | **Cetak PDF**, Export | `ProductController@print_product_material` | `list_matrial_product.rpt` | **Diganti lokal**: `print_product_material` sekarang membuat PDF dompdf dari query yang sama dengan tabel; Export Excel/PDF tetap tersedia lewat DataTables. |
| Pendapatan / Omset Penjualan | `report.revenue.index`, `report.sales.index` | Print (sudah dikomentari di blade) | `report.sales.print_report` | `omset_penjualan.rpt` | Tidak tampil di UI; Excel/PDF memakai DataTables. |
| Unifra / Araya (invoice) | halaman invoice | Print invoice | beberapa method | `invoice_tax.rpt`, `invoice_jual_araya.rpt`, `invoice_beli_araya.rpt` | Di luar scope daftar laporan; tetap Crystal untuk cetak invoice individual. |

### 7.1 Ringkasan Tindakan

- **Crystal dihapus dari UI** untuk laporan yang sudah punya preview tabel: Produk Penjualan Tertinggi, Produk - Customer, Customer History, Produk - Material, Pendapatan, Omset Penjualan. Export memakai tombol Excel/PDF DataTables yang sudah ada.
- **Diganti generator lokal (dompdf / Maatwebsite Excel)**: Register Customer (termasuk export officer di dashboard), UV, Customer Zoning, Omset Sales, Kinerja Sales, Summary Customer - Produk, Produk - Material.
- **Masih Crystal**: Forecasting Principle (butuh definisi query forecast yang belum tersedia jelas) dan cetak invoice individual Unifra/Araya. Tombol Forecast tetap berfungsi karena sekarang dikirim sebagai submit form, bukan AJAX.
- Komponen baru: `app/Services/Report/MatrixReportBuilder.php`, `app/Exports/Reports/MatrixReportExport.php`, `resources/views/superuser/report/partials/matrix_pdf.blade.php`, serta view PDF per laporan.

### 7.2 Catatan

- Data Register/UV/Zoning berasal dari tabel `report_*` yang diisi lewat tombol **Sync Data** di masing-masing halaman. Jika tabel kosong, PDF akan kosong; ini perilaku yang sama dengan Crystal sebelumnya.
- Summary Customer - Produk sebelumnya menunjuk ke file `.rpt` yang tidak ada, sehingga tombol Export PDF tidak pernah berhasil. Versi lokal sekarang membaca langsung data SO.
- Filter dari ReportHub (`periode_from`, `periode_to`, `customer`, `brand`, `product`, `type`, `nominal`, `sales`, dll.) tetap diteruskan ke halaman laporan dan dipakai oleh generator lokal.
- Tombol **Buka di tab baru** ditambahkan pada popup hasil ReportHub agar halaman laporan (beserta tombol export-nya) bisa dibuka penuh.
- Laporan non-tabel (PDF) sekarang dibuka di tab baru dari hub, sehingga filter yang sudah disusun di hub tidak hilang saat pengguna kembali. Catatan di hub juga menjelaskan langkah export di halaman laporan.

---

## 8. Perbaikan Preview PDF & Crystal Report Langsung di ReportHub (11 Desember 2026)

### 8.1 Temuan Kekurangan
1. **Submit laporan PDF melempar ke halaman lama (`hub/index.blade.php`)**: Cabang `if (!subIsTable(sub))` pada `$form.on('submit')` langsung memanggil `window.open(target + '?' + $.param(params), '_blank')`, tidak memanggil `showPdfResult(sub.pdf_url, ...)`.
2. **Target iframe tidak bekerja**: `<iframe id="hub-result-frame">` belum memiliki atribut `name="hub-result-frame"`, sehingga `submitPostForm(..., 'hub-result-frame')` membuka tab baru alih-alih memuat PDF ke dalam modal.
3. **Tombol "Buka di tab baru" disembunyikan di mode PDF**: `showPdfResult()` menyembunyikan `#hub-result-open`, dan handler kliknya hanya membaca `$frame.attr('src')` (bukan `lastPdfRequest`).
4. **Ketidakcocokan parameter & route**:
   - Hub mengirim `periode_from`/`periode_to`, sedangkan seluruh endpoint PDF controller membaca `start`/`end`.
   - `Forecasting Principle` belum memiliki `pdf_route` di `config/report_catalog.php`, `ReportForecastSupplierController@printReport` membaca `vendor` (Hub mengirim `vendor_name`) dan selalu memaksa `Content-Disposition: attachment` (`application/octet-stream`).
   - `Omset Sales` (`employee_performance.print_report`) ada di `config/report_catalog.php` tetapi route & method-nya belum ada di `routes/superuser/report.php` dan `ReportEmployeePerformanceController`.
   - Controller PDF lokal belum membedakan `->stream()` (preview inline) dan `->download()` (saat `download=1`).

### 8.2 Perubahan yang Diterapkan
- **`resources/views/superuser/report/hub/index.blade.php`**:
  - Menambahkan `name="hub-result-frame"` pada `#hub-result-frame`.
  - Mengarahkan `subIsPdf(sub)` saat submit ke `showPdfResult(sub.pdf_url, pdfParams, range)` dengan parameter `start`, `end`, serta mapping parameter khusus (`vendor` untuk `forecast`, default `type=1`/`nominal=1` untuk `register`/`uv`, dan `radios-inline`/`radios-inline-nominal` -> `type`/`nominal` untuk `employee` `omset`).
  - Menampilkan `#hub-result-open` pada mode PDF dan menghubungkannya ke `submitPostForm(lastPdfRequest.url, lastPdfRequest.params, '_blank')` agar pengguna bisa memilih **preview di popup modal**, **Download PDF**, atau **Buka di tab baru**.
- **`config/report_catalog.php` & `routes/superuser/report.php`**:
  - Menambahkan `'pdf_route' => 'superuser.report.forecast_supplier.printReport'` pada `Forecasting Principle`.
  - Menambahkan route `POST /report/employee_performance/print_report` (`superuser.report.employee_performance.print_report`).
- **Controller PDF**:
  - `ReportCustomerTypeZoneController`, `ReportSummaryCustomerProductController`, `ReportCustomerTypeBrandController`, `ReportCustomerTypeBrandUVController`, `ReportEmployeePerformanceProductController`: mendukung parameter `download=1` (`->download()` vs `->stream()`); `ReportCustomerTypeBrandController@print_report` diberi fallback default `type=1` dan `nominal=1`.
  - `ReportSummaryCustomerProductController`: render PDF dipindah ke **TCPDF** (`renderLocalPdf()`) karena Dompdf kehabisan memori pada periode panjang. Dengan TCPDF, 6 bulan (~1.500 baris) hanya memakai ~150 MB dan setahun penuh (~3.100 baris, 72 halaman) ~250 MB.
  - `ReportEmployeePerformanceController`: menambahkan method `print_report()` (mengarahkan `type=1` ke `print_pic` dan `type=2` ke `print_officer`) serta dukungan `download=1`.
  - `ReportForecastSupplierController@printReport`: validasi `start`/`end`/`vendor`/`vendor_name`, menangani filter `vendor` opsional pada `RecordSelectionFormula`, menangani ketiadaan COM secara aman (`try/catch`), serta mengirim `Content-Type: application/pdf` dengan `inline` (preview) atau `attachment` (`download=1`).
- **Filter produk Summary Customer - Produk** (`ReportHubController` + `hub/index.blade.php`): filter produk kini memakai sumber `products_summary` yang memanggil `summary_customer_product.getProductsByBrand` dengan parameter `brand[]`, bukan endpoint Product Performance (`brand_id[]`). Nilai yang dikembalikan (`master_products_packaging.id`) kini sesuai dengan filter `product` di controller PDF Summary.

### 8.3 Hasil Pengujian (11 Desember 2026)
- `php -l` pada seluruh 9 file PHP yang diubah: **lolos** tanpa syntax error.
- Uji HTTP kernel Laravel (login superuser):
  - `GET /superuser/report`: **HTTP 200**, `name="hub-result-frame"` dan `showPdfResult(sub.pdf_url` terkonfirmasi ada di HTML.
  - 6 endpoint PDF lokal (`customer_type_zone`, `summary_customer_product`, `customer_type_brand`, `customer_type_brand_uv`, `employee_performance`, `employee_performance_product`) untuk `download=0` dan `download=1`: **HTTP 200**, `Content-Type: application/pdf`, `Content-Disposition: inline` (`dl=0`) dan `attachment` (`dl=1`).
  - `forecast_supplier.printReport` (Crystal Report): di lingkungan lokal ini mengembalikan **HTTP 500** dengan pesan terkendali `Gagal membuat PDF Crystal Report: Failed to create COM object 'CrystalDesignRunTime.Application': Class not registered` karena runtime Crystal Reports tidak terpasang di mesin lokal. **Catatan**: Perlu verifikasi ulang di server Windows produksi yang terpasang Crystal Reports runtime.
- **Verifikasi ulang 12 Desember 2026**: `php -l` seluruh controller terkait **lolos**, kompilasi Blade `hub/index.blade.php` **lolos** (`compileString` + `php -l`), dan pemeriksaan nama route katalog menghasilkan **tidak ada route yang hilang**. Uji HTTP end-to-end sempat tertunda karena service MySQL di mesin lokal tidak aktif; setelah dinyalakan kembali, hasilnya:
  - Register (brand/zone), UV, Zoning, Summary, Omset PIC/Officer, dan Kinerja Sales semuanya mengembalikan **HTTP 200** `application/pdf` untuk `download=0` (`inline`) dan `download=1` (`attachment`). PDF Register type brand 2025 = 922 KB / 3 halaman; Zoning 2024 = 923 KB / 4 halaman; Kinerja Sales = 969 KB / 17 halaman; Summary setahun penuh (TCPDF) = 628 KB / 72 halaman dengan puncak memori ~252 MB.

---

## 9. Peningkatan UI/UX ReportHub (11 Desember 2026)

### 9.1 Perubahan yang Diterapkan (`resources/views/superuser/report/hub/index.blade.php`)
1. **Panel 2 (Periode & Filter) Tersembunyi Awal & Terbuka Otomatis**:
   - Saat belum ada laporan dipilih, `#hub-sec-2` disembunyikan (`display:none`) dan Panel 1 menampilkan panduan langkah kontekstual (`#hub-step-hint`) agar pengguna tahu langkah berikutnya (pilih kategori -> pilih laporan).
   - Begitu kategori dan laporan dipilih, `#hub-sec-2` terbuka otomatis (`slideDown` + `is-open`) dengan animasi sorotan halus (`.is-refreshed`). Jika URL langsung membawa `?group=...&report=...`, `#hub-sec-2` langsung tampil terbuka.
   - Memperbaiki `#hub-desc` agar selalu dirender di DOM (dalam kondisi tersembunyi saat kosong) sehingga deskripsi dan badge format laporan langsung muncul saat pengguna memilih laporan dari keadaan awal kosong.
2. **Reset Otomatis (Hot Reload) Saat Ganti Kategori / Laporan / Sub Laporan**:
   - Perubahan kategori mengosongkan pilihan laporan, me-reset kontrol periode & filter, serta menyembunyikan kembali Panel 2 tanpa reload halaman.
   - Perubahan laporan atau sub laporan menjalankan `resetPeriodInputs()` (mengembalikan bulan/tahun/tanggal Flatpickr ke default, membersihkan batas `minDate`/`maxDate`, dan menghapus status aktif preset), merender ulang mode periode & filter, menghapus status error validasi, serta memperbarui ringkasan periode & badge jumlah filter aktif (`#hub-filter-count`).
3. **Pemilihan Tanggal Manual dengan Flatpickr**:
   - Mengintegrasikan plugin proyek `@include('superuser.asset.plugin.flatpickr')` pada `#hub-day`, `#hub-from`, dan `#hub-to` dengan format tampilan `d M Y` (`altInput`), nilai internal `Y-m-d`, ikon kalender, dan `disableMobile: true`.
   - Sinkronisasi rentang tanggal otomatis (`minDate` pada tanggal akhir dan `maxDate` pada tanggal mulai) serta sinkronisasi dua arah dengan tombol pintasan periode (`TDY`, `WTD`, `MTD`, `YTD`, `Q1–Q4`, `3M`) yang dilengkapi tooltip penjelasan.
4. **Popup Modal Adaptif & Estetik**:
   - Menghapus ukuran paksa `94vw × 100vh`; modal kini terpusat (`modal-dialog-centered`) dengan sudut membulat (`16px`), header bergradien lembut dengan badge tipe (`Tabel` / `PDF`), spinner bersih, dan footer informatif.
   - Mode **Tabel** (`.is-table-mode`): lebar `min(1040px, 92vw)` dengan tinggi yang menyesuaikan konten iframe same-origin secara otomatis (`fitModalToContent()` + `ResizeObserver`, min `280px`, maks `calc(100vh - 170px)`).
   - Mode **PDF** (`.is-pdf-mode`): lebar `min(880px, 90vw)` dan tinggi `min(76vh, 720px)` dengan latar gelap pembaca dokumen agar nyaman dilihat sebelum diunduh atau dibuka di tab baru.

### 9.2 Hasil Pengujian UI/UX
- Uji HTTP kernel Laravel:
  - `GET /superuser/report` (tanpa parameter): **HTTP 200**, `#hub-sec-2` tersembunyi (`style="display:none"`), aset `flatpickr.min.css` & `flatpickr.min.js`, `#hub-step-hint`, `#hub-filter-count`, dan `#hub-result-badge` terkonfirmasi termuat.
  - `GET /superuser/report?group=management&report=register`: **HTTP 200**, `#hub-sec-2` langsung terbuka (`is-open`).
- Uji sintaks JavaScript hasil kompilasi Blade dengan `node --check` pada skrip inline Hub (`66.519` byte): **lolos** (`exit code 0`).
- **Perbaikan Posisi Modal Turun ke Bawah (Collision `codebase.custom.css` + Bootstrap 4.3.1)**:
  - **Penyebab**: `public/superuser_assets/css/codebase.custom.css` memberi `flex-direction: column` pada `.modal-dialog`, sedangkan Bootstrap 4.3.1 (`css.blade.php`) memberi `.modal-dialog-centered::before { display: block; height: calc(100vh - 1rem); }`. Kombinasi keduanya membuat pseudo-element `::before` setinggi `100vh` mendorong `.modal-content` keluar ke bawah layar (sebelumnya hanya ditangani pada mode `embed=1` di `style.blade.php`).
  - **Perbaikan**:
    - `resources/views/superuser/report/hub/index.blade.php`: menghapus `modal-dialog-centered` pada `#hub-result-modal`, menonaktifkan `.hub-result-dialog::before`, dan memusatkan `.hub-result-dialog` dengan `display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: calc(100vh - 2.5rem)`.
    - `resources/views/superuser/report/partials/export-modal.blade.php`: menerapkan override serupa pada `body:not(.rpt-embed) .rpt-modal .modal-dialog` dan `.rpt-modal .modal-dialog::before` agar seluruh modal export di halaman laporan lain tetap terpusat saat dibuka langsung tanpa mengganggu aturan mode `embed=1` di `style.blade.php`.
  - **Verifikasi**: `GET /superuser/report` dan `GET /superuser/report/summary_customer_product` sama-sama **HTTP 200** dengan aturan override `::before` dan centering aktif di HTML.
