# PRD & Technical Review — Fitur `Master -> Produk -> Enrichment` & Landasan `Product Library`

| Atribut | Detail |
|---|---|
| **Status** | Review Arsitektur & Kebutuhan Awal (Baseline Audit Codebase) |
| **Tanggal** | 26 Desember 2026 |
| **Scope Audit** | Modul Enrichment (`app/Enrichment/*`, `app/Entities/Enrichment/*`, `EnrichmentController`, `SettingController`, `config/enrichment.php`, views & migrations) + keterkaitannya dengan `Master -> Produk` |
| **Tujuan** | Menilai kelebihan & kekurangan fitur Enrichment saat ini sebagai fondasi perancangan **Product Library** untuk mekanisme produk baru serta data produk tambahan lainnya |

---

## 1. Ringkasan Eksekutif

Fitur **Enrichment Produk** (`Master -> Produk -> Enrichment`) saat ini adalah sistem pengayaan metadata parfum acuan (*inspired perfume / searah*) berbasis LLM (Gemini, Groq, OpenRouter, NVIDIA NIM) dengan alur *human-in-the-loop* (staging `EnrichmentCandidate` -> review & input 2 URL sumber -> publish ke `FragranceReference` + `ProductReferenceMap`).

Dari audit kode secara menyeluruh, fitur ini **sangat baik sebagai pipeline kurasi referensi aroma Fragrantica**, terutama pada aspek *data safety* (staging + optimistic locking + snapshot + deterministik cross-check). Namun, fitur ini **belum siap langsung dijadikan fondasi Product Library** karena:

1. **Masih terisolasi (zero consumer):** Data hasil enrichment belum dikonsumsi oleh `Master -> Produk` (`ProductController`, `show.blade.php`), API produk (`/api/products`, `/api/ao/so-awal/products`, `/api/product-assets`), maupun modul katalog/penjualan mana pun.
2. **Reference-centric, bukan Product-centric:** Enrichment hanya memperkaya identitas *parfum acuan luar* (`brand` dari URL Fragrantica + `searah`), bukan atribut produk internal PPI (aplikasi produk, spesifikasi teknis, formulasi/grade, varian kemasan, status halal, COA/MSDS, maupun produk non-parfum/original house blend).
3. **Hard dependency ke Fragrantica:** Produk tanpa tautan `fragrantica` pada `master_sub_brand_references.link` (misalnya original blend, *middle east*, non-parfum, atau produk baru tanpa referensi Fragrantica) otomatis tersaring keluar dan tidak dapat diproses.
4. **Keterbatasan operasional & UX:** Eksekusi batch berjalan sinkron di HTTP request (risiko timeout), tidak ada UI editor/diff terstruktur untuk merevisi payload kandidat sebelum approval, ada dua alur verifikasi yang tumpang tindih (`verify` lama vs `approveCandidate` baru), serta tidak ada fitur rollback dari `previous_snapshot`.

---

## 2. Peta Arsitektur Saat Ini (As-Is)

### 2.1 Komponen & Alur Data

```mermaid
flowchart LR
    MP["master_products<br/>(brand_name, description, status)"] --> EC["EnrichmentController"]
    SBR["master_sub_brand_references<br/>(name=searah, link~fragrantica)"] --> EC
    EC -->|"Group by ref_key<br/>(brand + searah)"| RG["ReferenceGrouper"]
    RG -->|"Sync HTTP loop (1-30 produk)"| DM["DriverManager<br/>(Gemini / OpenAI-compatible)"]
    DM -->|"Raw JSON"| LOG["enrichment_logs"]
    DM -->|"Cross-check notes & searah"| VAL["FuzzyMatcher + SearahParser<br/>+ ResultValidator"]
    VAL -->|"Stage (tidak ubah master)"| CAND["enrichment_candidates<br/>(base_revision, payload, products)"]
    CAND -->|"Approve + 2 URL sumber"| REF["fragrance_references<br/>(revision++, status=VERIFIED)"]
    REF --> NOTES["fragrance_notes &<br/>fragrance_accords"]
    REF --> MAP["product_reference_map<br/>(product_id UNIQUE)"]
```

