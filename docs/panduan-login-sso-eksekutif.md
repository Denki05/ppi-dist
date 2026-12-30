# Panduan Login Google SSO & Akses Eksekutif

Panduan ini ditujukan bagi **Manajer, Owner, Keluarga Owner** (pengguna eksekutif) serta **Developer / Admin** dalam mengelola akses login Google SSO dengan flag **Akses Eksekutif**.

---

## 1. Apa itu Flag Akses Eksekutif?

Flag **Akses Eksekutif** adalah penanda khusus pada akun user dengan 3 kategori:
- **Owner** (`owner`)
- **Keluarga Owner** (`keluarga_owner`)
- **Manager** (`manager`) — misalnya **Ivan** & **Nia**

### Perlakuan Khusus Akun Eksekutif
Akun yang memiliki flag Eksekutif mendapatkan:
1. **Bebas Prompt & Pencatatan GPS**: Saat login (baik Google SSO maupun password) dan saat membuka portal/halaman sistem, browser tidak diminta mencatat lokasi GPS ke log harian GPS.
2. **Bypass Mode Maintenance**: Tetap dapat login dan mengakses portal/sistem meskipun sistem sedang dalam Mode Maintenance.
3. **Penanda Visual**: Ditampilkan dengan badge khusus (`Owner` / `Keluarga Owner` / `Manager`) di **Manajemen Akun** dan **Portal Pilih Modul**.

---

## 2. Panduan untuk Pengguna Eksekutif

### A. Untuk Pendaftar Baru (Owner, Keluarga Owner, Manager Ivan, dll.)
1. Buka halaman SSO pada browser: `/auth/superuser/sso` (atau dari halaman login utama klik **Daftar di halaman SSO**).
2. Klik tombol **Lanjut dengan Google**.
3. Pilih akun Google/Gmail (atau email kantor yang diizinkan) yang akan digunakan untuk login.
4. Setelah otorisasi Google selesai, akun akan dibuat otomatis dengan status **Menunggu verifikasi admin**.
5. Informasikan ke **Developer** bahwa Anda sudah mendaftar SSO agar akun diaktifkan, diberi flag Eksekutif, dan diberikan akses modul.
6. Setelah diaktifkan Developer, untuk login berikutnya Anda cukup klik **Masuk dengan Google** (1 klik) dan langsung diarahkan ke **Portal Pilih Modul**.

### B. Untuk Akun yang Sudah Aktif (Contoh: Manager Nia)
Jika akun sudah aktif dan sudah bisa login dengan username & password:
1. **Login** ke sistem menggunakan username dan password seperti biasa.
2. Buka menu **Profil** (klik tombol **Profil** di kanan atas halaman Portal Pilih Modul `/portal/profile` atau menu Profile).
3. Pastikan kolom **Email** sudah diisi dengan alamat Gmail / Google yang akan dipakai login SSO.
   - Jika email berubah, isi **Password saat ini** lalu simpan perubahan terlebih dahulu.
4. Pada bagian **Hubungkan Google**, masukkan **Password saat ini** lalu klik **Hubungkan Google**.
5. Pilih akun Google yang ingin ditautkan.
6. Jika berhasil, status berubah menjadi **Google terhubung** dan selanjutnya Anda dapat login 1 klik melalui tombol **Masuk dengan Google**.

---

## 3. Panduan untuk Developer (ACC & Pengaturan Modul)

### A. Menyetujui (ACC) Pendaftar SSO Baru
1. Masuk ke menu **Account → Manajemen Akun** (`/superuser/account/user`).
2. Buka tab **Perlu Approval** (berisi pendaftar Google SSO yang masih `is_active = 0`).
3. Klik tombol **Proses** (ikon centang hijau) pada baris user eksekutif yang baru mendaftar.
4. Lengkapi data yang diperlukan:
   - **Nama**, **Username**, **Password awal** (dapat menggunakan tombol **Generate**).
   - **Jabatan**, **Divisi**, **Cabang**, dan **Profil akses**.
5. Pada dropdown **Akses eksekutif**, pilih kategori yang sesuai:
   - `Eksekutif — Owner`
   - `Eksekutif — Keluarga Owner`
   - `Eksekutif — Manager`
6. Pada bagian **Akses modul**, centang modul-modul yang diberikan (misalnya `MIS`, `CRM`, `AO`, `TRS`, dll.).
7. Klik **Aktifkan User**.

### B. Mengatur Akun Eksekutif yang Sudah Ada (Contoh: Nia)
1. Masuk ke **Account → Manajemen Akun**, buka tab **Aktif**, lalu cari akun terkait (misalnya `nia`).
2. Klik tombol **Edit**.
3. Pastikan **Email** sudah diisi dengan email Google yang akan dipakai untuk SSO.
   > **Catatan:** Mengubah email pada halaman Edit akan melepas tautan Google lama dan mereset `email_verified_at`. Setelah email diubah, minta user menautkan Google melalui halaman **Profil** (verifikasi password + klik **Hubungkan Google**).
4. Pada dropdown **Akses eksekutif**, pilih `Eksekutif — Manager` (atau `Owner` / `Keluarga Owner`).
5. Sesuaikan **Akses modul** sesuai kebutuhan.
6. Klik **Simpan Perubahan**.

---

## 4. Ketentuan & Troubleshooting

- **Domain Email yang Diizinkan**: Saat ini Google SSO mengizinkan domain `gmail.com`, `googlemail.com`, `lssoft88.xyz`, dan `lsfragrance.id` (konfigurasi di `config/services.php` key `google.allowed_domains`).
- **Pesan *"Akun dengan email ini sudah ada. Login dulu memakai password..."***: Muncul jika email akun lama belum berstatus terverifikasi (`email_verified_at` masih kosong). Solusinya: login dengan password sekali, lalu klik **Hubungkan Google** dari halaman **Profil**.
- **Pesan *"Akun Anda belum memiliki akses modul"***: Akun sudah aktif tetapi belum ada modul yang dicentang. Developer perlu mencentang minimal satu modul pada halaman **Edit** akun tersebut.
- **Migrasi Database**: Pastikan migrasi `2026_12_28_000001_add_executive_flag_to_superusers_table` sudah dijalankan (`php artisan migrate`).
