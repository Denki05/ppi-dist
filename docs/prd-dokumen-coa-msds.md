# PRD — Dokumen COA & MSDS per Produk

| | |
|---|---|
| **Status** | **Draft rev.8 — Fase 1–2 selesai & teruji lokal** — siap deploy/UAT; Fase 3 (Master Product), 4 (API modul), 5 (UAT Stefani) belum. Lihat §17 Status Implementasi |
| **Tanggal** | 24 Des 2026 |
| **Pemilik fitur** | Admin Sales / Finance (menunggu penetapan final) |
| **Referensi** | `prd-upload-dokumen-pl-pd-design-drive.md` (rev.7, **sudah diimplementasikan & live di production**) |

---

## 1. Ringkasan Eksekutif

User melaporkan kebutuhan dokumen **COA (Certificate of Analysis)** dan **MSDS (Material Safety Data Sheet)** per produk. Berbeda dengan PL/PD yang berfungsi sebagai daftar harga/produk per brand, COA/MSDS adalah dokumen teknis per produk — dan yang terpenting, **per batch** karena isinya (hasil uji, komposisi, tanggal kedaluwarsa) mengikuti batch produksi.

Kebutuhan paling kritis datang dari user Finance Kasir: dokumen bisa berubah mendadak ketika batch produk kedaluwarsa namun masih layak jual dan diganti batch baru. Akibatnya:

1. User lain yang membutuhkan dokumen harus **selalu mendapat file versi terbaru** — tidak boleh melihat/mengunduh file lama.
2. File lama **tidak boleh bisa diunduh** setelah diganti.

Dokumen ini menjadi acuan pengerjaan: requirement yang sudah dikonfirmasi, temuan teknis dari review kode, opsi desain, dan daftar pertanyaan terbuka yang harus dijawab sebelum implementasi.

### 1.1 Informasi yang sudah dikonfirmasi (dari user, 24 Des 2026)

| Poin | Konfirmasi |
|---|---|
| Cakupan | **Per product, bukan per kemasan** (`master_products`, bukan `master_products_packaging`) |
| Pola upload | **Manual oleh user yang berwenang**, mirip Dokumen PL/PD |
| Keperluan | **Referensi internal saja** — belum ada integrasi ke transaksi (DO/invoice/dll) |
| UI | **Item menu Utilitas terpisah** dengan izin/add-on sendiri |
| Kasus kritis | Batch expired tapi masih layak jual → dokumen diganti → file lama **tidak boleh ter-download**, user lain selalu dapat versi terbaru |
| Multi-batch | **1 produk bisa punya 2+ batch**, masing-masing dengan COA & MSDS sendiri. Contoh nyata: Pink Chiffon (`SJA 13051`, Senses) punya batch `37196`, `36301`, `36307`, `35586`, `35170`, `33839` |
| Tabel | **Tabel sendiri** — tidak memakai tabel `halal_*` yang sudah ada (beda konteks) |
| Penyimpanan | **Modul transaksi (ppi-dist)** — storage lokal, bukan Design Drive |
| Versioning | **Versioning per file** — riwayat versi tetap dicatat; file yang bisa diunduh user hanya versi aktif (file lama tidak ter-serve) |
| Uploader | **Stefani (Finance Kasir)** — pemohon & pengelola dokumen |
| Format file | **Multi file** — bukan PDF saja (PDF + format dokumen lain, detail MIME di §10.6) |
| Riwayat versi | Nama file versi lama **tetap tampil sebagai history**, tetapi **tidak bisa diunduh** |
| Tanggal expired | **Disimpan sebagai field data** (`expired_date`) sebagai penanda — tidak mengandalkan pembacaan isi file |
| Master Product | **Tampil sebagai data pendukung** di Master › Product (status + akses dokumen aktif) |
| API modul lain | Dikerjakan **paralel** — kontrak API generik disiapkan dulu, modul onboard belakangan |

### 1.2 Keputusan arsitektur yang sudah dikonfirmasi (24 Des 2026)

1. **Penyimpanan file di modul transaksi** (`storage/app/` ppi-dist), bukan Design Drive — sekaligus memenuhi requirement "file lama tidak ter-download" tanpa mengubah repo designDrive.
2. **Tabel database baru sendiri** untuk batch & dokumen COA/MSDS — preseden struktur boleh merujuk sistem Halal, tapi tabel tidak dipakai bersama.
3. **Versioning per file**: setiap ganti membuat versi baru; metadata semua versi tersimpan; yang di-serve ke user/API hanya versi `is_active`.
4. **Dokumen independen per batch**: pasangan (produk, batch) punya COA dan MSDS masing-masing.

---

## 2. Latar Belakang & Masalah

### 2.1 Kondisi saat ini

- Tidak ada fitur COA/MSDS di ppi-dist. Tidak ada tabel, route, UI, maupun API untuk dokumen jenis ini.
- Dokumen COA/MSDS saat ini (bila ada) dikelola di luar sistem — kemungkinan di folder Drive/manual — sehingga tidak ada jaminan versi yang dipegang user adalah yang terbaru.
- Data batch sudah ada parsial: `receiving_detail.no_batch` mencatat nomor batch per baris penerimaan barang, dan satu receiving boleh punya beberapa baris batch berbeda untuk produk yang sama. Namun **tidak ada master batch** dan **tidak ada field tanggal expired** di manapun (produk, receiving, stock).
- PL/PD sudah live di production dengan pola: halaman Utilitas, upload ke Design Drive, versioning, akses per-user via `setting_user_menu` + add-on.

### 2.2 Masalah yang diselesaikan

| # | Masalah | Dampak tanpa fitur |
|---|---|---|
| M1 | Dokumen COA/MSDS tersebar di luar sistem, tidak ada versi terkendali | User mengunduh file lama yang sudah tidak berlaku |
| M2 | Pergantian batch (expired tapi masih layak jual) tidak tercatat di sistem | Dokumen tidak sinkron dengan batch yang benar-benar dijual |
| M3 | Tidak ada cara modul lain (AO, dll) mengambil dokumen produk secara resmi | Modul lain mengandalkan salinan manual yang cepat basi |
| M4 | File lama masih bisa diunduh dari Design Drive (`/api/file` tanpa auth) | Persyaratan "file lama jangan terdownload" tidak terpenuhi bila pakai pola PL/PD apa adanya |

