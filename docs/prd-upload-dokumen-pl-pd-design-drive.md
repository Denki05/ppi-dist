# PRD — Upload Dokumen PL / PD ke Design Drive dari Menu Utilitas

Dokumen kebutuhan produk dan teknis untuk fitur unggah dokumen pendukung (Price List dan Product List) dari modul Transaksi ke Design Drive.

- Branch: `dev-1.2`
- Status: **Implemented rev.8** — fitur sudah diimplementasikan di `ppi-dist` dan terintegrasi dengan endpoint upload Design Drive. Sejak rev.6 fitur dipindah dari Master Product ke menu Utilitas dengan akses per-user. Sudah live di production (lihat 1.4). Belum di-commit saat dokumen ini diperbarui.
- Terakhir diperbarui: 23 Desember 2026 (review kode ulang)
- Pemilik kebutuhan: Admin Sales & Finance
- Rujukan kode ppi-dist: `app/Http/Controllers/Superuser/Master/ProductController.php`, `resources/views/superuser/master/product/index.blade.php`, `config/modules.php`, `app/Services/ModuleSsoService.php`, `app/Http/Controllers/ProductAssetsController.php`, `config/access_matrix.php`
- Rujukan kode designDrive: `C:\xampp\htdocs\designDrive` — `routes/api.php`, `routes/drive.php`, `app/Http/Controllers/ApiFolderController.php`, `app/Http/Controllers/Api/FolderController.php`, `app/Http/Controllers/Api/UploadController.php`, `app/Http/Controllers/DriveController.php`, `app/Support/ModuleSso.php`
- Rujukan implementasi: `config/design_drive.php`, `app/Services/DesignDrive/DesignDriveClient.php`, `app/Services/DesignDrive/ProductDocumentService.php`, `app/Http/Controllers/Superuser/Utility/ProductDocumentController.php`, `resources/views/superuser/utility/product_document/index.blade.php`, `public/js/superuser/utility/product-documents.js`

---

## 1. Ringkasan Eksekutif

Saat ini Price List (PL) dan Product List (PD) dibuat dari menu **Master › Product › List** lewat tombol **Print PL / PD**, lalu file PDF-nya diunduh ke komputer masing-masing user. File yang sama juga harus ada di Design Drive pada folder `01_PRODUCTS/04_PL_GCF` dan `01_PRODUCTS/05_PL_SENSES` agar tim design, sales, dan finance memakai versi yang sama. Perpindahan file dari unduhan lokal ke Design Drive dilakukan manual, sehingga versi yang beredar mudah berbeda dan tidak ada catatan siapa mengunggah apa.

Fitur yang diusulkan: halaman **Utilitas › Dokumen PL / PD** di menu Utilitas (bukan Master Product) yang dapat diakses user tertentu lewat izin menu per-user. Admin Sales (Putri) dapat mengunggah file PL/PD langsung ke folder Design Drive yang benar, melihat file yang sedang aktif, dan menggantinya bila ada revisi tanpa membuka akses data master. Finance Kasir (Stefani) belum diberi akses dokumen sampai kebutuhan dokumen pendukung (COA/MSDS, dll.) ditetapkan.

Keputusan penting yang direkomendasikan di dokumen ini: **user tidak memilih folder secara manual**. Folder ditentukan sistem dari kombinasi brand + jenis dokumen, sehingga tidak ada risiko salah simpan. Detail ada di Bagian 8.

### 1.1 Hasil verifikasi repo designDrive (21 Des 2026)

Repo `C:\xampp\htdocs\designDrive` sudah diperiksa langsung. Empat temuan mengubah asumsi draft pertama:

| Temuan | Dampak pada PRD |
|---|---|
| Folder tujuan **sudah ada** di disk: `storage/app/MARKETING_ASSETS/01_PRODUCTS/04_PL_GCF` dan `05_PL_SENSES`, masing-masing sudah berisi PDF PL dan PD | Tidak perlu membuat folder; path di PRD dikoreksi menjadi UPPERCASE |
| **PL dan PD berada di folder yang sama** (`04_PL_GCF` menampung `GCF-price_list20260401.pdf` dan `GCF-product_list20260401.pdf`) | Pertanyaan "nama folder PD" terjawab: tidak ada folder PD terpisah |
| **Belum ada endpoint upload PDF** (pada saat verifikasi 21 Des; **kini sudah ada** — lihat 1.2). Satu-satunya upload lama (`drive.marketing.upload`) adalah route web session+CSRF dengan allowlist `jpg,jpeg,png,webp,mp4,mov,avi,mkv` | Kontrak `POST /api/upload` diperlukan dan sudah diimplementasikan di `UploadController@upload` |
| `/api/list` dan `/api/file` **tanpa autentikasi**, dan `MODULE_SSO_KEY` belum ada di `.env` designDrive | Menjadi risiko keamanan dan blocker uji lokal yang harus dicatat |

Konsekuensi jadwal: pekerjaan sisi Drive menjadi lebih kecil dari perkiraan awal (folder siap, pola upload dan helper path-guard sudah ada), tetapi satu endpoint baru tetap wajib dibuat sebelum Fase 3.

### 1.2 Status implementasi (22 Des 2026)

| Area | Status | Keterangan |
|---|---|---|
| Halaman Dokumen PL / PD di menu Utilitas | **Selesai** | Menu top-level **Utilitas › Dokumen PL / PD** (route `superuser.utility.product_document.*`), halaman penuh dengan UI/UX modern; tombol/modal di Master › Product › List dihapus. Tombol Print PL / PD tetap di Master Product. |
| 8 slot dokumen | **Selesai** | GCF, Senses, PPI FF, PPI NON FF × PL & PD |
| Endpoint `POST /api/upload` di designDrive | **Selesai** | `UploadController@upload` — HMAC `MODULE_SSO_KEY`, allowlist `pdf`, maks 20 MB, `Cache::forget` |
| Integrasi unggah dari ppi-dist | **Selesai** | `DesignDriveClient@upload`, path relatif terhadap `01_PRODUCTS` |
| Versioning tanpa hapus | **Selesai** | Upload selalu `replace=0`; nama sama dibuat unik `_1`, `_2`; versi lama tetap di Drive dan riwayat |
| Deteksi file aktif dari Drive | **Selesai** | `ProductDocumentService@syncActiveFromDrive` — file terbaru per jenis dokumen otomatis jadi aktif |
| Pratinjau / unduh file aktif & versi lama | **Selesai** | Route ber-auth `download` dan `downloadFile`; file aktif memakai `{slot_key}/file?name=` (langsung dari Drive, tanpa bergantung row DB) |
| Fitur hapus dokumen | **Dibatalkan** | Route, controller (destroy/deleteProfiles/can_delete), service (deactivate/prune), dan UI dihapus |
| Audit log unggah/ganti | **Selesai** | `LogActivity::addToLog` pada setiap upload |

Catatan lingkungan: `MODULE_SSO_KEY` di `.env` `designDrive` lokal sempat kosong (uji upload mengembalikan `503 SSO_KEY_MISSING`); sudah disamakan dengan `MODULE_SSO_KEY` di `ppi-dist` sehingga unggahan lokal berjalan normal (terverifikasi 22 Des 2026). File di folder Drive lokal sudah berisi nama bertanggal terbaru seperti `GCF-price_list20261222.pdf` dan `Senses-product_list20261222.pdf`; file-file itulah yang tampil sebagai **File aktif** melalui sinkronisasi otomatis.

### 1.3 Hasil review kode ulang (23 Des 2026)

Review menyeluruh terhadap PRD, kode ppi-dist, dan kontrak API di repo `designDrive` sudah dilakukan. Kesimpulan: **implementasi sesuai PRD**, tidak ada gap fungsional pada lingkup Must.

| Area yang direview | Hasil |
|---|---|
| Route `superuser.utility.product_document.*` | Sesuai — `auth:superuser`, tanpa route delete; tidak ada konflik nama route |
| Otorisasi `MenuAccessService::allows` | Sesuai — `read` untuk lihat/unduh, `read`+`create`/`update` untuk unggah/ganti; `Auth::user()` resolve ke guard `superuser` karena middleware `auth` memanggil `shouldUse` |
| `DesignDriveClient` vs `UploadController`/`ApiFolderController` designDrive | Kontrak cocok — path relatif `01_PRODUCTS`, HMAC `TRS\|timestamp\|sha256(file)`, `replace=0`, `Cache::forget` setelah upload |
| Versioning & sinkronisasi Drive (`ProductDocumentService`) | Sesuai FR-04/FR-13 — transaksi + `lockForUpdate`, retry error DB unik, file terbaru per jenis dokumen jadi aktif |
| UI halaman Utilitas + `product-documents.js` | Sesuai FR-01/02/03/05/12 — pill brand, dropzone, drag & drop, progres, konfirmasi ganti, riwayat termasuk file Drive non-tercatat |
| Migrasi menu & add-on `dokumen_produk_plpd` | Sesuai — idempotent; Putri (Admin) mendapat menu, Stefani (Finance) tidak; add-on tidak membocorkan menu Master |
| Test otomatis | **Lulus** — `ProductDocumentUploadTest` 10 test / 74 assertion (23 Des 2026) |

Catatan environment (bukan gap kode ppi-dist): hal-hal di sisi Design Drive/production — ketersediaan field `size`/`modified_at` pada `/api/list`, urutan validasi `FOLDER_NOT_FOUND`, dan flag `DESIGN_DRIVE_UPLOAD_ENABLED` — **sudah ditangani dan berjalan di production**; repo lokal `ppi-dist` tidak perlu diubah untuk itu.

### 1.4 Status deployment production (24 Des 2026)

Fitur sudah **live di production** pada struktur rev.6/7 (menu Utilitas › Dokumen PL / PD). Catatan deploy yang sudah diterapkan:

- File rev.6/7 ter-upload; file implementasi lama berbasis Master (`Superuser/Master/ProductDocumentController`, `_modal-documents.blade.php`, `master/product-documents.js`) dihapus; blok route `document.*` di `routes/superuser/master.php` production dihapus manual.
- `menu.blade.php` production adalah versi lama (pra-`MenuAccessService`) — blok Utilitas ditambahkan manual dengan bootstrap `@php $menuAccess = app(\App\Services\MenuAccessService::class); @endphp` tepat sebelum bloknya; file tidak diupload utuh agar gating menu lain tidak berubah.
- Migrasi `2026_12_23_000001_add_product_document_to_setting_menu` dijalankan via `php artisan migrate --path=...` (migrate penuh terblokir migrasi lama `auto_numbers` yang sudah ada); menghasilkan baris `setting_user_menu` untuk user berhak (Putri id 33, Denny id 42).
- Hak akses diatur lewat Pengaturan › Akun › Akun: `access_profile` + add-on `dokumen_produk_plpd`; `MenuAccessService::sync` membangun ulang `setting_user_menu`.
- Terverifikasi: `canSeeGroup($putri,'utility')` dan `canSeeRoute('superuser.utility.product_document.index')` = true.

---

## 2. Latar Belakang & Masalah

### 2.1 Kondisi saat ini