### 2.2 Tabel Database Terkait Produk Saat Ini (Tersebar / Silo)

| Domain Data | Tabel / Sumber | Relasi ke `master_products` | Status Keterhubungan |
|---|---|---|---|
| **Master Inti & ERP** | `master_products`, `master_products_packaging` | Inti (`id` `varchar(50)`) | Aktif dipakai seluruh transaksi |
| **Referensi Searah (Legacy)** | `master_brand_references`, `master_sub_brand_references`, `master_product_fragrantica` | FK `sub_brand_reference_id` / `product_id` | `Fragrantica` terpisah dari `fragrance_references` |
| **Enrichment Aroma (Baru)** | `fragrance_references`, `fragrance_notes`, `fragrance_accords`, `product_reference_map`, `enrichment_logs`, `enrichment_candidates` | Via `product_reference_map` (`product_id` unique) | **Belum ada relasi di `Product.php` dan belum ada consumer API/UI** |
| **Aset Gambar** | `product_assets` | `product_id` | Terpisah via command `generate:product-assets` + `/api/product-assets` |
| **Dokumen PL/PD** | `product_documents` | Per brand/slot di Design Drive | Terpisah di menu Utilitas |
| **Dokumen COA/MSDS** | `product_coa_msds_documents`, `product_batches` | `product_id` + `batch_id` | Terpisah di Utilitas (rencana tampil di Master Product) |
| **Sertifikat Halal** | `halal_helpers`, `halal_lists`, `halal_pdf_items` | Pencocokan nama/kode | Terpisah di `Master -> Produk -> SH Produk` |

---

## 3. Kelebihan Fitur Enrichment Saat Ini (Strengths)

### 3.1 Keamanan & Integritas Data (Data Governance)
1. **Pola Staging Candidate + Optimistic Locking (`EnrichmentCandidate` & `revision`):**
   - Hasil LLM tidak langsung menimpa data aktif (`fragrance_references`), melainkan disimpan dulu sebagai kandidat (`status = pending`) dengan `base_revision`.
   - Saat approval (`approveCandidate`), sistem melakukan `lockForUpdate()` dalam transaksi DB dan menolak kandidat usang (`base_revision !== reference->revision`), mencegah *lost update* maupun *race condition*.
2. **Audit Trail & Snapshot (`previous_snapshot` & `enrichment_logs`):**
   - Setiap pemanggilan LLM dicatat lengkap di `enrichment_logs` (`driver`, `model`, `use_search`, `http_status`, `error_message`, `raw_response`, `duration_ms`).
   - Saat kandidat disetujui, state `FragranceReference` sebelumnya disimpan utuh ke `enrichment_candidates.previous_snapshot`, dan URL sumber hasil kurasi reviewer dicatat di `reviewed_sources`.
3. **Anti-Hallucination & Guardrail Verifikasi Ketat:**
   - Wajib menyertakan minimal **2 URL HTTP/HTTPS yang berbeda** (`sourceUrls()`) sebelum kandidat bisa disetujui.
   - Driver tanpa pencarian web (`OpenAiCompatibleDriver`) otomatis mengosongkan `sources` dan memaksa `needs_review = true`, sehingga hasil tanpa grounding tidak bisa lolos diam-diam.
   - Validasi ulang identitas produk di `validateCandidateForApproval()` memastikan produk tidak berubah/dinonaktifkan sejak kandidat di-stage.

### 3.2 Efisiensi & Arsitektur Driver
4. **Deduplikasi Request LLM via `ReferenceGrouper`:**
   - Pengelompokan berdasarkan `ref_key = slug(brand) . '--' . slug(searah)` membuat beberapa SKU/brand internal yang mengacu ke parfum yang sama cukup diproses **1 kali request LLM**, lalu hasilnya dipetakan ke seluruh `product_id` terkait saat approval.