---

## 3. Tujuan & Metrik Keberhasilan

### 3.1 Tujuan

1. Menyediakan satu sumber kebenaran dokumen COA/MSDS per (produk, batch) yang selalu menunjuk file terbaru.
2. Menjamin file yang digantikan tidak lagi dapat diunduh user manapun.
3. Menyediakan API read-only ber-auth untuk modul lain mengambil dokumen versi aktif.
4. Mengelola siklus batch: mencatat batch dan tanggal expired produk.

### 3.2 Metrik *(draft)*

- 100% request unduh dokumen mengembalikan file aktif terbaru.
- 0 akses berhasil ke file yang sudah digantikan.
- Waktu ganti dokumen ≤ alur upload PL/PD (target < 30 detik per file).

---

## 4. Ruang Lingkup

### 4.1 Termasuk *(draft — menunggu konfirmasi)*

- Menu **Utilitas › Dokumen COA/MSDS** dengan halaman pengelolaan dokumen.
- Upload/ganti/pratinjau/unduh COA & MSDS per produk per batch.
- Pencatatan nomor batch dan tanggal expired terkait produk.
- Penyimpanan file dengan jaminan file lama tidak dapat diunduh.
- API read-only ber-auth untuk modul lain.
- Audit log setiap upload/ganti.
- Akses per-user via profile + add-on (pola `setting_user_menu`).
- **Status dokumen COA/MSDS sebagai data pendukung di Master › Product** (read-only).

### 4.2 Tidak termasuk (diasumsikan)

- Integrasi dokumen ke dokumen transaksi (DO, invoice, surat jalan) — kebutuhan hanya referensi internal.
- Parsing/validasi isi COA/MSDS (nomor seri, parameter uji, dsb).
- Notifikasi otomatis ke user ketika dokumen diganti *(kecuali ditambahkan nanti)*.
- Migrasi dokumen lama yang tersebar di luar sistem.
- Multi-bahasa / dokumen non-PDF.

### 4.3 Di luar batas tetapi perlu diputuskan

- ~~Apakah COA/MSDS juga perlu muncul di halaman Master › Product?~~ **Diputuskan: ya, sebagai data pendukung read-only (FR-11).**
- ~~Apakah modul lain perlu akses API? Modul mana?~~ **Diputuskan: API generik disiapkan; daftar modul & onboarding paralel.**
- Apakah batch perlu menjadi master data tersendiri (diputuskan ya — `product_batches`) **dan apakah modul gudang perlu membaca/menulis batch ini** (mis. sinkron expired ke receiving)? — masih terbuka, tidak memblokir fase 1–2.

---

## 5. Aktor & Hak Akses

### 5.1 Aktor

| Aktor | Peran | Status |
|---|---|---|
| **Stefani (Finance Kasir, id 31)** | **Uploader & pengelola dokumen** — memegang kewenangan edit COA/MSDS saat pergantian batch expired | **Dikonfirmasi** |
| User berwenang lain | Upload/ganti bila diberi add-on `dokumen_coa_msds` | Mengikuti add-on; default hanya Stefani |
| Modul lain (AO, WMS, dll) | Konsumen read-only via API | Perlu daftar modul & kebutuhannya (Q-06) |
| Superuser | Bypass semua izin (pola `is_superuser`) | Seperti biasa |

### 5.2 Matriks izin *(draft)*

| Aksi | read | create | update | delete | approve | print |
|---|---|---|---|---|---|---|
| Lihat daftar & unduh file aktif | 1 | | | | | |
| Upload dokumen baru | | 1 | | | | |
| Ganti dokumen (versi baru) | | | 1 | | | |
| Hapus dokumen/batch | | | | ? | | |
| Kelola data batch & expired | | | ? | | | |

Catatan: FR-08 PL/PD (hapus) **dibatalkan** atas pertimbangan audit — untuk COA/MSDS perlu diputuskan apakah "ganti" cukup menonaktifkan file lama (file tetap tersimpan tapi tidak ter-serve) atau ada kebutuhan hapus sama sekali.

### 5.3 Cara penegakan

- Otorisasi menu: `MenuAccessService::allows($user, 'superuser.utility.product_coa_msds', $ability)` — pola sama dengan PL/PD.
- Add-on baru di `config/access_matrix.php`, mis. `dokumen_coa_msds`, dengan grup `utility` diperluas atau grup tersendiri.
- API modul lain: middleware apikey baru (pola `ao.apikey`/`user.apikey`), scope read-only.
- Download file hanya lewat controller ber-auth ppi-dist; **tidak ada URL file publik**.

---

## 6. Kondisi Sistem Saat Ini (hasil galian, 24 Des 2026)

### 6.1 Struktur produk

```
master_products (Product)          ← "per product" = level ini (code, name, brand_name)
  └─ master_products_packaging (ProductPack)  ← kemasan/varian (code, packaging_id)
        └─ receiving_detail.product_packaging_id → no_batch (batch penerimaan)
```

- Dokumen COA/MSDS ditautkan ke **`master_products.id`/`code`**, bukan ke ProductPack.
- Batch direkam di `receiving_detail.no_batch` per baris penerimaan — **bukan master data**, dan satu `no_batch` dapat muncul di beberapa baris/kemasan dari receiving berbeda.

**Data `no_batch` nyata (verifikasi 24 Des 2026):**

- Mayoritas **numerik murni** (mis. Pink Chiffon: `37196`, `36301`, `36307`, `35586`, `35170`, `33839`).
- Ada format vendor: `WO00031331`, `EA-0401316`, `EA-0343917/24C154168`, `111-1162`.
- **~14% baris (339 dari 2463) berisi multi-batch** dalam satu sel, dipisah `;` atau `/` (mis. `EA-0401316;EA-0381559`, `WO00024040;28579`) — kolom ini teks bebas tanpa normalisasi.
- Satu produk bisa punya banyak batch aktif bersamaan dan batch yang sama bisa masuk lewat beberapa kemasan — jadi identitas batch yang benar adalah **(product_id, no_batch ternormalisasi)**, bukan baris receiving.