| Aspek | Kondisi |
|---|---|
| Pembuatan PL/PD | `ProductController@print_product` (`app/Http/Controllers/Superuser/Master/ProductController.php:836-925`) memanggil Crystal Reports via COM, menghasilkan PDF, lalu langsung `Response::download`. File tidak disimpan sebagai arsip terkelola. |
| Nama file | `{brand}-{type_print}{Ymd}.pdf`, contoh `GCF-price_list20261221.pdf`. Tidak ada versi, tidak ada penanda revisi. |
| Penyimpanan | Folder publik `public/cr/price_list/export/` dan `public/cr/product_list/export/`. Path di-hardcode absolut `C:\xampp\htdocs\ppi-dist\...`. |
| Design Drive | Aplikasi terpisah di `https://drive.lssoft88.xyz`, terdaftar sebagai modul `DSG` (`config/modules.php:82-90`), diakses lewat SSO HMAC (`app/Services/ModuleSsoService.php:19-48`). Repo lokal: `C:\xampp\htdocs\designDrive` (Laravel 8). |
| Integrasi Drive yang ada | Hanya baca: `/api/list` dan `/api/file` berbasis base64 path (`app/Http/Controllers/ProductAssetsController.php:96-100`). Endpoint upload PDF kini tersedia di designDrive (`POST /api/upload`). |
| Pemetaan folder | Tabel `product_assets` dan `folder_mappings`, diisi oleh command `GenerateProductAssets`. Root yang dipetakan baru `01_GCF` dan `02_SENSES`, bukan `01_PRODUCTS`. |
| Folder tujuan PL/PD | Sudah ada di disk: `storage/app/MARKETING_ASSETS/01_PRODUCTS/04_PL_GCF` dan `05_PL_SENSES`. Keduanya sudah berisi PDF PL dan PD. |
| Jejak audit | Tabel `log_activities` + helper `app/Helper/LogActivity.php`. Tidak ada log khusus unggahan dokumen. |

### 2.2 Masalah yang diselesaikan

1. **Versi ganda.** File PL/PD bisa berbeda antara yang diunduh sales, yang dipegang finance, dan yang ada di Drive.
2. **Rawan salah folder.** Design Drive punya banyak folder mirip (`04_PL_GCF` vs `05_PL_SENSES`); unggah manual mudah salah tempat.
3. **Tidak ada pertanggungjawaban.** Tidak diketahui siapa mengunggah, kapan, dan menggantikan file apa.
4. **Langkah berulang.** User harus print → unduh → buka Drive → cari folder → unggah. Empat langkah untuk satu file.
5. **Ketergantungan pada satu komputer.** Generator memakai path absolut dan kredensial DB hardcoded, sehingga hanya jalan di mesin tertentu.

---

## 3. Tujuan & Metrik Keberhasilan

### 3.1 Tujuan

- Menyediakan satu jalur resmi untuk menaruh PL/PD terbaru di Design Drive langsung dari modul Transaksi.
- Menjamin file masuk ke folder yang benar tanpa user memilih path.
- Mencatat riwayat unggahan: siapa, kapan, file apa, menggantikan file apa.
- Menjadi fondasi untuk dokumen primary product lain di masa depan tanpa mengubah alur kerja user.

### 3.2 Metrik

| Metrik | Target awal | Cara ukur |
|---|---|---|
| Langkah unggah per file | ≤ 3 langkah (buka halaman → pilih file → unggah) | UAT |
| Salah folder | 0 kejadian | Audit `product_documents.folder_path` vs registry |
| Waktu unggah | ≤ 30 detik untuk file 5 MB pada jaringan kantor | Log durasi |
| Kelengkapan dokumen | 100% slot PL/PD brand aktif punya file aktif | Query status slot |

---

## 4. Ruang Lingkup

### 4.1 Termasuk

- Menu **Utilitas › Dokumen PL / PD** dengan halaman khusus (tanpa membuka akses menu Master Product).
- Unggah file PL dan PD untuk brand **GCF, Senses, PPI FF, dan PPI NON FF** (8 slot) ke folder Drive yang dipetakan.
- Daftar slot dokumen beserta status (ada / belum ada), file aktif, pengunggah, dan waktu.
- Ganti file (revisi) dengan riwayat versi — **tanpa fitur hapus**; file lama tidak pernah ditimpa.
- Pratinjau dan unduh file aktif maupun versi lama dari halaman Utilitas.
- Deteksi otomatis file aktif dari isi folder Drive bila tabel `product_documents` belum mencatat slot tersebut.
- Kontrol akses berbasis izin menu `setting_menu` / `setting_user_menu` untuk menu `superuser.utility.product_document` (read untuk lihat/unduh; create/update untuk unggah/ganti) serta add-on `dokumen_produk_plpd`. Superuser tetap bypass; tidak ada whitelist profil di controller.
- Audit log setiap unggahan dan penggantian.
- Registry folder yang dapat diperluas untuk brand dan jenis dokumen lain.

### 4.2 Tidak termasuk (fase ini)

- Penghapusan dokumen — **dibatalkan** atas keputusan produk (22 Des 2026). Dokumen hanya dapat diunggah atau diganti sebagai versi baru.
- Membuat endpoint upload di aplikasi Design Drive — **sudah dikerjakan** di repo terpisah (`UploadController@upload`), lihat Bagian 10.2.
- Mengubah generator Crystal Reports menjadi library PDF murni.
- Alur approval berjenjang sebelum dokumen dianggap resmi.
- Notifikasi otomatis ke tim saat dokumen berubah.
- Unggah dokumen per produk (SKU), bukan per brand.
- Aplikasi mobile.

### 4.3 Di luar batas tetapi perlu diputuskan

- ~~Struktur folder `01_products`~~ — **sudah terverifikasi**: `01_PRODUCTS/04_PL_GCF` dan `01_PRODUCTS/05_PL_SENSES` menampung PL **dan** PD sekaligus, jadi tidak ada folder PD terpisah.
- Siapa yang mengerjakan endpoint upload di Drive dan kapan tersedia untuk diuji.
- Apakah `/api/list` dan `/api/file` yang kini terbuka akan ditutup, karena penutupan itu memutus `GenerateProductAssets` di ppi-dist.

---

## 5. Aktor & Hak Akses

### 5.1 Aktor & akses per-user

Keputusan produk (23 Des 2026): fitur tidak lagi ditempel di Master Product. Menu baru berada di grup **Utilitas**, dan akses diberikan per user lewat izin menu (`setting_user_menu`) atau add-on `dokumen_produk_plpd`.

| User | Profil saat ini | Akses fitur |
|---|---|---|
| Putri (`putri`, id 33 lokal) | `Admin` (profil tetap, tidak diubah) | Melihat menu Utilitas › Dokumen PL / PD dan unggah/ganti PL/PD. Profil Admin tetap penuh sesuai keputusan produk; migrasi hanya menambahkan baris menu baru tanpa mengubah profil/add-on. |
| Stefani (`stefani`, id 31 lokal) | `Finance` (profil tetap) | Belum diberi akses (opsi a) sampai kebutuhan dokumen pendukung COA/MSDS ditetapkan; tetap hanya punya akses Finance. |
| User lain | Profil apa pun | Tidak melihat menu Utilitas › Dokumen PL / PD kecuali diberi baris menu atau add-on `dokumen_produk_plpd` lewat Akun › User. |
| Superuser | `is_superuser = 1` | Bypass semua pemeriksaan menu. |

Catatan: add-on `dokumen_produk_plpd` hanya memberi izin menu `superuser.utility.product_document` (`read`, `create`, `update`), bukan menu `superuser.master.product`.

### 5.2 Matriks izin

| Aksi | Izin menu | Keterangan |
|---|---|---|
| Lihat menu & halaman | `read` | Menu Utilitas hanya tampil bila `setting_user_menu.can_read = 1` |
| Lihat daftar slot & riwayat | `read` | Endpoint `status` dan `history` mengecek `read` |
| Unduh / pratinjau | `read` | Endpoint `download` dan `file` mengecek `read` |
| Unggah dokumen baru | `read` + `create` atau `update` | Harus bisa melihat halaman; `read=0` ditolak 403 |
| Ganti dokumen (versi baru) | `read` + `create` atau `update` | Sama seperti unggah |
| Hapus dokumen | — | Fitur dibatalkan 22 Des 2026 |

Fitur hapus tidak tersedia untuk semua user (dibatalkan 22 Des 2026). Tindakan merusak tidak diperlukan karena setiap penggantian menambah versi baru dan file lama tetap tersimpan di Drive.

### 5.3 Cara penegakan

Tiga lapis, mengikuti pola yang sudah ada:

1. **Modul** — `module.access:TRS` dari `app/Providers/RouteServiceProvider.php`. User tanpa akses modul TRS tidak sampai ke halaman.
2. **Menu** — menu `superuser.utility.product_document` terdaftar di `setting_menu`; route `superuser.utility.product_document.*` berada di `routes/superuser/utility.php` dengan middleware `auth:superuser` (tanpa role restriction). Sidebar memakai `MenuAccessService::canSeeGroup($user, 'utility')` dan `canSeeRoute(...)`.
3. **Aksi** — `ProductDocumentController` memeriksa `MenuAccessService::allows($user, 'superuser.utility.product_document', 'read'|'create'|'update')` di server; superuser bypass. Whitelist profil lama dihapus sehingga akses murni mengikuti izin menu per user.

Menu dan tombol di blade hanya menyembunyikan UI; otorisasi tetap di server. Saat user di-create/update/approve, `UserController` memanggil `MenuAccessService::sync($user, true)` yang membangun ulang `setting_user_menu` dari profil + add-on, sehingga add-on adalah cara aman memberi akses tanpa bocor ke menu Master.

---

## 6. Kondisi Sistem Saat Ini (basis perancangan)

### 6.1 Titik masuk yang sudah ada

`resources/views/superuser/master/product/index.blade.php:3-29` memuat toolbar:

```blade
<button type="button" class="btn btn-outline-info ml-10" data-toggle="modal" data-target="#ModalLoginForm">
  Print PL / PD
</button>
```

Modal `#ModalLoginForm` (baris 244-284) berisi form GET ke `superuser.master.product.print_product` dengan dua select: `brand_name` dan `type_print` (`price_list` / `product_list`). Pola inilah yang paling dekat dengan kebutuhan, sehingga tombol baru sebaiknya bersebelahan dan memakai gaya yang sama.

### 6.2 Route yang tersedia

Grup `product.` di `routes/superuser/master.php:31-69`, antara lain:

| Route | Method | Controller |
|---|---|---|
| `superuser.master.product.index` | GET | `ProductController@index` |
| `superuser.master.product.print_product` | GET | `ProductController@print_product` |
| `superuser.master.product.json2` | GET | `ProductController@json2` |

Catatan verifikasi: `resources/views/superuser/master/product/index.blade.php:374` memanggil `route('superuser.master.product.json')`, tetapi route `json` tidak terdaftar di `routes/superuser/master.php` (hanya `json2`). Ini perlu dicek sebelum pekerjaan dimulai karena menyangkut DataTable halaman ini.

### 6.3 Pola teknis yang dipakai ulang