5. **Abstraksi Multi-Provider + Auto-Fallback (`DriverManager`):**
   - Pemisahan kontrak `App\Enrichment\Contracts\Driver` memisahkan `GeminiDriver` (dengan Google Search grounding) dan `OpenAiCompatibleDriver` (Groq, OpenRouter, NVIDIA NIM).
   - Mendukung *fallback chain* otomatis bila terjadi kuota habis (`HTTP 429` / `RESOURCE_EXHAUSTED`), plus tab **Bandingkan** (`compare`) untuk menguji akurasi antar-provider dan fitur **Uji Sampel** (`sampleRun`) tanpa mengotori database.
   - API key terenkripsi di settings (`Crypt::encryptString`) dengan fallback ke `.env`.

### 3.3 Validasi Deterministik & Test Coverage
6. **Kombinasi Validasi Skema + Lapisan Deterministik:**
   - `ResultValidator::evaluate()` memvalidasi enum ketat (`concentration`, `gender_target`, `scent_family`, `tags_mood`, `tags_season`, `tags_time_of_day`), rentang `release_year` (`1900..tahun berjalan`), serta konsistensi terhadap `SearahParser` (`gender`, `year`, `concentration` yang diekstrak langsung dari teks `searah`).
   - `FuzzyMatcher::crossCheck()` menggantikan klaim `cross_check` dari LLM dengan pencocokan deterministik terhadap notes internal (`master_products.description`) via `NotesParser`.
7. **Sudah Memiliki Unit & Feature Test:**
   - Terdapat `tests/Unit/EnrichmentServicesTest.php` dan `tests/Feature/EnrichmentCandidateTest.php` yang menguji skenario edge case (rollback transaksi, optimistic locking, duplikasi notes, perubahan status produk).

---

## 4. Kekurangan, Bug, & Gap Arsitektur (Weaknesses)

### 4.1 Gap Konseptual terhadap Kebutuhan "Product Library"
1. **Model Data Terikat pada "Parfum Acuan (Searah)", Bukan "Produk PPI":**
   - `fragrance_references` menyimpan data parfum inspirasi eksternal (tahun rilis Dior/Chanel, perfumer asli, brand asli).
   - Untuk **Product Library**, perusahaan membutuhkan data milik **produk PPI sendiri**: kategori aplikasi (fine fragrance, reed diffuser, body mist, home care/sabun/lilin, dll), karakter aroma untuk tim sales/marketing, dosis anjuran, grade/kualitas, status ketersediaan/sample, SKU/kemasan (`ProductPack`), sertifikasi (Halal, COA, MSDS, IFRA), dan aset visual (`product_assets`).
2. **Ketergantungan Mutlak pada Link Fragrantica:**
   - Di `EnrichmentController::products()` dan `runSelected()`, query memaksa `sub_brand_reference.link like '%fragrantica%'`.
   - Produk **original/house blend**, **middle east** tanpa link Fragrantica, atau **lini produk baru non-searah** tidak akan pernah muncul di daftar enrichment. (Ironisnya, `ReferenceGrouper` punya bucket `special['middle_east']` dan `special['none']`, namun tidak pernah tercapai karena sudah tersaring di controller).
3. **Zero Consumer & Duplikasi Sumber Kebenaran (Data Silo):**
   - `App\Entities\Master\Product` belum memiliki relasi Eloquent ke `ProductReferenceMap` atau `FragranceReference`.
   - Tidak ada tampilan data enrichment di halaman detail produk (`superuser/master/product/show.blade.php`) maupun di endpoint API mana pun.
   - Di saat yang sama, tabel lama `master_product_fragrantica` (`Fragrantica.php`) masih ada di `Product::frag()`, sehingga berpotensi menimbulkan kebingungan sumber mana yang dipakai (*single source of truth* belum terbentuk).