**Implikasi desain:** `no_batch` disimpan sebagai **string ternormalisasi** (trim + case-fold, bukan integer); perlu mekanisme parse sel multi-batch (`;`, `/`) saat sinkronisasi dari receiving; master `product_batches` menampung pasangan (produk, batch) yang pernah diterima.

### 6.2 Tidak ada field tanggal expired

Pencarian `expired|exp_date|kadaluarsa|best_before` di entities, migrations, dan controller gudang **tidak menemukan field apapun** untuk tanggal kedaluwarsa produk/batch. Konsep "batch expired tapi masih layak jual" saat ini tidak tercatat di sistem — perlu diputuskan di mana menyimpan `expired_date` (lihat §10.3 dan §15).

### 6.3 Preseden penyimpanan dokumen per-produk: sistem Halal

Sistem sertifikat halal **sudah ada** dan menjadi preseden penting:

- `halal_documents` (file Excel/PDF + `tanggal_kedaluwarsa`, `nomor_sertifikat`, `file_path`), `halal_pdf_items`, `halal_lists`, `halal_helpers` (`master_product_id` ↔ dokumen).
- File disimpan **lokal** di `storage/app/halal/` — **bukan** Design Drive.
- Upload ulang versi baru dilakukan user dari halaman SH Produk.
- API read-only publik untuk landing site (`/api/halal/*`, middleware `cors.halal`).

Ini membuktikan pola "dokumen per produk + expiry + file lokal + API distribusi" sudah berjalan di codebase yang sama.

### 6.4 Masalah keamanan Design Drive (kritis untuk requirement M4)

Route designDrive **tanpa middleware auth**:

- `GET /api/list?path=...` → daftar file (path base64, mudah ditebak/di-brute-force)
- `GET /api/file?path=...` → `response()->file($fullPath)` — **siapa pun bisa mengunduh file mana pun** di bawah base path

Konsekuensi: pola versioning PL/PD (file lama tetap di folder Drive dengan nama unik) **tidak memenuhi** requirement "file lama jangan ter-download" — file lama tetap bisa diakses langsung via `/api/file` walau UI ppi-dist menyembunyikannya. Memenuhi requirement ini butuh salah satu:

- **(a)** File COA/MSDS disimpan di luar designDrive (storage lokal ppi-dist / storage module lain), atau
- **(b)** designDrive ditambah auth pada `/api/file` + `/api/list` (perubahan repo terpisah, berdampak ke konsumen existing termasuk PL/PD), atau
- **(c)** File tetap di Drive untuk arsip, tetapi yang di-serve ke user hanya file aktif — tetap tidak menutup akses langsung `/api/file`.

### 6.5 Pola API antar-modul yang sudah ada

`routes/api.php` memiliki grup ber-apikey: `ao.apikey` (modul AO/sys-af — SO, proforma, dokumen DO), `user.apikey`, `trial.sync`, middleware WMS (`Wms*Controller`), dan `cors.halal` (landing halal). Kontrak API COA/MSDS sebaiknya mengikuti pola yang sama: route ber-prefix + middleware apikey khusus, read-only.

### 6.6 Aset yang bisa dipakai ulang dari PL/PD

| Komponen | Reuse |
|---|---|
| `MenuAccessService` (allows/canSeeRoute/groups/addons/sync/flush) | Penuh — tinggal tambah route key & addon |
| Pola migrasi `setting_menu` + `setting_user_menu` | Penuh — migrasi baru serupa `2026_12_23` |
| `config/access_matrix.php` (grup `utility`, addons) | Tambah entri |
| `component/menu.blade.php` (dropdown Utilitas) | Tambah item menu baru |
| `ProductDocument`/`ProductDocumentService`/`DesignDriveClient` | **Sebagian** — desainnya slot-based statis; COA/MSDS per-produk-per-batch butuh model data & resolusi path berbeda (§10) |
| Halaman `utility/product_document` + JS | Referensi UI; halaman COA/MSDS perlu daftar produk + batch, bukan grid slot |

---

## 7. Kebutuhan Fungsional *(semua draft — menunggu konfirmasi)*

### FR-01 — Menu Utilitas › Dokumen COA/MSDS

- Item menu baru di dropdown Utilitas, route `superuser.utility.product_coa_msds.*`, nama sementara **"Dokumen COA/MSDS"**.
- Terlihat hanya bila user punya izin (grup/add-on), mengikuti pola `canSeeRoute`.

### FR-02 — Daftar produk & status dokumen

- Halaman menampilkan daftar produk (`master_products`) dengan indikator kelengkapan: ada/tidak COA, ada/tidak MSDS, per batch aktif.
- Pencarian produk (kode/nama), filter brand, filter status kelengkapan.

### FR-03 — Pengelolaan batch & tanggal expired

- User berwenang (Stefani dkk) dapat mencatat/mengubah nomor batch dan **tanggal expired** per produk.
- **`expired_date` adalah penanda wajib** — disimpan sebagai field data agar sistem dapat menandai/memperingatkan batch kedaluwarsa tanpa harus membaca isi file (keputusan user).
- Batch yang sudah tercatat bisa dipilih saat upload dokumen.
- Batch diisi via sinkronisasi dari `receiving_detail.no_batch` (parse multi-batch `;`/`/`) + input manual untuk batch tanpa jejak receiving.
- Pertanyaan terbuka: apakah sistem perlu **peringatan visual** untuk batch yang `expired_date`-nya lewat (mis. badge "Expired"/"Hampir expired")? Diasumsikan ya — murah dibuat, bernilai tinggi untuk kasus Finance Kasir.

### FR-04 — Upload COA/MSDS

- Upload file untuk pasangan (produk, batch, jenis dokumen); **format multi-file** — PDF, Excel (`xlsx`/`xls`), Word (`docx`), gambar (`jpg`/`png`) — daftar MIME final di §10.6.
- Bila dokumen untuk pasangan itu sudah ada → alur ganti versi (konfirmasi eksplisit seperti PL/PD).
- Upload pertama membuat record aktif; upload berikutnya menggantikan file aktif.
- Satu batch dapat punya COA **dan** MSDS sekaligus — diunggah terpisah per jenis dokumen.