| Kebutuhan | Pola yang sudah ada | Lokasi |
|---|---|---|
| Modal | Bootstrap modal inline + `data-toggle="modal"` | `product/index.blade.php:244-284` |
| Konfirmasi | SweetAlert2 `Swal.fire` | `product/index.blade.php:411-418` |
| Flash message | `->with('success'/'error')` + alert Bootstrap | `product/index.blade.php:30-60` |
| Respons AJAX | `['success' => bool, 'message' => string]` | `NotaKreditFinanceController.php:235-238` |
| Upload file | `Storage::disk('public')->putFileAs(...)` | `NotaKreditFinanceController.php:192-231` |
| File privat | `Storage::disk('local')` + route ber-auth `response()->file` | `PengajuanProformaController.php:101-120` |
| Audit | `LogActivity::addToLog($subject)` | `app/Helper/LogActivity.php:11-33` |
| SSO antar modul | HMAC-SHA256, TTL 300 detik | `app/Services/ModuleSsoService.php:19-48` |

Belum ada aturan validasi `pdf|xlsx|docx` di seluruh aplikasi. Batas ukuran yang sudah dipakai: 2 MB untuk bukti refund, 5 MB untuk KTP/NPWP/bukti AO.

### 6.4 Kondisi repo designDrive (terverifikasi 21 Des 2026)

**Struktur folder nyata.** Root Drive adalah `storage/app/MARKETING_ASSETS`, di luar `public/`, sehingga file hanya dapat diakses lewat controller. Isi `01_PRODUCTS`:

```
01_GCF/          55 folder brand
02_SENSES/       50 folder brand
03_PROJECT/
04_PL_GCF/       GCF-price_list20260401.pdf, GCF-product_list20260401.pdf
05_PL_SENSES/    Senses-price_list20260401.pdf, Senses-product_list20260401.pdf
```

Path absolut: `C:\xampp\htdocs\designDrive\storage\app\MARKETING_ASSETS\01_PRODUCTS\04_PL_GCF`. Nama folder **UPPERCASE**; di Windows tidak terasa, tetapi di server Linux case-sensitive, sehingga PRD wajib memakai uppercase.

**Endpoint yang tersedia** (`routes/api.php`, tanpa nama route):

| Method | URI | Handler | Auth |
|---|---|---|---|
| GET | `/api/list?path=<base64>` | `ApiFolderController@list` | tidak ada, hanya `throttle:api` 60/menit |
| GET | `/api/file?path=<base64>` | `ApiFolderController@file` | tidak ada |
| POST | `/api/folders/create` | `Api\FolderController@createFolders` | header `API-KEY` hardcoded di source |
| POST | `/api/folders/update` | `Api\FolderController@updateFolders` | header `API-KEY` |
| POST | `/api/products/store` | `Api\FolderController@storeProduct` | header `API-KEY` |

**Upload yang ada** (`routes/drive.php:90`, `DriveController@uploadMarketingAsset`, baris 525-700) adalah route web session + CSRF:

```php
$validator = Validator::make($request->all(), [
    'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,avi,mkv', 'max:51200'],
    'path' => 'required|string',
]);
```

Pola yang layak ditiru: guard path `isPathInsideBase($relativePath, 'MARKETING_ASSETS')` (baris 1207-1210), sanitasi nama file ke `[A-Z0-9_-]` (baris 573-590), anti-duplikat suffix `_1`, `_2` (baris 623-651), dan log `\Log::info('MARKETING ASSET UPLOADED', ...)` (baris 684-688). Yang tidak layak ditiru: allowlist mime tanpa `pdf`, tanpa batas versi, dan respons `back()` alih-alih JSON pada `createMarketingFolder` (baris 784-812).

**Cache.** `ApiFolderController@list` memakai `Cache::remember('drive_list_'.md5($decoded), 90, ...)` (baris 38). Setelah unggah, file baru bisa tidak terlihat sampai 90 detik.

**SSO.** Verifikasi di `app/Support/ModuleSso.php:17-34` memakai `base64url(payload).hmac_sha256`, dengan `hash_equals`, cek `module === 'DSG'`, `exp`/`iat` dengan leeway 60 detik, dan nonce sekali pakai. `config/services.php:43-49` membaca `MODULE_SSO_KEY` dengan default kosong, dan `keys()` mengembalikan `[]` bila kosong sehingga semua token ditolak. Key itu belum ada di `.env` designDrive.

**Yang tidak ada di Drive:** tabel folder, versioning, activity log tabel, dan permission per folder. Riwayat hanya berupa file JSON per PIC (`storage/app/uploads_{pic}.json`) dan `storage/logs/laravel.log`.

---

## 7. Kebutuhan Fungsional

Prioritas memakai MoSCoW. Setiap FR punya kriteria penerimaan yang bisa diuji.

### FR-01 — Menu Utilitas › Dokumen PL / PD (Must)

Menu **Utilitas** (dropdown di navbar) berisi item **Dokumen PL / PD** yang mengarah ke halaman `superuser.utility.product_document.index`. Menu hanya dirender bila user punya izin baca pada menu `superuser.utility.product_document`; tombol/modal lama di Master › Product › List sudah dihapus. Tombol **Print PL / PD** tetap di Master › Product › List dan tidak bergantung pada fitur ini.

**Kriteria penerimaan**
- User dengan izin menu `superuser.utility.product_document` melihat menu **Utilitas › Dokumen PL / PD**; user tanpa izin tidak melihat menu dan mendapat 403 bila memanggil endpoint langsung.
- Superuser (dan profil `Admin` yang memiliki `*`) dapat membuka halaman setelah migrasi menu dijalankan dan baris menu tersinkron.
- Halaman dimuat sebagai halaman penuh (bukan modal) dan memuat status slot lewat `GET superuser.utility.product_document.status`.
- Item menu Print PL / PD tetap hanya di Master › Product › List.

### FR-02 — Halaman daftar slot dokumen (Must)

Halaman menampilkan 8 slot yang dikelompokkan per pill brand: **GCF, Senses, PPI FF, PPI NON FF**, masing-masing berisi Price List (PL) dan Product List (PD). Setiap slot menampilkan nama folder tujuan, status, nama file aktif, ukuran, waktu unggah, dan pengunggah.

**Kriteria penerimaan**
- Slot tanpa file menampilkan status **Belum ada dokumen** dan dropzone **Unggah File PDF**.
- Slot berisi file menampilkan panel **File aktif** (nama, versi, tanggal, pengunggah, ukuran) dengan tombol **Lihat** (icon) di dalam panel, dropzone **Ganti dengan versi baru**, dan tautan **Riwayat versi** (hanya bila versi > 1).
- Pemilih brand berbentuk pill segment dengan counter terisi/total; brand pertama langsung aktif saat halaman dibuka.
- Halaman Utilitas tidak menampilkan tombol **Print PL / PD**; aksi tersebut tetap di Master › Product › List.
- Nama folder yang tampil sama persis dengan registry (Bagian 10.4).
- File PL dan PD di folder yang sama tidak saling tampil di slot jenis lain.

### FR-03 — Unggah file (Must)

User memilih file lewat tombol atau drag & drop. Sistem menentukan folder tujuan dari slot yang dipilih, bukan dari input user.

**Kriteria penerimaan**
- File `pdf` diterima; `xlsx`/`docx` hanya bila diaktifkan di konfigurasi.
- Ukuran maksimum 20 MB (dapat diubah di konfigurasi).
- File dengan nama mengandung spasi, tanda kurung, atau karakter non-ASCII tetap berhasil diunggah.
- Progres unggah terlihat; tombol tidak bisa diklik dua kali.
- Setelah sukses, slot langsung menampilkan file baru tanpa reload halaman.

### FR-04 — Ganti dokumen dengan riwayat (Must)

Mengganti file tidak menghapus versi lama. Versi lama disimpan sebagai riwayat dan dapat diunduh. Unggahan selalu dikirim ke Drive dengan `replace=0`, sehingga bila nama file sama, Drive membuat nama unik (`_1`, `_2`, dst.) dan file lama tidak tertimpa.

**Kriteria penerimaan**
- Sebelum mengganti, muncul konfirmasi yang menyebut nama file aktif dan file baru beserta nomor versi baru.
- Setelah ganti, `version` bertambah 1 dan file lama tetap bisa diunduh dari daftar riwayat (termasuk file lama yang ada di folder Drive tetapi belum tercatat di database).
- Hanya satu versi yang berstatus aktif per slot.
- Nama file yang disimpan di database adalah nama aktual hasil sanitasi Drive (`response.filename`).

### FR-05 — Pratinjau dan unduh (Must)

File PDF dapat dipratinjau di tab baru lewat route ber-auth, bukan URL publik permanen.

**Kriteria penerimaan**
- Pratinjau gagal dengan pesan jelas bila file tidak ada di Drive.
- URL pratinjau tidak dapat diakses tanpa login.
- Unduh memakai nama file asli.

### FR-06 — Status kelengkapan (Dibatalkan)

Ringkasan keseluruhan di halaman **dihapus** atas permintaan (22 Des 2026) karena makan tempat. Counter terisi/total tetap tersedia di tiap pill brand (misalnya `GCF 2/2`).

**Kriteria penerimaan**
- Counter `x/y` per brand berubah setelah unggah atau ganti tanpa reload.

### FR-07 — Pencarian dan filter riwayat (Should)

Riwayat dapat difilter per slot dan menampilkan maksimal 20 entri terakhir dengan pagination.

### FR-08 — Hapus dokumen (Dibatalkan)

Fitur hapus **dibatalkan** atas keputusan produk (22 Des 2026). Tidak ada route, tombol, dialog, maupun method hapus di server. Risiko salah hapus dihilangkan dengan versioning penuh: file lama tidak pernah ditimpa dan tetap dapat diakses dari riwayat.

**Kriteria penerimaan**
- Tidak ada tombol/hapus di UI dan tidak ada endpoint `DELETE` dokumen.
- Riwayat versi tidak dipangkas otomatis; seluruh versi lama tetap dapat diunduh selama file ada di Drive.

### FR-13 — Sinkronisasi file aktif dari Drive (Must)

Design Drive tidak memiliki flag "aktif"; file terbaru yang cocok di folder dianggap dokumen yang berlaku. Saat halaman dibuka, service memeriksa isi folder Drive per slot dan menyinkronkannya ke tabel `product_documents`.

**Kriteria penerimaan**
- Slot yang belum punya baris di `product_documents` tetapi foldernya berisi file cocok otomatis menampilkan file terbaru sebagai **File aktif** (versi 1, catatan "Terdeteksi otomatis dari Design Drive").
- File dipilih berdasarkan tanggal `YYYYMMDD` pada nama file (terbaru menang).
- Pencocokan nama file memisahkan PL (`price_list`/`pl`) dan PD (`product_list`/`pd`).
- Bila ada file Drive yang lebih baru dari versi aktif (mis. ditambahkan manual), versi lama dinonaktifkan dan file terbaru menjadi aktif dengan nomor versi berikutnya.
- Slot yang seluruhnya nonaktif karena pernah dihapus tidak dihidupkan ulang otomatis.
- Daftar file Drive di-cache per folder dalam satu request agar 8 slot tidak memanggil Drive berulang kali.

### FR-09 — Audit log (Must)

Setiap unggah dan ganti menulis entri ke `log_activities` dengan subjek yang menyebut slot, nama file, dan versi. (Tidak ada entri hapus karena fitur hapus dibatalkan.)