4. **Kardinalitas `product_reference_map` Kaku (`1 Produk = 1 Referensi`):**
   - Kolom `product_id` pada `product_reference_map` dibuat `UNIQUE`. Untuk mekanisme produk baru (misalnya *blend/layering* dari 2+ karakter referensi, atau produk dengan beberapa sub-profil), batasan `UNIQUE(product_id)` perlu dievaluasi.

### 4.2 Bug Teknis & Kekurangan Implementasi Kode
5. **Batas Panjang Nama Model (`max:50`) Terlalu Pendek:**
   - `SettingController::save()` memvalidasi `'model' => 'nullable|string|max:50'` dan kolom `enrichment_logs.model` bertipe `varchar(50)`.
   - Nama model OpenRouter/LLM modern sering melebihi 50 karakter (mis. `cognitivecomputations/...:free` atau model dengan versi tanggal), sehingga berisiko gagal simpan atau error SQL truncation.
6. **Dua Alur Verifikasi yang Tumpang Tindih & Inkonsisten:**
   - Di `results.blade.php`, tombol aksi baris memanggil endpoint lama `verify` / `reject` (`EnrichmentController::verify()`), sedangkan di dalam detail row ada `approveCandidate` / `rejectCandidate`.
   - `verify()` hanya mengubah `FragranceReference.status = VERIFIED`, **tanpa** membuat `ProductReferenceMap`, **tanpa** sync `fragrance_notes` / `fragrance_accords`, **tanpa** mereset `needs_review = false`, dan **tanpa** menutup kandidat `pending`. Ini sangat rawan salah klik oleh admin/reviewer.
7. **Inkonsistensi Metrik `Perlu Review` & UX Data Awal Kosong:**
   - `$stats['needs_review']` di halaman `products` hanya menghitung `FragranceReference` dengan `needs_review = true && status = PENDING`, sedangkan `$counts['needs_review']` di halaman `results` ikut menghitung `orWhereHas('candidates', status = 'pending')` — angka badge antar tab tidak sinkron.
   - Saat referensi baru pertama kali dijalankan (`insertOrIgnore`), `fragrance_references` masih bernilai `NULL` pada kolom `match_status`, `release_year`, `confidence`, sehingga tabel utama `results` menampilkan `? | - | - | -` sebelum detail dibuka dan kandidat disetujui.
8. **Validasi Approval Membatalkan Satu Grup Jika 1 Produk Berubah:**
   - Pada `validateCandidateForApproval()`, jika 1 dari N produk dalam satu `ref_key` dinonaktifkan atau diubah `sub_brand_reference`-nya setelah kandidat dibuat, approval untuk **seluruh** produk lain dalam kandidat tersebut ikut ditolak (`400`).

### 4.3 Keterbatasan Pipeline LLM, Cross-Check, & Skalabilitas
9. **Eksekusi Sinkron di HTTP Request (Risiko Gateway Timeout):**
   - `runSelected()` memakai `set_time_limit(0)` dan mengeksekusi hingga 30 produk secara serial dalam satu HTTP POST. Jika 25 referensi unik masing-masing memakan waktu 8–15 detik (dengan search grounding), request menggantung 3–7 menit dan berisiko terkena timeout web server/proxy (504) serta tidak memberi progres per item ke UI.
10. **Tidak Ada UI Edit & Diff Terstruktur pada Kandidat:**
    - Reviewer hanya melihat JSON mentah di dalam `<details><pre>` dan hanya bisa mengedit **2 input URL sumber**. Jika ada 1 field kecil yang keliru (misal `release_year` salah 1 tahun, `concentration` keliru, atau typo terjemahan `description_id`), reviewer **tidak bisa mengoreksi** di UI — pilihannya hanya menyetujui data yang salah atau menolak dan mengulang LLM.
11. **Tidak Ada Tombol/Endpoint Rollback meski `previous_snapshot` Ada:**
    - `previous_snapshot` tersimpan rapi di DB dan tampil sebagai JSON di UI, tetapi tidak ada mekanisme *restore/rollback* jika terjadi kesalahan approval.