### FR-05 — Ganti dokumen: file lama tidak dapat diunduh (KRITIS)

- Setelah ganti, **semua jalur unduh** (UI ppi-dist, API modul) hanya mengembalikan file aktif.
- File lama tidak dapat diakses lewat URL langsung manapun.
- Opsi penyimpanan menentukan implementasi (§10.2): file lama dihapus dari area publik, atau disimpan di arsip non-serve.

### FR-06 — Pratinjau & unduh file aktif

- Pratinjau/unduh via controller ber-auth; nama file unduhan informatif (mis. `COA_<kode_produk>_<batch>_v<n>.pdf`).

### FR-07 — Riwayat versi: metadata tampil, file tidak bisa diunduh

- Semua versi tetap tercatat di DB (nama file, versi, ukuran, checksum, uploader, waktu) dan **ditampilkan sebagai history** di UI.
- **Versi non-aktif tidak dapat diunduh** — baris history menampilkan nama file dengan status non-aktif, tanpa link/aksi unduh.
- File fisik versi lama tetap disimpan di storage privat untuk audit, tetapi tidak ada endpoint yang me-serve-nya.

### FR-08 — API read-only untuk modul lain

- Endpoint ber-apikey (pola `ao.apikey`) untuk: daftar produk yang punya dokumen, metadata dokumen aktif per (produk, batch), dan unduh/stream file aktif.
- Tidak ada endpoint tulis untuk modul lain.
- **Daftar modul konsumen belum ditentukan** — API didesain generik (per produk+batch, bukan per modul); onboarding modul (AO, WMS, dll) dikerjakan paralel dan cukup menambah apikey/scope baru tanpa mengubah kontrak.

### FR-09 — Audit log

- `LogActivity` pada upload/ganti/hapus data batch — pola sama dengan PL/PD.

### FR-10 — Feature flag

- `COA_MSDS_UPLOAD_ENABLED` / serupa, mengikuti pola `DESIGN_DRIVE_UPLOAD_ENABLED` — mematikan upload tanpa mematikan halaman.

### FR-11 — Tampilan pendukung di Master › Product

- Halaman Master › Product menampilkan **status kelengkapan dokumen COA/MSDS** sebagai data pendukung (mis. badge/indicator per produk atau section di detail produk).
- User dengan izin dapat membuka/mengunduh **file aktif** dari sana; user tanpa izin hanya melihat status atau tidak melihat apa pun — detail ikuti matrix izin yang sama.
- Data ini **read-only** di Master Product — upload/gedit tetap hanya di Utilitas (menghindari duplikasi titik edit).

---

## 8. Keputusan UI / UX *(draft)*

### 8.1 Prinsip

- Konsisten dengan halaman Utilitas PL/PD (desain sudah disetujui user).
- Bedanya: unit pengelolaan bukan "slot brand" melainkan **produk → batch → jenis dokumen** — UI perlu dua level (pilih produk, lalu kelola batch & dokumen).

### 8.2 Opsi layout yang dipertimbangkan

| Opsi | Deskripsi | Catatan |
|---|---|---|
| A. Satu halaman master-detail | Kiri daftar produk (pencarian/filter), kanan detail produk: tabel batch × COA/MSDS + aksi upload/ganti | Direkomendasikan — satu layar, mirip pola PL/PD |
| B. Halaman daftar produk → halaman detail per produk | Index produk → detail berisi batch & dokumen | Lebih scalable bila produk sangat banyak; 2 klik lebih dalam |
| C. Kelola batch di Master Product, dokumen di Utilitas | Batch & expired di halaman produk; upload dokumen tetap di Utilitas | Memisahkan concern; tapi user harus bolak-balik halaman |

### 8.3 Wireframe konsep (opsi A)

```
┌ Utilitas › Dokumen COA/MSDS ─────────────────────────────────────┐
│ [Cari produk...        ] [Brand ▾] [Status ▾]                     │
├──────────────────────┬───────────────────────────────────────────┤
│ DAFTAR PRODUK        │ DETAIL: <kode> — <nama produk>             │
│ ○ KodeA  NamaA   ✓✓  │ Batch │ COA          │ MSDS        │ Exp.  │
│ ○ KodeB  NamaB   ✓–  │───────┼──────────────┼──────────────┼───────│
│ ○ KodeC  NamaC   ––  │ B001  │ [PDF v3][Ganti│ [PDF v1][Up] │ 2027-…│
│ ...                  │ B002  │ [Belum ada][Up]│[Belum ada][Up]│ 2027-…│
│                      │ [+ Batch baru]                             │
└──────────────────────┴───────────────────────────────────────────┘
```

### 8.4 Status & microcopy *(draft)*

- Label status per sel: `Belum ada` / `v<n> · <tgl>` / `Ganti` / `Lihat`.
- Peringatan saat ganti dokumen: jelaskan bahwa file lama tidak akan bisa diunduh lagi — selaras requirement kritis Finance.

---

## 9. Alur *(draft)*

### 9.1 Alur upload/ganti dokumen

```
User (berizin) → pilih produk → pilih/tambah batch → pilih jenis (COA|MSDS)
→ pilih file → validasi (tipe/ukuran) → konfirmasi (bila ganti: peringatan file lama non-aktif)
→ simpan file aktif + catat metadata + audit → tampil versi baru
```

### 9.2 Alur "file lama tidak terdownload"

```
Ganti dokumen → record DB menunjuk file baru (is_active) → file lama:
  Opsi A (storage lokal): file fisik lama dihapus / dipindah ke arsip non-public
  Opsi B (Drive + auth): butuh perubahan designDrive; SEMENTARA TIDAK MEMENUHI requirement
→ semua endpoint unduh hanya resolve file aktif → 404/410 untuk file lama
```

### 9.3 Alur konsumsi modul lain

```
Modul (AO/dll) → GET /api/... dengan apikey → resolve produk+batch → stream file aktif
→ file lama mustahil diambil karena tidak ada referensi publik ke file non-aktif
```

---

## 10. Desain Teknis

### 10.1 Arsitektur (draft)