**Kriteria penerimaan**
- Entri memuat `user_id`, `ip`, `agent`, dan URL aksi.
- Subjek dapat dicari, contoh: `Upload dokumen PL GCF v2 (GCF-price_list20261221.pdf)`.

### FR-10 — Registry folder yang dapat diperluas (Must)

Pemetaan slot → folder Drive disimpan di satu file konfigurasi, bukan tersebar di controller atau blade.

**Kriteria penerimaan**
- Menambah brand atau jenis dokumen baru cukup mengubah konfigurasi dan menambah entri seed.
- Slot tanpa folder terkonfigurasi tidak dirender, bukan menampilkan folder kosong.

### FR-11 — Penanganan Drive tidak tersedia (Must)

Bila Drive menolak atau tidak merespons, unggahan gagal dengan pesan yang dapat ditindaklanjuti dan file tidak tercatat sebagai aktif.

**Kriteria penerimaan**
- Timeout 30 detik menghasilkan pesan "Design Drive tidak merespons. Coba lagi atau hubungi IT."
- Tidak ada baris `product_documents` berstatus aktif untuk unggahan yang gagal.
- Tombol **Coba lagi** tersedia tanpa memilih file ulang.

### FR-12 — Kompatibilitas generator yang ada (Diubah rev.6)

Tombol **Print PL / PD** tetap berada eksklusif di Master › Product › List dan tidak diduplikasi di halaman Utilitas › Dokumen PL / PD. Halaman Utilitas tidak membuka akses ke generator print karena generator bergantung pada route Master Product.

**Kriteria penerimaan**
- Halaman Utilitas › Dokumen PL / PD tidak menampilkan tombol Print PL / PD.
- Tombol Print PL / PD di Master › Product › List tetap berfungsi seperti sebelumnya.
- Tidak ada perubahan perilaku pada generator lama.

---

## 8. Keputusan UI / UX

### 8.1 Prinsip

1. **Folder tidak dipilih user.** Kombinasi brand + jenis dokumen menentukan path. Salah folder menjadi mustahil, bukan sekadar diperingatkan.
2. **Satu halaman, 8 slot dalam 4 pill brand.** Semua dokumen PL/PD terlihat sekaligus; user tidak perlu menebak folder mana yang harus dibuka.
3. **Status sebelum aksi.** User melihat file aktif sebelum diminta mengunggah atau mengganti.
4. **Alur eksplisit.** Pill brand → kartu PL/PD → panel File aktif → dropzone upload/ganti versi.
5. **Tidak ada aksi merusak.** Hapus dihilangkan; setiap penggantian selalu menjadi versi baru dan file lama tetap tersimpan.
6. **Konsisten dengan halaman.** SweetAlert2, FontAwesome, dan gaya tombol mengikuti pola `product/index.blade.php`.

### 8.2 Opsi yang dipertimbangkan

| Opsi | Deskripsi | Kelebihan | Kekurangan | Putusan |
|---|---|---|---|---|
| **A. Tombol per baris di DataTable** | Ikon upload di kolom Action setiap produk | Dekat dengan data produk | PL/PD berlaku per brand, bukan per SKU; 1 file muncul di ratusan baris; membingungkan | Ditolak |
| **B. Popup dari toolbar** | Satu tombol di toolbar Master Product, 8 slot (4 pill brand) di dalam modal | Konsisten dengan Print PL/PD; satu tempat; sedikit klik | Membuka akses fitur lewat menu Master; Finance Kasir tidak boleh mendapat akses Master Product | Diganti (rev.6) |
| **C. Halaman khusus di menu Utilitas** | Menu top-level **Utilitas** berisi halaman **Dokumen PL / PD** dengan izin menu per-user | Ruang luas, riwayat nyaman, akses per-user tanpa membuka menu Master Product | Menu baru; user perlu membuka menu Utilitas | **Dipilih (rev.6)** |

Rekomendasi rev.6: **Opsi C** — halaman penuh di menu Utilitas, dengan satu item menu untuk PL/PD. Bila nanti dokumen pendukung (COA/MSDS, dll.) ditambahkan, tambahkan item menu terpisah di grup Utilitas (dan izin menu/add-on sendiri) atau halaman dengan tab yang disembunyikan sesuai izin per kategori; kontrol upload tetap di-hide di UI bila `can_upload` false dan tetap ditegakkan di server.

### 8.3 Wireframe halaman

```text
┌──────────────────────────────────────────────────────────────────────┐
│  [PDF] Dokumen PL / PD                                              │
│        Pilih brand, lalu unggah atau ganti file. File lama tetap     │
│        tersimpan sebagai versi sebelumnya.                          │
├──────────────────────────────────────────────────────────────────────┤
│  ┌ GCF 2/2 ┐ [ Senses 1/2 ] [ PPI FF 2/2 ] [ PPI NON FF 0/2 ]        │
│  (pill brand custom + titik warna)                                  │
│                                                                      │
│  ┌────────────────────────────────┐  ┌──────────────────────────────┐│
│  │ [icon] PRICE LIST     ● AKTIF  │  │ [icon] PRODUCT LIST  KOSONG  ││
│  │ 01_PRODUCTS/04_PL_GCF          │  │ 01_PRODUCTS/04_PL_GCF        ││
│  │ ┌────────────────────────────┐ │  │ ┌──────────────────────────┐ ││
│  │ │ ● FILE AKTIF               │ │  │ │  (ikon cloud upload)     │ ││
│  │ │ [PDF] GCF-price_list2026…  │ │  │ │  Belum ada dokumen       │ ││
│  │ │ Versi 2 · 22 Dec 2026 ·    │ │  │ │  Unggah file Product     │ ││
│  │ │ Rina · 1,2 MB              │ │  │ │  List GCF agar tim …     │ ││
│  │ │              [👁 Lihat]     │ │  │ │ [ Unggah File PDF ]      │ ││
│  │ └────────────────────────────┘ │  │ │ atau tarik & lepas ke sini│ ││
│  │ ┌ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ┐ │  │ │ maks 20 MB               │ ││
│  │ │ Ganti dengan versi baru     │ │  │ └──────────────────────────┘ ││
│  │ │ klik pilih file / tarik     │ │  │                              ││
│  │ │ & lepas PDF · maks 20 MB    │ │  │                              ││
│  │ └ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ┘ │  │                              ││
│  │ ▸ Riwayat versi (2)             │  │                              ││
│  └────────────────────────────────┘  └──────────────────────────────┘│
├──────────────────────────────────────────────────────────────────────┤
│  🔒 Folder tujuan otomatis · setiap unggah/ganti tercatat            │
└──────────────────────────────────────────────────────────────────────┘
```

### 8.4 Keputusan desain dan alasannya

| Keputusan | Alasan |
|---|---|
| Pill brand custom (bukan komponen Bootstrap tab), bukan dropdown | Empat brand; pill menghilangkan satu klik, counter `terisi/total` terlihat sekaligus, tampilan lebih modern dan lepas dari gaya bawaan Bootstrap |
| Dua kartu per brand (PL dan PD) | Mencerminkan dua jenis dokumen yang benar-benar ada; tidak perlu tabel |
| Header putih bersih + subtitle alur | Mengurangi kesan "kaku"; menjelaskan bahwa file lama tetap jadi versi |
| Kartu beraksen halus, badge **Aktif / Kosong** | Status langsung terbaca tanpa membaca detail |
| Panel **File aktif** menonjol dengan meta satu baris + tombol **Lihat** (icon) | User yakin file mana yang sedang berlaku dan bisa langsung memeriksanya sebelum mengganti |
| Satu dropzone untuk unggah & ganti versi | Satu-satunya cara upload sehingga tidak ada kebingungan tombol; kartu kosong dan terisi konsisten |
| Tombol **Print PL / PD** tetap di Master › Product › List (bukan di halaman Utilitas) | Generator print bergantung pada halaman/route Master Product; user Utility tidak boleh memerlukan akses Master Product |
| Nama folder ditampilkan kecil di kartu | User tetap tahu ke mana file pergi, tanpa harus memilih |
| Drag & drop plus klik dropzone | Drag nyaman di desktop; klik tetap ada untuk user yang tidak terbiasa |
| Konfirmasi sebelum ganti | Mencegah penggantian karena salah pilih file; menampilkan file aktif vs file baru |
| Riwayat versi berupa tautan + modal tabel | Tidak memenuhi layar; dibuka hanya saat dibutuhkan; versi lama dan file Drive lain bisa diunduh |
| Tanpa fitur hapus | Tidak ada aksi merusak; versi lama selalu aman |
| Tanpa input keterangan wajib | Menambah friksi; keterangan opsional cukup |
| Tanpa pemilih folder | Sumber utama salah simpan hilang |

### 8.5 Status dan microcopy

| Kondisi | Tampilan | Teks |
|---|---|---|
| Slot kosong | Kartu bergaris putus-putus, ikon cloud, tombol utama | `Belum ada dokumen` · `Unggah file Price List GCF agar tim selalu memakai versi terbaru.` · `Unggah File PDF` · `atau tarik & lepas file ke sini · maks 20 MB` |
| File aktif hasil sinkron | Tag khusus di bawah meta | `Terdeteksi otomatis dari Design Drive` |
| Sedang unggah | Progress bar di dalam kartu | `Mengunggah…` + persentase |
| Sukses | Kartu disorot hijau sebentar, lalu normal | `Dokumen berhasil diunggah.` |
| Gagal validasi | Alert merah di atas tab | `Ukuran file 24 MB melebihi batas 20 MB.` / `Tipe file .docx tidak diizinkan. Gunakan: PDF.` |
| Drive error | Alert merah + tombol Coba lagi | `Design Drive tidak merespons. Coba lagi atau hubungi IT.` |
| Ganti | SweetAlert2 (file aktif vs file baru) | `Ganti dengan versi baru?` · `File baru (menjadi versi 3)` · `File lama tidak dihapus dan tetap tersimpan sebagai versi sebelumnya di riwayat.` |
| Riwayat | SweetAlert2 tabel | `Versi terbaru selalu menjadi file aktif. Versi lama tetap tersimpan dan dapat diunduh.` |

### 8.6 Aksesibilitas dan keyboard

- Fokus masuk ke pill brand saat halaman dibuka; navigasi kembali lewat menu/browser.
- Setiap tombol punya `title` dan `aria-label`.
- Drop zone dapat diaktifkan dengan `Enter`/`Space`.
- Pesan error memakai `role="alert"` agar terbaca screen reader.
- Kontras teks status minimal 4.5:1.

### 8.7 Yang sengaja tidak dilakukan

- Tidak ada wizard bertahap; delapan slot terlalu sedikit untuk wizard.
- Tidak ada pemilih folder Drive; bertentangan dengan prinsip 1.
- Tidak ada unggah massal di fase 1; kebutuhan belum terbukti.
- Tidak ada tombol unggah di halaman detail produk; PL/PD bukan milik satu SKU.

---

## 9. Alur

### 9.1 Alur unggah dokumen