12. **Kelemahan `GeminiDriver`, `OpenAiCompatibleDriver`, & `FuzzyMatcher`:**
    - `GeminiDriver` tidak memanfaatkan structured output schema di level API dan tidak mengekstrak URL grounding asli dari metadata response Gemini (hanya percaya URL yang ditulis LLM di JSON, yang kadang berupa URL redirect atau halusinasi).
    - `GeminiDriver` masih menaruh API key pada URL query parameter (`?key=...`) alih-alih header `x-goog-api-key`.
    - `OpenAiCompatibleDriver` memakai regex untuk menghapus aturan #1 di `system_prompt`, sehingga penomoran prompt melompat dan aturan #10 (tentang URL sumber) masih kontradiktif; `max_tokens: 4096` juga berisiko terpotong pada *reasoning models*.
    - `FuzzyMatcher` hanya mengecek 1 arah (`internal -> LLM`) dan memakai `levenshtein()` PHP yang tidak UTF-8 safe serta batas 255 byte; selain itu, jika `master_products.description` berisi kalimat deskriptif bahasa Indonesia (bukan daftar notes berbahasa Inggris), `NotesParser` akan gagal memecahnya dan memicu status `mismatch` palsu.
13. **Akses Terkunci Hanya untuk `Developer|SuperAdmin`:**
    - Route & menu dikunci ke role `Developer|SuperAdmin` dan `checkAccess()` tidak memeriksa izin granular (`can_read`, `can_create`, `can_update`), sehingga tim Produk / Marketing / R&D tidak bisa dilibatkan dalam kurasi Product Library tanpa akses superadmin.
    - Tambahan catatan pengujian lokal: eksekusi `phpunit` saat ini gagal pada `ConfigCacheCommand` (`Closure::__set_state()` di config cache Laravel 6 ketika ada closure di file config lain), sehingga suite test butuh perbaikan bootstrap/config cache agar bisa berjalan lancar di CI/lokal.

---

## 5. Implikasi & Rekomendasi Arsitektur untuk `Product Library` Baru

Karena tujuan berikutnya adalah membangun **Product Library** untuk **mekanisme produk baru serta data produk tambahan lainnya**, pendekatan terbaik bukanlah menumpuk semua atribut ke dalam `fragrance_references` ataupun memaksa semua produk masuk lewat `Fragrantica`, melainkan memisahkan arsitektur menjadi **3 Lapisan (Layered Product Architecture)**:

```mermaid
flowchart TB
    subgraph L1["1. Core Product Identity (ERP / Master)"]
        P["master_products<br/>(code, name, brand, status, ERP fields)"]
        PK["master_products_packaging<br/>(varian kemasan & harga)"]
    end

    subgraph L2["2. Product Library Profile (Produk PPI & Mekanisme Baru)"]
        PL["product_profiles / product_library<br/>(product_type_mode, deskripsi marketing,<br/>aplikasi/usage, segmentasi, tags, spesifikasi teknis)"]
        ATTR["Dynamic / Typed Attributes<br/>(mis. dosis, flash point, solubility,<br/>allergen/IFRA, claim, target market)"]
        TAX["Master Taksonomi Terpadu<br/>(Notes, Accords, Scent Family, Mood, Applications)"]
        DOC["Integrasi Aset & Dokumen<br/>(product_assets, COA/MSDS, Halal, PL/PD)"]
    end

    subgraph L3["3. External Reference & AI Enrichment (Opsional / Pluggable)"]
        REF["fragrance_references + enrichment_candidates<br/>(khusus produk yang punya acuan eksternal)"]
    end

    P --> PL
    PK --> PL
    PL --> ATTR
    PL --> TAX
    PL --> DOC
    L3 -.->|"Seed / Prefill / Sync ke Profile<br/>(opsional, tidak wajib untuk produk baru)"| PL
```

### Prinsip Desain Kunci yang Direkomendasikan