```
┌─ ppi-dist (modul transaksi) ──────────────────────────────┐
│ Utilitas › Dokumen COA/MSDS (UI + controller ber-auth)     │
│ ProductCoaMsdsService — upload, ganti, resolve aktif        │
│ API /api/product-documents/* (apikey) untuk modul lain      │
│ Storage file: LIHAT §10.2 (open decision)                   │
└────────────────────────────────────────────────────────────┘
        ▲ dipanggil modul lain (AO, WMS, dll) via HTTPS+apikey
```

### 10.2 Keputusan penyimpanan file — **DIPUTUSKAN: Opsi A (storage lokal ppi-dist)**

Atas konfirmasi user 24 Des 2026, file COA/MSDS disimpan di **modul transaksi** (storage lokal ppi-dist), bukan Design Drive — karena:

- requirement "file lama tidak boleh ter-download" terpenuhi penuh (tidak ada endpoint publik seperti `/api/file` designDrive),
- tidak perlu mengubah repo designDrive,
- preseden sudah ada: sistem Halal menyimpan dokumen di `storage/app/halal/`,
- master produk memang berada di modul ini.

**Konsekuensi versioning (penting):** "versioning per file" berarti setiap ganti membuat record versi baru dan file lama **disimpan di storage privat** (bukan public disk) untuk audit — namun endpoint unduh hanya menyajikan versi `is_active`. Dengan demikian file lama tidak dapat diunduh user manapun, sementara jejak versi tetap ada. Bila nanti diputuskan user tertentu boleh mengunduh versi lama (Q-07), tinggal tambah endpoint ber-auth yang mewajibkan ability khusus.

Struktur folder yang diusulkan:

```
storage/app/product-documents/{product_id}/{batch_slug}/{doc_type}/
  coa_v001_<checksum8>.pdf
  coa_v002_<checksum8>.pdf
  msds_v001_<checksum8>.pdf
```

- `batch_slug` = `no_batch` ternormalisasi (karakter non `[A-Za-z0-9_-]` → `_`).
- Nama file mengandung versi + checksum agar tidak bisa ditebak/dienumerasi.
- Tidak ada symbolic link / route yang mengekspos direktori ini — semua akses lewat controller.

| | Opsi A: Storage lokal ppi-dist ✅ DIPILIH | Opsi B: Design Drive | Opsi C: Drive arsip + serve via ppi-dist |
|---|---|---|---|
| File lama terdownload? | Tidak — storage privat, hanya aktif yang di-serve | **Ya — `/api/file` publik** | Tidak lewat UI, tapi tetap bisa via `/api/file` langsung |
| Perlu ubah designDrive? | Tidak | Tidak (tapi requirement gagal) | Perlu auth `/api/file`+`/api/list` — scope besar, menyentuh PL/PD |
| Versioning file lama | Tersimpan privat untuk audit | Tersimpan publik | Tersimpan di Drive |
| Preseden | Sistem Halal (`storage/app/halal/`) | PL/PD | — |

### 10.3 Skema database (draft)

Tiga tabel diusulkan:

```sql
-- Master batch per produk — BARU, tidak memakai tabel halal_*
product_batches
  id, product_id (FK master_products),
  no_batch VARCHAR(100),            -- string ternormalisasi (bukan integer!
                                    -- data nyata: '37196', 'WO00031331', 'EA-0401316')
  no_batch_raw TEXT NULL,           -- nilai asli dari receiving bila multi-batch
  expired_date DATE NULL,            -- penanda expired; wajib diisi via UI
                                    -- (NULL hanya untuk baris hasil sinkronisasi)
  source_receiving_id NULL,         -- jejak asal batch (opsional)
  status, timestamps,
  unique(product_id, no_batch)

-- Dokumen COA/MSDS — versioning per file
product_coa_msds_documents
  id, product_id, batch_id (FK product_batches),
  doc_type ENUM('coa','msds'),
  file_path,                          -- path storage privat (bukan public)
  original_name, mime, size, checksum,
  version INT, is_active BOOL,
  uploaded_by, notes, timestamps,
  unique(product_id, batch_id, doc_type, version)
``

Catatan:
- `product_documents` (PL/PD) **tidak dipakai ulang** — keyed by `slot_key` statis dan berasumsi file di Drive; buat tabel baru, reuse pola entity/service.
- Tabel `halal_*` **tidak dipakai** — konteks berbeda (sertifikat halal vs dokumen teknis batch).
- Sinkronisasi batch dari `receiving_detail.no_batch` dilakukan service (bukan trigger): parse sel multi-batch `;`/`/`, normalisasi, upsert ke `product_batches` dengan `source_receiving_id` untuk audit.

### 10.4 Kontrak API modul lain (draft)

```
GET /api/product-documents/products            → produk yang punya ≥1 dokumen aktif
GET /api/product-documents/{product_code}       → metadata dokumen aktif (coa/msds, batch, expired, versi)
GET /api/product-documents/{product_code}/file?type=coa&batch=B001 → stream file aktif
Auth: header apikey (middleware baru, pola VerifyAoApiKey)
```

### 10.5 Komponen yang disentuh (estimasi)

- Baru: entity `ProductBatch`, `ProductCoaMsdsDocument`; service `ProductCoaMsdsService`; controller Utilitas + API; views + JS; migrasi (2–3); config addon/group.
- Ubah: `config/access_matrix.php`, `component/menu.blade.php`, `routes/superuser/utility.php`, `routes/api.php`, `.env.example`, tampilan Master › Product (indikator dokumen).
- Tidak berubah: designDrive (bila Opsi A), master product, modul gudang.

### 10.6 Validasi

- **Multi-format** (keputusan user): `pdf`, `xlsx`/`xls`, `doc`/`docx`, `jpg`/`jpeg`/`png` — disimpan di config agar mudah diubah; validasi MIME nyata (bukan hanya ekstensi).
- Maks 20 MB per file (menyusul `DESIGN_DRIVE_MAX_KB` — atau konstanta `COA_MSDS_MAX_KB` tersendiri).
- `no_batch` string ternormalisasi; `expired_date` wajib diisi saat upload dokumen baru (penanda batch).
- Upload dokumen mensyaratkan batch sudah ada (dibuat manual atau hasil sinkronisasi receiving).

### 10.7 Keamanan *(draft)*

- Download hanya via controller ber-auth; tidak ada direct URL ke file.
- Filename disimpan di storage dengan nama aman (UUID/hash), nama asli hanya untuk display/unduhan.
- API modul: apikey + scope read-only; tidak ada tulis.
- Upload: validasi MIME nyata (bukan hanya ekstensi), hash checksum.

---

## 11. Rencana Pengembangan *(draft)*

| Fase | Isi | Prasyarat |
|---|---|---|
| 0 | Konfirmasi requirement: cakupan batch, penyimpanan (Opsi A/B/C), aktor uploader, format file, kebutuhan API per modul | **Blokir — semua di §15** |
| 1 | Skema DB + migrasi menu/add-on + API read-only | Keputusan §15 terjawab |
| 2 | UI Utilitas: daftar produk, kelola batch, upload/ganti/unduh | Fase 1 |
| 3 | API distribusi modul + dokumentasi kontrak untuk tim AO/dll | Fase 1 |
| 4 | UAT dengan Finance Kasir (skenario ganti batch expired) | Fase 2–3 |
| 5 | Rilis: feature flag + monitoring | UAT lulus |

---

## 12. Acceptance Criteria Ringkas *(draft)*

| ID | Kriteria |
|---|---|
| AC-01 | User berizin melihat menu Utilitas › Dokumen COA/MSDS; user tanpa izin tidak melihatnya |
| AC-02 | User dapat mencatat batch + expired date per produk |
| AC-03 | Upload COA & MSDS per (produk, batch) berhasil; file aktif dapat dipratinjau/diunduh |
| AC-04 | Ganti dokumen → unduhan berikutnya selalu file baru; **file lama tidak dapat diunduh lewat UI maupun URL langsung** |
| AC-05 | Produk dengan 2 batch menampilkan 2 set dokumen yang independen |
| AC-06 | API apikey mengembalikan file aktif yang benar per (produk, batch); request tanpa/salah apikey ditolak |
| AC-07 | Semua upload/ganti tercatat di log aktivitas |
| AC-08 | Feature flag nonaktif → upload diblokir dengan pesan jelas, halaman tetap bisa dibaca |

---

## 13. Skenario Uji *(draft)*

| ID | Skenario |
|---|---|
| T-01 | Upload COA pertama untuk produk X batch B001 → tampil v1, unduh berhasil |
| T-02 | Upload MSDS untuk produk X batch B001 → tampil berdampingan dengan COA |
| T-03 | Produk X punya batch B001 & B002 → masing-masing dokumen berbeda, tidak tercampur |
| T-04 | **Kasus Finance Kasir**: ganti COA batch B001 → unduh via UI & API mengembalikan file baru; URL/file lama → 404 |
| T-05 | User tanpa add-on → menu tidak tampil; akses URL langsung → ditolak |
| T-06 | Modul AO fetch dokumen produk X batch B001 → file aktif benar; batch B002 → file berbeda |
| T-07 | Upload file >20MB / bukan PDF → ditolak dengan pesan jelas |
| T-08 | Ganti dokumen saat Drive/storage bermasalah → error jelas, data tidak korup |

---

## 14. Risiko & Mitigasi *(draft)*

| # | Risiko | Mitigasi |
|---|---|---|
| R1 | Requirement batch/expired belum jelas → salah model data | Fase 0 wajib konfirmasi; desain tabel sudah mengantisipasi master batch |
| R2 | File lama masih bisa diakses bila Opsi B/C dipilih tanpa auth designDrive | Rekomendasi Opsi A; bila Drive dipaksa, tambahkan auth `/api/file`+`/api/list` sebagai prasyarat |
| R3 | `no_batch` di receiving adalah teks bebas — batch sama bisa beda ejaan/format | Normalisasi (trim, case) saat simpan; pertimbangkan master batch dengan unique constraint |
| R4 | Produk sangat banyak → halaman daftar lambat | Paginasi + pencarian server-side (pola DataTables yang sudah ada) |
| R5 | Modul lain meng-cache file lama di sisi mereka | Dokumentasikan bahwa API selalu resolve aktif; sediakan `version`/`updated_at` di metadata agar modul bisa invalidasi cache |
| R6 | Dokumen salah batch ter-upload (human error) | Konfirmasi ganda saat ganti; tampilkan expired date & batch aktif di UI |
| R7 | File COA/MSDS kadang bukan PDF | Konfirmasi format di Fase 0; siapkan `allowed_mimes` configurable |

---

## 15. Pertanyaan Terbuka & Keputusan

| # | Pertanyaan | Status | Dampak |
|---|---|---|---|
| Q-01 | Apakah batch jadi **master data** tersendiri (`product_batches`) atau cukup kolom pada tabel dokumen? | **Diputuskan: master `product_batches`** — diperlukan untuk `expired_date`, relasi receiving, dan unique (produk, batch). `no_batch` = string ternormalisasi | Skema DB, UI kelola batch — sesuai draft §10.3 |
| Q-02 | Siapa uploader final — Admin Sales (Putri), Finance Kasir (Stefani), atau keduanya via add-on? | **Diputuskan: Stefani (Finance Kasir)** — add-on `dokumen_coa_msds` diberikan padanya via migrasi/sync; user lain bisa ditambah manual bila diperlukan | Add-on & migrasi hak akses |
| Q-03 | Opsi penyimpanan: A (lokal), B (Drive), atau C (Drive+proxy)? | **Diputuskan: Opsi A — storage lokal ppi-dist** + versioning per file, hanya versi aktif yang di-serve | Arsitektur file — sesuai §10.2 |
| Q-04 | Format file diizinkan: PDF saja atau PDF+Excel+gambar? | **Diputuskan: multi file** — PDF, Excel, Word, gambar; daftar final di §10.6 | Validasi upload |
| Q-05 | Apakah batch diinput manual atau ditarik dari `receiving_detail.no_batch`? | **Sebagian diputuskan**: master `product_batches` diisi sinkronisasi dari receiving (parse multi-batch `;`/`/`) + input manual untuk batch tanpa jejak receiving; `expired_date` input manual | UX input batch |
| Q-06 | Modul lain yang perlu akses: AO saja atau ada WMS/lainnya? Perlu field apa di API? | **Diputuskan: paralel** — API generik per (produk, batch) disiapkan dulu; modul onboard belakangan dengan apikey/scope sendiri, tanpa mengubah kontrak | Kontrak API FR-08 — tidak memblokir |
| Q-07 | Apakah file versi lama perlu tetap bisa diunduh user tertentu (audit)? | **Diputuskan: tidak** — versi lama tampil di history (nama file terlihat) tetapi tidak bisa diunduh; file fisik disimpan privat untuk audit | FR-05/FR-07 — sesuai draft |
| Q-08 | Apakah expired_date wajib diisi? Dan apakah sistem perlu memperingatkan dokumen yang batch-nya expired? | **Diputuskan: `expired_date` wajib sebagai penanda field data** (tidak baca isi file); peringatan visual expired masih diasumsikan — konfirmasi saat UI | FR-03, validasi, opsional badge status |
| Q-09 | Apakah COA/MSDS juga tampil di Master › Product? | **Diputuskan: ya, sebagai data pendukung** — status + file aktif read-only (FR-11) | Cakupan UI |

---

## 16. Lampiran — Rujukan Kode

### 16.1 ppi-dist (file yang ditelaah)

| Area | File |
|---|---|
| Produk & kemasan | `app/Entities/Master/Product.php` (`master_products`), `app/Entities/Master/ProductPack.php` (`master_products_packaging`) |
| Batch penerimaan | `app/Entities/Gudang/ReceivingDetail.php`, `QualityControlDetail.php` (`no_batch`, `product_packaging_id`) |
| Dokumen PL/PD (pola reuse) | `app/Entities/Master/ProductDocument.php`, `app/Services/DesignDrive/*`, `app/Http/Controllers/Superuser/Utility/ProductDocumentController.php`, `config/design_drive.php`, `database/migrations/2026_12_21_*`, `2026_12_23_*` |
| Akses per-user | `app/Services/MenuAccessService.php`, `config/access_matrix.php`, migrasi `2026_12_23_000001_add_product_document_to_setting_menu.php` |
| Preseden dokumen per-produk | `app/HalalDocument.php`, `app/HalalHelper.php`, `app/HalalList.php`, `database/migrations/2026_10_15_000003_create_halal_document_tables.php`, `app/Services/Halal/*` |
| API antar-modul | `routes/api.php` (`ao.apikey`, `user.apikey`, `trial.sync`, `cors.halal`), `app/Http/Controllers/Api/*`, `app/Http/Middleware/Verify*ApiKey.php` |

### 16.2 designDrive (repo terpisah, `C:\xampp\htdocs\designDrive`)

| Area | File |
|---|---|
| Upload ber-auth HMAC | `app/Http/Controllers/Api/UploadController.php` (`POST /api/upload`) |
| List/file **tanpa auth** | `app/Http/Controllers/ApiFolderController.php` (`GET /api/list`, `GET /api/file`) — akar masalah M4 |
| Struktur folder | `storage/app/MARKETING_ASSETS/01_PRODUCTS/` |

---

## 17. Status Implementasi (baseline 24 Des 2026)

### 17.1 Yang SUDAH selesai (Fase 1–2, lokal — belum deploy)

| Komponen | File | Status |
|---|---|---|
| Migrasi `product_batches` | `database/migrations/2026_12_24_000001_create_product_batches_table.php` | ✅ jalan — `product_id` varchar(50), `no_batch` string, `expired_date`, `received_at`, `status`, unique (product_id, no_batch) |
| Migrasi `product_coa_msds_documents` | `database/migrations/2026_12_24_000002_create_product_coa_msds_documents_table.php` | ✅ jalan — versioning, `is_active`, checksum, unique (product_id, batch_id, doc_type, version) |
| Migrasi `received_at` | `database/migrations/2026_12_24_000004_add_received_at_to_product_batches.php` | ✅ jalan |
| Migrasi menu + addon | `database/migrations/2026_12_24_000003_add_coa_msds_to_setting_menu.php` | ✅ jalan — `setting_menu` + `setting_user_menu`; addon `dokumen_coa_msds` diberikan ke Stefani (id 31) via sync |
| Entity | `app/Entities/Master/ProductBatch.php`, `ProductCoaMsdsDocument.php` | ✅ |
| Config | `config/coa_msds.php` + `COA_MSDS_ENABLED=true` di `.env` | ✅ — multi-MIME pdf/xlsx/xls/doc/docx/jpg/jpeg/png, max 20MB |
| Service | `app/Services/ProductDocuments/ProductCoaMsdsService.php` | ✅ — sinkron batch receiving (parse `;`), upload+versioning `v%03d_checksum8`, hanya `is_active` yang bisa diunduh, `received_at` = `receiving.acc_at`, estimasi stock FIFO via `master_product_min_stocks` |
| Controller + routes | `app/Http/Controllers/Superuser/Utility/ProductCoaMsdsController.php`, `routes/superuser/utility.php` | ✅ — 9 endpoint; product_id via query/body (bukan path, aman untuk id ber-`/`) |
| Access | `config/access_matrix.php` — grup `utility` + addon `dokumen_coa_msds` `[1,1,1,0,0,0]` | ✅ |
| Menu | `resources/views/superuser/component/menu.blade.php` — item "Dokumen COA/MSDS" | ✅ |
| UI | `resources/views/superuser/utility/product_coa_msds/index.blade.php` + `public/js/superuser/utility/product-coa-msds.js` | ✅ — cari produk, tabel batch (Tgl Terima/Expired/COA/MSDS), pagination 10/hal, filter nonaktif & estimasi habis, modal batch/upload/history |

### 17.2 Yang SUDAH teruji (lokal)

- Sinkron batch Pink Chiffon (`SJA 13051`) → 32 batch dengan `received_at` terisi.
- Upload COA v1 → ganti v2: v1 `is_active=0`, `downloadableFile` menolak v1, menerima v2.
- Produk id ber-`/` (`10676/1`) aman end-to-end (kolom varchar, slug folder, id via query).
- Estimasi stock FIFO: batch `36301` sisa ±205.5 tampil; 5 batch lama estimasi habis → hidden default.

### 17.3 Yang BELUM dikerjakan

| Fase | Isi | Catatan |
|---|---|---|
| 3 | Indikator status COA/MSDS read-only di Master › Product (FR-11) | `ProductController` master sudah disentuh workstream lain — hati-hati merge |
| 4 | API read-only ber-apikey `/api/product-documents/*` (FR-08) | Kontrak draft §10.4; modul konsumen belum ditentukan (paralel) |
| 5 | UAT Stefani + deploy production | Butuh upload file + migrate di production |

### 17.4 Catatan deployment production

- Upload: 3 migrasi `2026_12_24_*`, 2 entity, service, controller, `config/coa_msds.php`, `config/access_matrix.php`, `routes/superuser/utility.php`, blade menu + index, JS, `docs/`.
- `.env` production: set `COA_MSDS_ENABLED=true`.
- Jalankan `php artisan migrate --path=...` per file (plain `migrate` bisa gagal karena migrasi `auto_numbers` lama yang pending — isu lama repo).
- `php artisan view:clear` + `config:clear` setelah upload.
- Migrasi `000003` menjalankan sync `setting_user_menu` — pastikan `access_matrix.php` versi baru sudah ter-upload & config ter-clear **sebelum** migrate.
- **Jangan commit** file unrelated di working tree (perubahan report-hub, `tmp_*.php`).

### 17.5 Isu repo yang diketahui (bukan blocker fitur ini)

- `php artisan route:list` gagal: class `App\Http\Controllers\Superuser\LogActivityController` hilang (pre-existing).
- Migrasi `auto_numbers` lama pending di environment lokal.
- Stock per batch **tidak dicatat** di `gudang_move_stock`/`master_product_min_stocks` (hanya per kemasan) — filter stock batch adalah **estimasi FIFO**, bukan data riil.

---

## 18. Riwayat Perubahan Dokumen

| Versi | Tanggal | Perubahan |
|---|---|---|
| Draft 1 | 24 Des 2026 | Penyusunan awal dari hasil galian kode + info user; seluruh FR masih draft menunggu konfirmasi §15 |
| Draft 2 | 24 Des 2026 | Keputusan user: tabel sendiri (bukan `halal_*`), storage di modul transaksi (bukan Drive), versioning per file, dokumen independen per batch. Temuan data nyata: `no_batch` mayoritas numerik tapi ada format vendor & ~14% sel multi-batch; contoh Pink Chiffon (`SJA 13051`) 6 batch. Skema DB direvisi (`no_batch` string + `no_batch_raw`), Q-01/Q-03/Q-05 diperbarui |
| Draft 3 | 24 Des 2026 | Konfirmasi user: uploader = Stefani (Finance Kasir); format file multi (PDF/Excel/Word/gambar); versi lama tampil di history tapi tidak bisa diunduh; `expired_date` wajib sebagai penanda field data. Q-02/Q-04/Q-07/Q-08 ditutup; FR-03/04/07, §5, §10.3/10.6 diperbarui |
| Draft 4 | 24 Des 2026 | Konfirmasi user: akses API modul dikerjakan paralel (kontrak generik per produk+batch, onboarding modul belakangan); COA/MSDS tampil di Master › Product sebagai data pendukung read-only → FR-11 baru. **Semua pertanyaan §15 terjawab — PRD siap direview final** |
| Draft 5 | 24 Des 2026 | **Implementasi Fase 1–2 (lokal, belum deploy)**: migrasi `product_batches` + `product_coa_msds_documents` + `setting_menu`/addon `dokumen_coa_msds`; entity `ProductBatch` & `ProductCoaMsdsDocument`; `ProductCoaMsdsService` (sinkron batch dari `receiving_detail.no_batch` dengan parser multi-batch `;`, upload+versioning `v%03d_checksum8`, hanya `is_active` yang bisa diunduh); `ProductCoaMsdsController` + routes + menu Utilitas + view/JS. **Penyesuaian saat implementasi**: `product_id` diubah ke `varchar(50)` karena `master_products.id` varchar dan 43 produk mengandung `/` (mis. `10676/1`) — product id dikirim via query/body, bukan path; folder file pakai `batchSlug`. Uji E2E lokal lolos: sync 32 batch Pink Chiffon, upload v1→v2 (v1 tidak bisa diunduh), id ber-`/` aman. Sisa: Fase 3 indikator Master Product (FR-11), Fase 4 API ber-apikey, Fase 5 UAT Stefani + deploy |
| Draft 6 | 24 Des 2026 | Perbaikan UI/UX hasil test awal: fix `esc()` (bukan jQuery) yang membuat hasil pencarian tidak tampil; fix `parseInt` yang memotong product id ber-`/`; kolom **Tgl Terima** (`received_at` = `receiving.acc_at`, fallback `pbm_date`/`created_at`, migrasi `000004`); sorting batch terbaru di atas; **status aktif/nonaktif per batch** (`POST .../batch-status`, ikon mata) untuk menyembunyikan batch yang stock-nya habis — *catatan: `gudang_move_stock` tidak mencatat stock per batch sehingga deteksi otomatis tidak mungkin, penyembunyian manual*; pagination client-side 10 baris + checkbox "Tampilkan batch nonaktif" |
| Draft 7 | 24 Des 2026 | **Filter stock per batch (estimasi FIFO)**: `stockEstimateForProduct()` — relasi `master_products` → `master_products_packaging` → `master_product_min_stocks.quantity` (sumber stock authoritative, diupdate `StockService` tiap transaksi) sebagai sisa stock per kemasan; qty masuk per batch dari `receiving_detail.quantity_ri` (receiving ACC) dihubungkan ke batch via `no_batch`; stock_out dialokasikan ke batch terlama berdasarkan `received_at`; batch estimasi sisa ≤0 disembunyikan default + badge "Estimasi habis" + info "sisa ±N"; checkbox "Tampilkan estimasi habis". Batch tanpa data receiving (manual/belum ACC) tetap tampil. **Catatan: estimasi, bukan data stock riil per batch** — stock tidak disimpan per dimensi batch |
| Draft 8 | 24 Des 2026 | Sinkronisasi dokumen dengan kondisi implementasi aktual: tambah §17 Status Implementasi (baseline file/fitur yang selesai, yang belum, catatan deploy & isu repo); status header → rev.8 |