```mermaid
flowchart TD
    A[User buka menu Utilitas] --> B{Punya izin menu product_document?}
    B -- Tidak --> C[Menu tidak dirender]
    B -- Ya --> D[Klik Dokumen PL / PD]
    D --> E[Halaman memuat status 8 slot + sinkronisasi Drive]
    E --> F[Pilih pill brand]
    F --> G[Pilih kartu PL atau PD]
    G --> H{Slot sudah ada file?}
    H -- Belum --> I[Pilih file / drag and drop]
    H -- Sudah --> J[Konfirmasi ganti]
    J --> I
    I --> K[Validasi klien: tipe dan ukuran]
    K -- Gagal --> L[Tampilkan error di kartu]
    K -- Lolos --> M[POST unggah ke server]
    M --> N[Validasi server]
    N -- Gagal --> L
    N -- Lolos --> O[Server kirim file ke Drive API]
    O -- Gagal --> P[Pesan Drive tidak merespons + Coba lagi]
    O -- Sukses --> Q[Simpan product_documents versi baru]
    Q --> R[Tulis log_activities]
    R --> S[Kartu diperbarui tanpa reload]
```

### 9.2 Alur otorisasi

```mermaid
flowchart LR
    A[Request] --> B{module.access:TRS}
    B -- gagal --> Z[403]
    B -- lolos --> C{setting_user_menu untuk superuser.utility.product_document.can_read}
    C -- gagal --> Z
    C -- lolos --> D{Aksi?}
    D -- lihat/unduh/riwayat --> E[Izinkan]
    D -- unggah/ganti --> F{can_read + (can_create atau can_update)?}
    F -- ya --> E
    F -- tidak --> Z
```

Tidak ada cabang hapus: fitur hapus dibatalkan dan route `DELETE` tidak terdaftar.

### 9.3 Alur ganti dokumen dan riwayat

```mermaid
sequenceDiagram
    participant U as User
    participant T as TRS (ppi-dist)
    participant D as Design Drive
    participant DB as Database

    U->>T: Ganti file slot PL GCF
    T->>DB: Baca versi aktif
    DB-->>T: v2 + drive_file_id
    T-->>U: Konfirmasi ganti
    U->>T: Kirim file baru
    T->>D: POST /api/upload (path relatif, file, replace=0)
    D-->>T: file_id relatif + filename tersanitasi + size
    T->>DB: v2 is_active=0, v3 is_active=1
    T->>DB: log_activities
    T-->>U: Sukses + kartu diperbarui
```

Catatan: `replace=0` selalu dikirim, sehingga file lama tidak tertimpa. Bila nama file sama, Drive menyimpan `namafile_1.pdf`, `namafile_2.pdf`, dst., dan nama aktual itulah yang dicatat di `product_documents.filename`.

### 9.4 Alur kegagalan dan pemulihan

1. Validasi klien gagal → tidak ada request; pesan di kartu.
2. Validasi server gagal → HTTP 422 dengan `message`; file tidak dikirim ke Drive.
3. Drive timeout / 5xx → HTTP 502; tidak ada baris aktif baru; tombol **Coba lagi** memakai file yang masih di memori browser.
4. Drive sukses tetapi penyimpanan DB gagal → file di Drive dicatat di log sebagai orphan untuk ditinjau. Tidak ditampilkan sebagai dokumen aktif.
5. Drive gagal saat membuka status halaman → daftar file Drive kosong; slot yang sudah punya dokumen aktif di database tetap menampilkan dokumen tersebut dari `product_documents`.

---

## 10. Desain Teknis

### 10.1 Arsitektur

```mermaid
flowchart LR
    subgraph Browser
        A[Halaman Dokumen PL/PD]
    end
    subgraph TRS[ppi-dist]
        B[ProductDocumentController]
        C[DesignDriveClient]
        D[(product_documents)]
        E[log_activities]
    end
    subgraph Drive[drive.lssoft88.xyz]
        F[POST /api/upload]
        G[GET /api/file]
        H[Folder 01_PRODUCTS]
    end
    A -->|multipart| B
    B --> C
    C -->|HMAC + multipart| F
    B --> D
    B --> E
    A -->|pratinjau| B
    B -->|stream| G
    F --> H
```

Prinsip: **semua unggahan melewati server TRS**. Browser tidak pernah memegang kredensial Drive. Ini menghindari CORS, menyatukan audit, dan memungkinkan validasi ulang di server.

### 10.2 Kontrak API dengan Design Drive (terimplementasi)

Endpoint upload sudah tersedia di Design Drive: `POST /api/upload` → `App\Http\Controllers\Api\UploadController@upload` (`routes/api.php:24`). Implementasi mengikuti kontrak di bawah ini.

**Penting — root path.** `UploadController` memakai `basePath = storage/app/MARKETING_ASSETS/01_PRODUCTS`, jadi field `path` harus **relatif terhadap `01_PRODUCTS`**:

- Registry ppi-dist: `01_PRODUCTS/04_PL_GCF` → dikirim `04_PL_GCF`
- Registry ppi-dist: `01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE` → dikirim `03_PROJECT/01_FINE FRAGRANCE`

`DesignDriveClient::relativePath()` menghapus prefix `01_PRODUCTS/` untuk `upload`, `listFiles`, dan `fetch`.

**Request**

```
POST https://drive.lssoft88.xyz/api/upload
Headers:
  X-Module: TRS
  X-Timestamp: 1766300000
  X-Signature: hmac_sha256(MODULE_SSO_KEY, "TRS|1766300000|{sha256_file}")
Content-Type: multipart/form-data

Body:
  path        = 04_PL_GCF
  file        = <binary>
  replace     = 0
  uploaded_by = rina
```

Catatan:
- Tanda tangan dihitung dari `sha256` **file mentah** (`hash_file('sha256', ...)`), bukan checksum body multipart.
- Toleransi selisih jam (`leeway`) default 60 detik; di luar itu `INVALID_SIGNATURE`.
- ppi-dist selalu mengirim `replace=0` agar versi lama tidak tertimpa.
- `DesignDriveClient` membaca key dari `config('modules.sso.key')` (`MODULE_SSO_KEY`), sama dengan `config('services.module_sso.key')` di Design Drive.

**Respons sukses** (aktual)

```json
{
  "success": true,
  "file_id": "04_PL_GCF/GCF-price_list20261222.pdf",
  "path": "04_PL_GCF",
  "filename": "GCF-price_list20261222.pdf",
  "size": 1258291,
  "mime": "application/pdf",
  "checksum": "sha256:...",
  "uploaded_at": "2026-12-22T10:15:00+07:00"
}
```

`file_id` dan `path` relatif terhadap `01_PRODUCTS`. `filename` adalah nama setelah sanitasi Drive (karakter selain `A-Za-z0-9_-` diganti `_`; ekstensi lowercase; bila nama sudah ada dan `replace=0` ditambah sufiks `_1`, `_2`, dst.).

**Respons gagal** (aktual)

| HTTP | `code` | Kapan |
|---|---|---|
| 503 | `SSO_KEY_MISSING` | `MODULE_SSO_KEY` kosong di Design Drive |
| 401 | `INVALID_MODULE` | Header `X-Module` bukan `TRS` |
| 401 | `INVALID_SIGNATURE` | Timestamp di luar leeway atau HMAC tidak cocok |
| 422 | `VALIDATION_FAILED` | `path` kosong / file bukan PDF / > 20 MB |
| 400 | `INVALID_PATH` | Path lolos keluar dari `01_PRODUCTS` |
| 404 | `FOLDER_NOT_FOUND` | Folder tujuan tidak ada di disk |
| 500 | `INTERNAL_ERROR` | Gagal memindahkan file |

Setelah sukses, Drive memanggil `Cache::forget('drive_list_' . md5($relative))` sehingga daftar file langsung segar, dan mencatat `\Log::info('API UPLOAD', ...)`.

Alternatif yang ditolak untuk fase 1: browser upload langsung ke Drive dengan token sementara. Lebih cepat, tetapi menambah CORS, dua jalur audit, dan validasi terlewat.

**Sinkronisasi file aktif.** Karena Drive tidak punya flag aktif, `ProductDocumentService::syncActiveFromDrive()` membaca daftar file (`/api/list`), memfilter per jenis dokumen, mengurutkan berdasarkan tanggal `YYYYMMDD` di nama file, lalu menjadikan file terbaru sebagai baris aktif di `product_documents` (versi baru bila sudah ada dokumen aktif). Daftar file Drive di-cache per folder selama satu request.

### 10.3 Skema database

Tabel baru `product_documents`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigIncrements | PK |
| `slot_key` | string(64), index | Contoh `pl_gcf`, `pd_senses` |
| `brand` | string(32), index | `GCF` / `Senses` |
| `doc_type` | string(32), index | `price_list` / `product_list` |
| `folder_path` | string(255) | Path Drive saat unggah, disalin dari registry |
| `drive_file_id` | string(255), nullable | ID file dari Drive |
| `filename` | string(255) | Nama file asli |
| `mime` | string(100) | |
| `size` | unsignedBigInteger | Byte |
| `checksum` | string(80), nullable | `sha256:...` |
| `version` | unsignedInteger, default 1 | |
| `is_active` | boolean, default true, index | Satu aktif per slot |
| `uploaded_by` | unsignedBigInteger, index | FK `superusers.id` |
| `notes` | text, nullable | Keterangan opsional |
| `deleted_reason` | text, nullable | Tidak dipakai (fitur hapus dibatalkan) |
| `created_at`, `updated_at` | timestamps | |

Index gabungan: `unique(['slot_key', 'version'])`, `index(['slot_key', 'is_active'])`.

Aturan integritas: hanya satu baris `is_active = 1` per `slot_key`. Ditegakkan di service dengan transaksi dan dicek ulang sebelum simpan.

Tidak perlu tabel riwayat terpisah; riwayat adalah baris dengan `is_active = 0`. Audit aksi tetap di `log_activities`.

Catatan implementasi:
- Kolom `deleted_reason` tetap ada di skema tetapi **tidak dipakai** karena fitur hapus dibatalkan.
- Baris hasil sinkronisasi otomatis Drive memakai `notes = 'Terdeteksi otomatis dari Design Drive'`, `uploaded_by = Auth::guard('superuser')->id() ?: (Auth::id() ?: 0)`, dan `drive_file_id = folder + '/' + nama file`.
- `checksum` dan `size` boleh kosong/0 untuk baris sinkron karena `/api/list` tidak selalu mengembalikan ukuran.
- Tanggal `created_at` baris sinkron diambil dari tanggal `YYYYMMDD` pada nama file bila ada.

### 10.4 Registry folder

File baru `config/design_drive.php`:

```php
return [
    'enabled' => env('DESIGN_DRIVE_UPLOAD_ENABLED', false),
    'base_url' => rtrim(env('MODULE_DSG_URL', 'https://drive.lssoft88.xyz'), '/'),
    'upload_path' => '/api/upload',
    'file_path' => '/api/file',
    'timeout' => (int) env('DESIGN_DRIVE_TIMEOUT', 30),
    'max_size_kb' => (int) env('DESIGN_DRIVE_MAX_KB', 20480),
    'allowed_mimes' => ['pdf'],
    'max_versions' => (int) env('DESIGN_DRIVE_MAX_VERSIONS', 10),

    'slots' => [
        'pl_gcf'         => ['label' => 'Price List GCF',       'brand' => 'GCF',       'doc_type' => 'price_list',   'folder' => '01_PRODUCTS/04_PL_GCF'],
        'pl_senses'      => ['label' => 'Price List Senses',    'brand' => 'Senses',    'doc_type' => 'price_list',   'folder' => '01_PRODUCTS/05_PL_SENSES'],
        'pd_gcf'         => ['label' => 'Product List GCF',     'brand' => 'GCF',       'doc_type' => 'product_list', 'folder' => '01_PRODUCTS/04_PL_GCF'],
        'pd_senses'      => ['label' => 'Product List Senses',  'brand' => 'Senses',    'doc_type' => 'product_list', 'folder' => '01_PRODUCTS/05_PL_SENSES'],
        'pl_ppi_ff'      => ['label' => 'Price List PPI FF',    'brand' => 'PPI FF',    'doc_type' => 'price_list',   'folder' => '01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE'],
        'pl_ppi_non_ff'  => ['label' => 'Price List PPI NON FF','brand' => 'PPI NON FF','doc_type' => 'price_list',   'folder' => '01_PRODUCTS/03_PROJECT/02_NON FINE FRAGRANCE'],
        'pd_ppi_ff'      => ['label' => 'Product List PPI FF',  'brand' => 'PPI FF',    'doc_type' => 'product_list', 'folder' => '01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE'],
        'pd_ppi_non_ff'  => ['label' => 'Product List PPI NON FF','brand' => 'PPI NON FF','doc_type' => 'product_list','folder' => '01_PRODUCTS/03_PROJECT/02_NON FINE FRAGRANCE'],
    ],
];
```

Slot PL dan PD berbagi folder yang sama, sesuai kondisi disk saat ini. Karena itu `slot_key` menjadi pembeda utama, dan penamaan file wajib mempertahankan penanda jenis (`price_list` / `product_list`) agar tidak saling menimpa. Slot dengan `folder = null` tidak dirender, sehingga penambahan brand baru tidak pernah menulis ke path tebakan.

Folder PPI FF dan PPI NON FF berada di `01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE` dan `01_PRODUCTS/03_PROJECT/02_NON FINE FRAGRANCE` (catatan: ada spasi di nama folder; `relativePath()` hanya menghapus prefix `01_PRODUCTS/`, sehingga yang dikirim ke Drive adalah `03_PROJECT/01_FINE FRAGRANCE`).

### 10.5 Komponen yang disentuh

| Lapisan | File | Perubahan |
|---|---|---|
| Route | `routes/superuser/utility.php` | Grup `superuser.utility.product_document.*` (`/utility/product-document`): `index` (halaman), `status` (JSON), `upload`, `{slot_key}/history`, `{slot_key}/file`, `{id}/download`. Middleware `auth:superuser`. Tidak ada route `destroy`. Route lama di `routes/superuser/master.php` dihapus. |
| Controller | `app/Http/Controllers/Superuser/Utility/ProductDocumentController.php` | Halaman Utilitas, status JSON, validasi, otorisasi menu `superuser.utility.product_document` via `MenuAccessService::allows`; `index`, `status`, `upload`, `history`, `download`, `downloadFile`. Superuser bypass; tidak ada whitelist profil. |
| Service | `app/Services/DesignDrive/DesignDriveClient.php` | Tanda tangan HMAC, unggah (`path` relatif, `replace`), `listFiles`, `fetch` (path relatif), `relativePath()`, penanganan error. |
| Service | `app/Services/DesignDrive/ProductDocumentService.php` | Aturan versi, transaksi, audit, filter per jenis dokumen, sinkronisasi file aktif Drive, `upload` memakai `filename`/`size`/`mime` dari respons Drive, `present()`. |
| Service | `app/Services/DesignDrive/DesignDriveException.php` | Exception dengan kode error. |
| Model | `app/Entities/Master/ProductDocument.php` | Relasi `uploadedBy()`, scope `active()` dan `slot()`. |
| Migration | `database/migrations/2026_12_21_000001_create_product_documents_table.php` | Skema 10.3. |
| Migration | `database/migrations/2026_12_23_000001_add_product_document_to_setting_menu.php` | Insert idempotent menu `superuser.utility.product_document` (name `Utility - Dokumen PL / PD`) dan menambahkan baris `setting_user_menu` untuk user yang profil/add-on-nya berhak, tanpa mengubah profil/add-on. |
| Config | `config/design_drive.php` | Registry 8 slot (10.4) + feature flag `DESIGN_DRIVE_UPLOAD_ENABLED`. |
| Config akses | `config/access_matrix.php` | Grup `utility` berisi `superuser.utility.product_document`; add-on `dokumen_produk_plpd` memberi `[read, create, update]` pada menu tersebut tanpa menu Master. |
| View | `resources/views/superuser/component/menu.blade.php` | Dropdown top-level **Utilitas** dengan item **Dokumen PL / PD**, digate `canSeeGroup('utility')` + `canSeeRoute('superuser.utility.product_document.index')`. |
| View | `resources/views/superuser/master/product/index.blade.php` | Tombol **Dokumen PL / PD**, include modal, dan script fitur dihapus; tombol **Print PL / PD** tetap ada. |
| View | `resources/views/superuser/utility/product_document/index.blade.php` | Halaman penuh (extends `superuser.app`, scope `#pd-app`) dengan CSS modern; pill brand selector, dropzone, panel File aktif, tombol Lihat. |
| JS | `public/js/superuser/utility/product-documents.js` | Load status dari `data-url-status`, brand selector custom, drag & drop, validasi klien, progres, konfirmasi SweetAlert2, riwayat versi, tombol Lihat via `{slot_key}/file`. Tidak ada aksi Print PL / PD. |
| Test otomatis | `tests/Feature/ProductDocumentUploadTest.php` | **Selesai** — 10 test / 74 assertion: versioning, race versi setelah upload Drive, kegagalan DB setelah upload Drive, status saat Drive error, sinkronisasi PL/PD, otorisasi menu Utilitas (termasuk user tanpa menu, menu read-only, read=0, dan profil apa pun yang diberi menu), add-on tanpa akses Master, migrasi menu + sinkronisasi user berhak (Putri/Stefani), pemetaan error Drive, sanitasi header unduhan. Skenario UAT Bagian 13 tetap perlu diuji manual di staging. |

### 10.6 Validasi

| Aturan | Nilai | Catatan |
|---|---|---|
| Tipe file | `pdf` | `xlsx`/`docx` menunggu keputusan |
| Ukuran | 20 MB | `max:20480` (KB), selaras batas konfigurasi |
| Nama file | Sanitasi karakter `\/:*?"<>|` | Nama asli tetap disimpan untuk unduhan |
| Slot | Harus ada di registry dan `folder` tidak null | Mencegah path injection |
| Folder | Dicocokkan ulang dengan registry di server | Input user tidak pernah dipakai sebagai path |
| Duplikat | Checksum sama + slot sama | Ditawarkan sebagai "file identik", bukan langsung ditolak |

### 10.7 Keamanan

- Path folder **tidak** berasal dari request; hanya `slot_key` yang diterima, lalu dipetakan ke registry.
- Tanda tangan HMAC memakai `MODULE_SSO_KEY` yang sudah ada, dengan timestamp untuk mencegah replay.
- Pratinjau dan unduh lewat route ber-auth; tidak ada URL publik permanen.
- Nama file disanitasi sebelum dikirim ke Drive; `Content-Disposition` memakai nama tersanitasi.
- Tidak ada kredensial Drive di sisi browser.
- Setiap aksi menulis audit log dengan `user_id`, `ip`, dan `agent`.
- Akses fitur mengikuti izin menu `superuser.utility.product_document` pada `setting_user_menu` (per-user), bukan keanggotaan menu Master Product maupun whitelist profil; unggah/ganti mensyaratkan `read` + `create`/`update`.

### 10.8 Penanganan error

| Kondisi | HTTP | Pesan ke user |
|---|---|---|
| Validasi gagal | 422 | Pesan spesifik per field |
| Tidak berhak | 403 | `Anda tidak punya akses untuk mengunggah dokumen.` |
| Slot tidak dikenal | 404 | `Jenis dokumen tidak dikenali.` |
| Drive timeout | 502 | `Design Drive tidak merespons. Coba lagi atau hubungi IT.` |
| Drive menolak folder | 502 | `Folder tujuan tidak ditemukan di Design Drive.` |
| DB gagal setelah Drive sukses | 500 | `Dokumen terunggah tetapi gagal dicatat. Hubungi IT dengan kode {ref}.` |

Semua error Drive dicatat di `storage/logs/laravel.log` dengan `ref` yang sama seperti yang ditampilkan ke user.

### 10.9 Kebutuhan non-fungsional

| Aspek | Target |
|---|---|
| Waktu muat status slot | ≤ 1 detik untuk 8 slot (daftar Drive di-cache per folder per request) |
| Unggah 5 MB | ≤ 30 detik di jaringan kantor |
| Ukuran respons status | ≤ 20 KB |
| Kompatibilitas | Chrome/Edge 2 versi terakhir, Firefox ESR |
| Resolusi | Layar 1366×768 ke atas; halaman tidak overflow |
| Bahasa | Indonesia, istilah konsisten dengan menu yang ada |
| Log retensi | Mengikuti kebijakan `log_activities` yang berlaku |

---

## 11. Rencana Pengembangan

### 11.1 Fase

| Fase | Isi | Prasyarat | Perkiraan | Status |
|---|---|---|---|---|
| 0. Kesepakatan | Konfirmasi endpoint upload Drive, auth endpoint, daftar profil, aturan versi | Review PRD ini | 2-3 hari | **Selesai** |
| 1. Fondasi | Migration, model, config registry, service, route, otorisasi, unit test | Fase 0 selesai | 3-4 hari | **Selesai** — termasuk `ProductDocumentUploadTest` |
| 2. UI | Halaman Utilitas, drag & drop, progres, status, riwayat | Fase 1 | 3-4 hari | **Selesai** — termasuk redesign modern & alur tanpa hapus |
| 3. Integrasi Drive | `DesignDriveClient`, HMAC, penanganan error, uji ke staging Drive | Endpoint Drive tersedia | 2-3 hari | **Selesai** — terintegrasi dengan `UploadController@upload` |
| 4. UAT | Skenario Bagian 13 dengan Admin Sales dan Finance Staff | Fase 2 dan 3 | 2 hari | **Terpenuhi di production** — fitur sudah dipakai nyata (update 23 Des 2026) |
| 5. Rilis | Feature flag, monitoring, dokumentasi pengguna | UAT lolos | 1 hari | **Selesai** — live di production dengan `DESIGN_DRIVE_UPLOAD_ENABLED` aktif (update 23 Des 2026) |

### 11.2 Kebutuhan di sisi Design Drive (repo terpisah)

Status per 22 Des 2026:

| Kebutuhan | Status | Catatan |
|---|---|---|
| Folder `01_PRODUCTS/04_PL_GCF` dan `05_PL_SENSES` ada dan dapat ditulis | **Selesai** | Sudah berisi PDF PL dan PD |
| Folder `01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE` dan `02_NON FINE FRAGRANCE` | **Selesai** | Dipakai slot PPI FF dan PPI NON FF |
| `POST /api/upload` menerima PDF | **Selesai** | `UploadController@upload`, route `routes/api.php:24` |
| Auth non-session untuk endpoint upload | **Selesai** | HMAC-SHA256 `MODULE_SSO_KEY`, payload `TRS|timestamp|sha256(file)`, leeway 60 detik |
| `pdf` masuk allowlist mime | **Selesai** | `mimes:pdf`, `max:20480` |
| Invalidasi cache list setelah upload | **Selesai** | `Cache::forget('drive_list_' . md5($relative))` |
| Sanitasi nama file & anti-duplikat | **Selesai** | `[^A-Za-z0-9_-]+` → `_`, sufiks `_1`, `_2` bila `replace=0` |
| `MODULE_SSO_KEY` terpasang di `.env` | **Selesai** | Produksi dan `.env` lokal `designDrive` sudah diisi dan disamakan dengan `ppi-dist` |
| Respons JSON untuk create folder | **Tidak diubah** | Di luar lingkup fitur unggah dokumen |

Kolom `max_versions` di konfigurasi ppi-dist masih ada (default 10) tetapi **tidak dipakai lagi** karena pemangkasan riwayat (`prune`) dihapus bersama fitur hapus.

### 11.3 Feature flag

Unggahan di balik `config('design_drive.enabled')`. Bila `false`, tombol tetap tampil untuk melihat dan mengunduh, tetapi aksi unggah dinonaktifkan dengan keterangan. Memungkinkan rilis UI sebelum Drive siap.

---

## 12. Acceptance Criteria Ringkas

Fitur dinyatakan selesai bila seluruh butir berikut terbukti di lingkungan staging:

1. User berizin (mis. Putri setelah migrasi/sync) melihat menu **Utilitas › Dokumen PL / PD** dan berhasil mengunggah PDF ke `01_PRODUCTS/04_PL_GCF`.
2. User berizin berikutnya dapat mengganti file yang sama; versi lama tetap dapat diunduh dari riwayat.
3. User tanpa izin menu `superuser.utility.product_document` (mis. Stefani/Finance atau Sales tanpa add-on) tidak melihat menu dan mendapat 403 bila memanggil endpoint langsung; akses menu Master Product saja tidak membuka endpoint Utilitas.
4. File 21 MB ditolak dengan pesan ukuran; file `.exe`/`.docx` ditolak dengan pesan tipe.
5. Drive dimatikan saat uji: muncul pesan 502, tidak ada dokumen aktif baru, tombol coba lagi berfungsi.
6. Setiap unggah dan ganti tercatat di `log_activities` dengan user dan IP.
7. Slot PD GCF/PD Senses dan slot PPI FF/PPI NON FF mengunggah ke folder masing-masing tanpa saling menimpa PL vs PD.
8. Halaman Utilitas dapat dioperasikan dengan keyboard (pill brand dan dropzone fokus terlihat).
9. Tidak ada URL pratinjau yang dapat dibuka tanpa login.
10. Halaman Product List tetap berfungsi seperti sebelumnya, termasuk Print PL / PD; tombol Dokumen PL/PD tidak lagi tampil di Master Product.
11. Saat halaman Utilitas dibuka pada database kosong, file terbaru di folder Drive otomatis tampil sebagai **File aktif** (sinkronisasi).
12. Halaman Utilitas menampilkan 8 slot dalam 4 pill brand (GCF, Senses, PPI FF, PPI NON FF); brand pertama langsung aktif.
13. Tidak ada tombol/route hapus; mengganti file dengan nama sama menghasilkan file baru (`_1`) dan file lama tetap ada di Drive serta riwayat.
14. Migrasi menu idempotent: Putri (profil Admin) mendapat baris `setting_user_menu` untuk menu Utilitas tanpa perubahan profil/add-on; Stefani (Finance) tidak mendapat baris tersebut.
15. Add-on `dokumen_produk_plpd` pada user dengan profil non-master hanya menambah menu Utilitas › Dokumen PL / PD (read/create/update) dan tidak menambah akses `superuser.master.product`.

---

## 13. Skenario Uji

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| T-01 | Unggah pertama | Admin Sales buka halaman, tab GCF, kartu PL, pilih PDF 1 MB | Sukses, kartu menampilkan file, v1 aktif |
| T-02 | Ganti dokumen | Unggah file kedua pada slot sama | Konfirmasi muncul, v2 aktif, v1 tersimpan |
| T-03 | Unduh versi lama | Buka riwayat, unduh v1 | File v1 terunduh dengan nama asli |
| T-04 | Tipe salah | Unggah `.docx` saat hanya `pdf` diizinkan | Ditolak 422, pesan tipe file |
| T-05 | Ukuran lebih | Unggah 21 MB | Ditolak, pesan batas 20 MB |
| T-06 | Tanpa hak | Sales memanggil `POST` endpoint langsung | 403, tidak ada baris baru |
| T-07 | Drive mati | Matikan Drive, unggah | 502, pesan jelas, tidak ada dokumen aktif |
| T-08 | PL dan PD satu folder | Unggah PL lalu PD pada brand sama | Kedua file berdampingan di `04_PL_GCF`, tidak saling menimpa |
| T-09 | Nama file aneh | Unggah `PL (GCF) #1.pdf` | Sukses, nama tersanitasi, unduhan benar |
| T-10 | Dua tab | Unggah bersamaan slot sama dari dua browser | Satu sukses, satu ditolak dengan pesan versi berubah |
| T-11 | Tanpa hapus | Periksa UI, route, dan panggilan langsung endpoint `DELETE` | Tidak ada tombol hapus; endpoint tidak terdaftar (404/405) |
| T-12 | Keyboard | Operasikan halaman tanpa mouse | Semua aksi tercapai, fokus terlihat |
| T-13 | Sinkronisasi Drive | Kosongkan `product_documents`, buka halaman saat folder Drive berisi 2 file PL bertanggal beda | File terbaru tampil sebagai File aktif v1 dengan tag "Terdeteksi otomatis dari Design Drive"; file lain muncul di riwayat |
| T-14 | Nama file sama | Unggah file dengan nama identik dua kali | File kedua tersimpan sebagai `nama_1.pdf`, versi bertambah, file pertama tetap dapat diunduh |
| T-15 | 8 slot | Buka halaman dan cek setiap pill brand | GCF, Senses, PPI FF, PPI NON FF masing-masing menampilkan kartu PL dan PD dengan folder yang benar |
| T-16 | Filter PL/PD | Folder berisi PL dan PD | Kartu PL hanya menampilkan file PL; kartu PD hanya file PD |

---

## 14. Risiko & Mitigasi

| Risiko | Dampak | Kemungkinan | Mitigasi |
|---|---|---|---|
| ~~Endpoint upload PDF Drive belum ada~~ | — | — | **Selesai** — `UploadController@upload` tersedia; ppi-dist sudah terintegrasi |
| `MODULE_SSO_KEY` belum ada di `.env` designDrive lokal | SSO selalu ditolak, uji lokal gagal | Tinggi (lokal) | Produksi sudah terpasang; isi key lokal sebelum uji integrasi |
| `/api/list` dan `/api/file` terbuka tanpa auth | Price list dapat diunduh siapa pun yang tahu base64 path | Tinggi | Catat sebagai temuan keamanan terpisah; bila ditutup, sesuaikan `GenerateProductAssets` |
| ~~Cache list 90 detik~~ | — | — | **Selesai** — endpoint upload memanggil `Cache::forget` |
| PL dan PD berbagi folder | File satu jenis tampil di slot jenis lain | Sedang | **Dimigasi** — `filterSlotFiles()` memisahkan berdasarkan nama (`price_list`/`pl` vs `product_list`/`pd`); upload `replace=0` + nama unik `_1` mencegah timpa |
| Auto-sync salah memilih file | File manual dengan nama cocok bisa dianggap aktif | Rendah | Hanya file yang cocok pola jenis dokumen yang dipertimbangkan; file terbaru berdasarkan tanggal `YYYYMMDD`; riwayat tetap menyimpan versi lama |
| Generator PL/PD bergantung pada satu komputer | Dokumen tidak bisa dibuat saat mesin mati | Sedang | Di luar lingkup, tetapi catat sebagai utang teknis; sediakan unggah manual sebagai jalur cadangan |
| Dua user mengganti bersamaan | Versi tertimpa | Rendah | Upload `replace=0` membuat nama unik sehingga file tidak tertimpa; nomor versi DB mengikuti urutan simpan |
| File besar memenuhi storage Drive | Unggahan gagal | Rendah | Batas 20 MB; **tidak ada pemangkasan versi otomatis** karena fitur hapus dibatalkan — perlu pemantauan storage berkala |
| Path absolut dan kredensial hardcoded di generator lama | Tidak portabel, risiko kredensial | Sedang | Jangan ditiru di fitur baru; gunakan `config`/`env`; jadwalkan perbaikan terpisah |
| Route `product.json` tidak terdaftar | DataTable halaman mungkin bermasalah | Sedang | Verifikasi sebelum mulai; perbaiki bila terbukti |

---

## 15. Pertanyaan Terbuka & Keputusan

Status per 22 Des 2026:

1. **Akses.** **Diputuskan (rev.6):** fitur dipindah ke menu **Utilitas** dan akses berbasis izin menu `superuser.utility.product_document` / add-on `dokumen_produk_plpd` (per-user), bukan whitelist profil. Putri (profil `Admin` tetap) mendapat menu baru lewat migrasi/sync; Stefani (profil `Finance` tetap) belum diberi akses sampai kebutuhan dokumen pendukung COA/MSDS ditetapkan (opsi a). Print PL / PD tetap di Master Product. Setting user tetap memakai mekanisme profil + add-on yang ada (tanpa perubahan profil/add-on khusus).
2. **Tipe file.** **Diputuskan:** hanya `pdf` (`allowed_mimes = ['pdf']`).
3. **Batas ukuran.** **Diputuskan:** 20 MB (dapat diubah lewat `DESIGN_DRIVE_MAX_KB`).
4. **Versi.** **Diputuskan:** simpan semua versi, tidak ada pemangkasan otomatis dan tidak ada hapus. Kolom `max_versions` di konfigurasi tidak dipakai.
5. **Approval.** **Belum diputuskan** — saat ini dokumen langsung dianggap resmi setelah diunggah.
6. **Sisi Drive.** **Selesai:** `UploadController@upload` sudah ada di repo designDrive.
7. **Auth endpoint upload.** **Diputuskan:** HMAC-SHA256 `MODULE_SSO_KEY`, payload `TRS|timestamp|sha256(file)`.
8. **Penamaan file.** **Diputuskan:** pertahankan nama dari generator; Drive menyanitasi nama dan menambah sufiks `_1`, `_2` bila nama sama.
9. **Cakupan "primary product" berikutnya.** **Belum diputuskan** — registry sudah dapat diperluas dengan menambah entri di `config/design_drive.php`.
10. **Hapus dokumen.** **Diputuskan (22 Des 2026):** fitur hapus dibatalkan; hanya unggah/ganti sebagai versi baru.
11. **Folder PPI.** **Diputuskan:** PPI FF → `01_PRODUCTS/03_PROJECT/01_FINE FRAGRANCE`, PPI NON FF → `01_PRODUCTS/03_PROJECT/02_NON FINE FRAGRANCE`.
12. **Menu Utilitas & akses per-user.** **Diputuskan (23 Des 2026):** menu top-level **Utilitas** berisi item **Dokumen PL / PD** dengan halaman penuh; grup `utility` dan add-on `dokumen_produk_plpd` ditambahkan di `config/access_matrix.php`; migrasi insert menu + baris user yang berhak; item/menu dokumen pendukung (COA/MSDS, dll.) menyusul setelah kebutuhan ditetapkan.