1. **Pisahkan `Product Library Profile` dari `FragranceReference`:**
   - `FragranceReference` tetap bertugas sebagai **pustaka parfum acuan eksternal** (atau bahan dasar *searah*).
   - **Product Library** menjadi layer utama milik **produk PPI itu sendiri**, di mana data bisa diisi dari **3 sumber**:
     - **A. Auto-prefill dari Enrichment** (untuk produk searah yang punya referensi Fragrantica/eksternal),
     - **B. Manual / Import Excel terstruktur** (untuk produk original, *middle east*, non-parfum, atau mekanisme produk baru),
     - **C. AI Assistant / Generator terarah** (misal bantu generate deskripsi marketing ID/EN atau tag dari input formulator/R&D tanpa harus bergantung pada Fragrantica).
2. **Dukung Multi-Tipe / Mekanisme Produk Baru secara Fleksibel:**
   - Gunakan skema yang membedakan atribut **umum** (semua produk: nama display library, kategori aplikasi, deskripsi, klaim, status publikasi, media, dokumen) dan atribut **spesifik per tipe/mekanisme produk** (misal: *Fragrance Oil / Searah*, *House Blend / Original*, *Finished Goods*, *Raw Material / Packaging*, dll).
3. **Perbaiki Workflow Enrichment yang Ada agar Siap Jadi Mesin Pemasok Data:**
   - Hapus/nonaktifkan tombol `verify` legacy agar hanya ada satu alur approval kandidat yang konsisten.
   - Tambahkan **UI Edit + Side-by-Side Diff** pada panel Review Kandidat, serta tombol **Rollback** dari `previous_snapshot`.
   - Pindahkan proses `runSelected` ke **Laravel Queue / Job** dengan status progress per item (tidak memblokir HTTP request).
   - Perpanjang kolom `model` (dari `varchar(50)` ke `varchar(150)`), gunakan header auth untuk Gemini, dan ekstrak `groundingMetadata` Gemini sebagai kandidat sumber terverifikasi.
   - Buka akses berbasis permission (`UserMenu` granular: `can_read`, `can_create`, `can_update`, `can_approve`) sehingga tim R&D/Product/Marketing bisa ikut bekerja tanpa role `SuperAdmin`.
4. **Sediakan Unified Read API / Service Layer:**
   - Gabungkan eksposur Product Library (profil produk, notes/accords, aset gambar dari `product_assets`, status halal, link COA/MSDS aktif) lewat satu kontrak service/API yang konsisten untuk katalog internal, web/landing, maupun modul AO (`sys-af`).

---

## 6. Pertanyaan Terbuka untuk Diskusi Sebelum Pembuatan PRD Implementasi

Agar PRD **Product Library** berikutnya benar-benar presisi dengan rencana bisnis dan teknis Anda, beberapa poin berikut perlu dikonfirmasi pada sesi lanjutan:

1. **Mekanisme Produk Baru:** Apa saja jenis/mekanisme produk baru yang dimaksud (misalnya produk *original blend* tanpa searah, produk *finished goods / private label*, *custom / maklon*, multi-aplikasi seperti *diffuser/cosmetic/home care*, atau mekanisme *bundling/re-branding*)?
2. **Data Tambahan Produk:** Field/atribut tambahan apa saja yang akan masuk ke Product Library (misal: spesifikasi teknis R&D seperti flash point, IFRA, dosis aplikasi, profil konsumen, copywriting katalog, harga tiering, status halal, COA/MSDS, visual)?
3. **Sumber & Konsumen Data:** Siapa saja pengguna internal (R&D, Marketing, Sales, Admin) dan sistem eksternal (AO `sys-af`, katalog web, sales app, dll) yang akan membaca/menulis ke Product Library?
4. **Nasib Data Legacy:** Apakah tabel `master_product_fragrantica` dan kolom `master_products.description` lama akan dimigrasikan ke skema Product Library baru atau tetap dipertahankan untuk kompatibilitas backward?
5. **Alur Approval & Publikasi:** Apakah setiap perubahan data di Product Library memerlukan alur *draft -> review -> published* (seperti `EnrichmentCandidate`), atau cukup *direct edit* dengan *activity log* / *versioning*?