---

## 16. Lampiran — Rujukan Kode

| Topik | Lokasi |
|---|---|
| Toolbar dan modal Print PL / PD | `resources/views/superuser/master/product/index.blade.php:3-29`, `:244-284` |
| Generator PL/PD | `app/Http/Controllers/Superuser/Master/ProductController.php:836-925` |
| Route product | `routes/superuser/master.php:31-69` |
| Middleware modul | `app/Providers/RouteServiceProvider.php:93-98` |
| Definisi modul DSG | `config/modules.php:82-90` |
| SSO antar modul | `app/Services/ModuleSsoService.php:19-48` |
| Integrasi Drive baca | `app/Http/Controllers/ProductAssetsController.php:96-100` |
| Pemetaan folder produk | `database/migrations/2026_04_01_161907_create_product_assets_table.php`, `2026_04_01_162021_create_folder_mappings_table.php` |
| Pengisi pemetaan | `app/Console/Commands/GenerateProductAssets.php:243-246`, `:348` |
| Profil akses | `config/access_matrix.php:88-98`, `:154-157`, `:197-249` |
| Resolver profil | `app/Services/MenuAccessService.php:46-110` |
| Permission per menu | `database/migrations/2020_12_31_190123_create_setting_user_menu_table.php:18-27` |
| Role Spatie | `database/seeds/SuperuserRole.php:15-30` |
| Audit log | `app/Helper/LogActivity.php:11-33`, `app/Entities/Account/LogActivitys.php:14` |
| Pola upload | `app/Http/Controllers/Superuser/Finance/NotaKreditFinanceController.php:192-231` |
| Pola file privat | `app/Http/Controllers/Superuser/Penjualan/PengajuanProformaController.php:101-120` |
| Modal reusable | `resources/views/superuser/component/modal-manage.blade.php:1-8` |
| Implementasi — config slot | `config/design_drive.php` |
| Implementasi — service dokumen | `app/Services/DesignDrive/ProductDocumentService.php` |
| Implementasi — klien Drive | `app/Services/DesignDrive/DesignDriveClient.php` |
| Implementasi — controller | `app/Http/Controllers/Superuser/Utility/ProductDocumentController.php` |
| Implementasi — route | `routes/superuser/utility.php` (grup `product_document.*`) |
| Implementasi — menu & akses | `resources/views/superuser/component/menu.blade.php`, `config/access_matrix.php`, `database/migrations/2026_12_23_000001_add_product_document_to_setting_menu.php` |
| Implementasi — model & migration | `app/Entities/Master/ProductDocument.php`, `database/migrations/2026_12_21_000001_create_product_documents_table.php` |
| Implementasi — halaman | `resources/views/superuser/utility/product_document/index.blade.php` |
| Implementasi — JS | `public/js/superuser/utility/product-documents.js` |

### 16.1 Rujukan designDrive

| Topik | Lokasi |
|---|---|
| Route API | `routes/api.php:11-32`, upload di `:24` |
| Upload API (PDF) | `app/Http/Controllers/Api/UploadController.php:25-142` |
| Route web Drive | `routes/drive.php:74`, `:90`, `:123` |
| List dan file API | `app/Http/Controllers/ApiFolderController.php:21-125` |
| Cache list 90 detik | `app/Http/Controllers/ApiFolderController.php:38` |
| Create folder API | `app/Http/Controllers/Api/FolderController.php:15-66` |
| Upload marketing | `app/Http/Controllers/DriveController.php:525-700` |
| Guard path | `app/Http/Controllers/DriveController.php:1207-1210` |
| Sanitasi nama file | `app/Http/Controllers/DriveController.php:573-590` |
| Anti-duplikat nama | `app/Http/Controllers/DriveController.php:623-651` |
| Create folder web | `app/Http/Controllers/DriveController.php:784-812` |
| Verifikasi SSO | `app/Support/ModuleSso.php:17-105` |
| Key SSO | `config/services.php:43-49` |
| Login SSO | `app/Http/Controllers/Auth/ModuleSsoController.php:22-99` |
| Guard Drive | `app/Http/Middleware/DriveAuth.php:15-52` |
| Root storage | `app/Http/Controllers/ApiFolderController.php:13-16` |

---

## 17. Riwayat Perubahan Dokumen

| Versi | Tanggal | Perubahan |
|---|---|---|
| rev.1 | 20 Des 2026 | Draft awal PRD. |
| rev.2 | 21 Des 2026 | Verifikasi repo designDrive: folder tujuan sudah ada, PL/PD satu folder, endpoint upload belum ada, temuan keamanan API baca. |
| rev.3 | 22 Des 2026 | Status menjadi **Implemented**: 8 slot (tambah PPI FF & PPI NON FF), integrasi `POST /api/upload` (path relatif terhadap `01_PRODUCTS`, HMAC, `replace=0`, nama tersanitasi), sinkronisasi file aktif dari Drive, versioning tanpa pemangkasan, penghapusan fitur hapus, endpoint `downloadFile` untuk versi lama, redesign UI/UX popup modern (segmented pill brand, panel File aktif, badge, konfirmasi ganti versi), acceptance & skenario uji diperbarui. |
| rev.4 | 22 Des 2026 | Finalisasi UI/UX popup: topbar ringkasan dihapus; tab brand diganti pill selector full-custom (bukan komponen Bootstrap `nav-tabs`); kartu hanya punya dropzone tunggal untuk unggah/ganti versi (tombol Ganti File/Lihat/Unduh dihapus); tombol **Lihat file aktif** dipindah ke panel File aktif sebagai icon button dan memakai route `{slot_key}/file?name=` (tidak bergantung row `product_documents`); tombol **Print PL / PD** ditaruh di kanan pemilih brand; perbaikan bug URL double-slash (`document//{slot}`) yang menyebabkan 404 pada history/file/download/upload karena `route()` index menghasilkan trailing slash — `baseUrl()` kini men-strip trailing slash. |
| rev.5 | 23 Des 2026 | Perbaikan hasil review: otorisasi kini mengecek izin menu `setting_menu` (`read` untuk lihat/unduh, `create`/`update` untuk unggah) selain profil; nomor versi dihitung di dalam transaksi setelah upload Drive dengan lock + retry error duplikat/deadlock, kegagalan DB setelah Drive sukses mengembalikan pesan + ref dan mencatat orphan di log; daftar Drive diambil paralel (`listFilesMany`) dengan timeout daftar terpisah (8 detik) dan error Drive dibedakan dari folder kosong (`drive_error` + peringatan di popup) sementara dokumen DB tetap tampil; status HTTP error Drive dipetakan sesuai respons (404/500/502) dengan pesan Indonesia + ref; header unduhan disanitasi + `filename*`; test fitur `ProductDocumentUploadTest` ditambahkan. |
| rev.6 | 23 Des 2026 | Fitur dipindah dari Master › Product › List ke menu top-level **Utilitas › Dokumen PL / PD** (halaman penuh, bukan modal); tombol/modal/script di Master Product dihapus, tombol Print PL / PD tetap di Master Product. Route dipindah ke `routes/superuser/utility.php` (`superuser.utility.product_document.*`), controller pindah ke `Superuser\Utility`, halaman di `resources/views/superuser/utility/product_document/index.blade.php`, JS di `public/js/superuser/utility/product-documents.js` (load status dari `data-url-status`, tanpa print handler). Otorisasi whitelist profil diganti murni izin menu `setting_user_menu` (`read` + `create`/`update`; `read=0` menolak upload) dengan bypass superuser. Ditambahkan grup `utility` + add-on `dokumen_produk_plpd` di `config/access_matrix.php`, migrasi idempotent `2026_12_23_000001_add_product_document_to_setting_menu.php` (insert menu + baris `setting_user_menu` untuk user yang berhak tanpa mengubah profil/add-on), `MenuAccessService::flush` mereset cache menu key. Putri (profil Admin tetap) mendapat akses lewat migrasi; Stefani (Finance) belum diberi akses (opsi a). Test menjadi 10 test / 74 assertion. |
| rev.7 | 23 Des 2026 | Review kode ulang vs PRD (lihat 1.3): implementasi dinyatakan sesuai, test `ProductDocumentUploadTest` 10 test / 74 assertion lulus ulang; Fase 4–5 ditandai terpenuhi karena fitur sudah live di production. Perbaikan konsistensi dokumen: FR-12 diubah — Print PL / PD tetap eksklusif di Master › Product › List dan tidak diduplikasi di halaman Utilitas; istilah "popup/modal" sisa rev.4–5 diganti "halaman" pada FR, wireframe, aksesibilitas, diagram, dan skenario uji. |
| rev.8 | 24 Des 2026 | Dokumentasi deployment production (lihat 1.4): struktur rev.6/7 live, catatan deploy file, perbaikan `menu.blade.php` production, dan migrasi `2026_12_23` via `--path`. Tidak ada perubahan requirement/implementasi. |

Ringkasan berkas yang diubah/ditambah untuk fitur ini (repo `ppi-dist`, branch `dev-1.2`):

| Berkas | Status |
|---|---|
| `config/design_drive.php` | Baru |
| `app/Services/DesignDrive/DesignDriveClient.php` | Baru |
| `app/Services/DesignDrive/DesignDriveException.php` | Baru |
| `app/Services/DesignDrive/ProductDocumentService.php` | Baru |
| `app/Http/Controllers/Superuser/Utility/ProductDocumentController.php` | Baru (pindah dari Master pada rev.6) |
| `app/Entities/Master/ProductDocument.php` | Baru |
| `database/migrations/2026_12_21_000001_create_product_documents_table.php` | Baru |
| `database/migrations/2026_12_23_000001_add_product_document_to_setting_menu.php` | Baru (rev.6) |
| `resources/views/superuser/utility/product_document/index.blade.php` | Baru (pindah dari modal Master pada rev.6) |
| `public/js/superuser/utility/product-documents.js` | Baru (pindah dari JS Master pada rev.6) |
| `resources/views/superuser/component/menu.blade.php` | Diubah (dropdown Utilitas) |
| `config/access_matrix.php` | Diubah (grup `utility`, add-on `dokumen_produk_plpd`) |
| `resources/views/superuser/master/product/index.blade.php` | Diubah (tombol/modal/script fitur dihapus; Print PL/PD tetap) |
| `routes/superuser/utility.php` | Diubah (grup route `product_document.*`) |
| `routes/superuser/master.php` | Diubah (grup route `product.document.*` dihapus) |
| `docs/prd-upload-dokumen-pl-pd-design-drive.md` | Diubah (rev.7) |
| `docs/prd-upload-dokumen-pl-pd-design-drive.xlsx` | Diubah (rev.7) |

Catatan: repo `designDrive` tidak diubah dari sisi ppi-dist pada fitur ini; endpoint `UploadController@upload` dan route `POST /api/upload` sudah tersedia di repo tersebut dan hanya dibaca sebagai acuan integrasi.
