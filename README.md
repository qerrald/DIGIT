<div align="center">
  <img src="./public/assets/logo.png" alt="Logo TK Telkom Mojokerto — Sistem DIGIT" width="220" />
  <img src="https://github.com/user-attachments/assets/aa45e359-a80f-43d5-8548-c14c3559bb2c" width="190" />
  <h1>DIGIT — Monitoring Perkembangan Anak</h1>
  <p><strong>Web Monitoring Perkembangan dan Portofolio Murid TK Telkom Mojokerto</strong></p>
  <p><em>Implementasi Paradigma Object Oriented · Arsitektur 6 Data Store Terpadu</em></p>

  <!-- Badges -->
  <p>
    <img src="https://img.shields.io/badge/Laravel-13+-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13+" />
    <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white" alt="PHP 8.3+" />
    <img src="https://img.shields.io/badge/MySQL-6_Data_Store-4479A1?logo=mysql&logoColor=white" alt="MySQL 6 Data Store" />
    <img src="https://img.shields.io/badge/TailwindCSS-4.0-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4" />
    <img src="https://img.shields.io/badge/Vite-8.0-646CFF?logo=vite&logoColor=white" alt="Vite 8" />
    <img src="https://img.shields.io/badge/PHPUnit-18%2F18_Passed-15734E?logo=phpunit&logoColor=white" alt="PHPUnit Verified" />
  </p>
</div>

---

## 📖 Daftar Isi
1. [Tentang Proyek](#-tentang-proyek)
2. [Fitur Utama](#-fitur-utama)
3. [Arsitektur & Teknologi](#-arsitektur--teknologi)
4. [Struktur Folder](#-struktur-folder)
5. [Panduan Instalasi](#-panduan-instalasi-development-mode)
6. [Akun Pengujian (Demo per Role)](#-akun-pengujian-demo-per-role)
7. [Alur Penggunaan Aplikasi (User Flow)](#-alur-penggunaan-aplikasi-user-flow)
8. [Tim Pengembang](#-tim-pengembang)
9. [Roadmap](#-roadmap-pengembangan)

---

## 📌 Tentang Proyek

**Sistem DIGIT** adalah portal web resmi monitoring tumbuh kembang dan portofolio murid untuk **TK Telkom Mojokerto** (di bawah Yayasan Pendidikan Telkom). Aplikasi ini dibangun untuk mendigitalisasi pencatatan akademik harian yang sebelumnya tersebar secara manual menjadi satu ekosistem terpadu, transparan, dan terverifikasi.

Dirancang dengan **paradigma Object Oriented (MVC)** menggunakan **Laravel 13** dan skema basis data **MySQL 6 Data Store (`D1`–`D6`)**, Sistem DIGIT menghubungkan empat peran pengguna (**Admin Sekolah**, **Guru Kelas**, **Orang Tua / Wali**, dan **Kepala Sekolah**) dalam satu alur kendali mutu berlapis—memastikan setiap catatan perkembangan, karya anak, dan rapor semester telah ditinjau Kepala Sekolah sebelum tampil kepada orang tua murid.

---

## ✨ Fitur Utama

### 🔐 1. Autentikasi Aman & Role-Based Access Control (4 Peran)
Isolasi hak akses ditegakkan langsung di sisi server melalui `DigitAuthMiddleware` dan `DigitScope` untuk 4 peran (`role_id` 1–4):
- **Admin Sekolah:** CRUD akun pengguna, persetujuan/penolakan pendaftar `pending`, pembukaan kunci akun (*unlock*), *Last-Active-Admin Guard*, dan CRUD data induk seluruh siswa (dengan *Delete Guard* 4 tabel akademik `D3`–`D6`).
- **Guru Kelas:** Ruang kerja terisolasi per kelas aktif pilihan (`TK A` / `TK B`) untuk absensi, observasi perkembangan, kegiatan, portofolio karya, diskusi, dan penyusunan draft rapor.
- **Orang Tua / Wali:** Registrasi mandiri tervalidasi NIS + tanggal lahir anak, akses *read-only* khusus anak terhubung untuk data berstatus `approved`, diskusi portofolio, *Student Presence Pass*, dan cetak rapor PDF.
- **Kepala Sekolah:** Pemantauan seluruh kelas, verifikasi ketat item berstatus `pending` (*Setujui* / *Minta Revisi* dengan catatan wajib), serta pembuatan 6 jenis Laporan Umum Sekolah.
- Dilengkapi proteksi **Bcrypt 12 rounds**, wajib ganti sandi (`must_change_password`), *Same-Origin Session Cookie + CSRF*, dan **lockout otomatis 15 menit (HTTP 423)** setelah 3× gagal login.

### 🌱 2. Observasi 7 Aspek Perkembangan & Absensi Harian
- **7 Aspek Baku PAUD:** *Agama & Moral*, *Kognitif*, *Bahasa*, *Motorik Kasar*, *Motorik Halus*, *Sosial-Emosional*, dan *Seni*.
- **Absensi Satuan & Batch Roll-Call:** Pencatatan status *Hadir*, *Izin*, *Sakit*, dan *Alpha* dengan proteksi kunci unik komposit (`student_id` + `attendance_date`) anti-duplikasi.
- **Kendali Mutu Otomatis:** Setiap perubahan catatan perkembangan atau portofolio oleh guru otomatis mereset status ke `pending` agar ditinjau ulang oleh Kepala Sekolah.

### 🎨 3. Portofolio Karya Anak & Diskusi 2 Arah (Split Lightbox)
- **Target Fleksibel (XOR):** Karya portofolio (`JPG`, `PNG`, `WebP` maks. `5 MB`) dapat ditautkan secara eksklusif ke satu siswa tertentu atau satu kelas.
- **Utas Diskusi 2 Arah:** Guru dan Orang Tua dapat berdiskusi langsung pada karya yang telah berstatus `approved` dalam antarmuka *Split Lightbox* dengan normalisasi balasan berutas (hingga 10 tingkat).

### 📄 4. Rapor Semester Digital & 6 Laporan Umum Sekolah (PDF A4)
- **Rapor Semester:** Penilaian integer skala `1–10` untuk 7 aspek perkembangan disertai *snapshot* otomatis rekap absensi, catatan perkembangan, dan portofolio semester (*Ganjil* Jul–Des / *Genap* Jan–Jun).
- **Cetak PDF A4 Siap Cetak:** Tersedia pratinjau dan cetak PDF A4 langsung dari browser untuk Rapor Semester Anak serta **6 jenis Laporan Umum Sekolah** (*Ringkasan Sekolah*, *Data Siswa*, *Absensi*, *Perkembangan*, *Kegiatan*, dan *Portofolio*) dengan filter periode tanggal.

---

## 🛠️ Arsitektur & Teknologi

Proyek ini menggunakan *stack* web *client–server* modern yang teruji otomatis:

- **Backend Framework:** [Laravel ^13.17](https://laravel.com/) (`PHP ^8.3`) — Arsitektur MVC dengan 10 Controller API & Halaman, Middleware RBAC, dan single initial loader `/api/bootstrap`.
- **Database:** [MySQL](https://www.mysql.com/) (`digit_tk_6ds`) — Skema **6 Data Store** terintegrasi (`users`, `students`, `development`, `attendance`, `activity_portfolios`, `student_reports`) dengan integritas Foreign Key (`RESTRICT` / `SET NULL`) serta kolom JSON terstruktur (`guardians`, `comments`, `scores`, `snapshot`).
- **Frontend & Styling:** Blade Templates (18 halaman), Vanilla JavaScript modular, [Tailwind CSS v4](https://tailwindcss.com/), CSS Design Tokens (*Telkom Crimson + Warm Porcelain*), dan [Vite 8](https://vite.dev/).
- **Tipografi:** Kombinasi font **Bricolage Grotesque** (display) dan **Figtree** (UI/body).
- **Pengujian Otomatis:** [PHPUnit ^12.5](https://phpunit.de/) — **18/18 Feature Tests lulus (217 assertions)** mencakup autentikasi, lockout, RBAC lintas peran, verifikasi ketat, komentar, rapor, delete guard, dan uji regresi.

---

## 📂 Struktur Folder

```text
📦 digit-6ds
 ┣ 📂 app
 ┃ ┣ 📂 Http
 ┃ ┃ ┣ 📂 Controllers
 ┃ ┃ ┃ ┣ 📂 Api              # 9 REST JSON API Controller (Auth, Account, Student, Attendance, Development, Activity, Portfolio, Comment, StudentReport)
 ┃ ┃ ┃ ┗ 📜 PageController.php # Routing 18 halaman Blade & proteksi peran
 ┃ ┃ ┗ 📂 Middleware         # DigitAuthMiddleware (Sesi, Status Aktif & RBAC)
 ┃ ┣ 📂 Models               # 6 Eloquent Model merepresentasikan D1–D6
 ┃ ┗ 📂 Support              # DigitScope (Isolasi data per peran, kelas & wali)
 ┣ 📂 database
 ┃ ┣ 📂 migrations           # Skema 6 Data Store (core & academic tables)
 ┃ ┣ 📂 seeders              # DatabaseSeeder data awal sekolah & sampel
 ┃ ┗ 📜 digit_tk_6ds.sql     # File export database MySQL/MariaDB siap import
 ┣ 📂 public
 ┃ ┣ 📂 assets               # Logo Telkom Schools, ilustrasi hero & foto gerbang TK
 ┃ ┣ 📂 css                  # Design tokens (tokens.css), layout, komponen & print A4
 ┃ ┗ 📂 js                   # 17 modul JavaScript client-side (dashboard, absensi, portofolio, rapor, dll.)
 ┣ 📂 resources
 ┃ ┗ 📂 views/pages          # 18 halaman Blade (Landing, Login, Register & Dashboard 4 Peran)
 ┣ 📂 routes
 ┃ ┗ 📜 web.php              # Definisi rute halaman & 41 endpoint JSON API
 ┣ 📂 tests
 ┃ ┗ 📂 Feature              # DigitWorkflowTest.php (18 skenario end-to-end, 217 assertions)
 ┣ 📜 .env.example           # Template konfigurasi environment & database MySQL
 ┣ 📜 composer.json          # Dependensi PHP/Laravel & script automation
 ┗ 📜 package.json           # Dependensi Tailwind CSS v4 & Vite 8
```

---

## 🚀 Panduan Instalasi (Development Mode)

Pastikan di perangkat lokal sudah terpasang **PHP >= 8.3**, **Composer**, dan **MySQL / MariaDB** (bisa menggunakan **XAMPP**, **Laragon**, atau **Laravel Herd**). *(Node.js/Vite bersifat opsional karena seluruh 18 halaman aplikasi sudah menggunakan CSS & JS siap pakai di folder `public/`.)*

1. **Clone repositori pada branch `digit-6ds`** (atau ekstrak file `.zip` proyek):
   ```bash
   git clone -b digit-6ds https://github.com/qerrald/DIGIT.git digit-6ds
   ```

2. **Masuk ke direktori proyek:**
   ```bash
   cd digit-6ds
   ```

3. **Install dependensi PHP (Laravel):**
   ```bash
   composer install
   ```

4. **Konfigurasi Environment (`.env`) & Generate App Key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows Command Prompt gunakan `copy .env.example .env`. Pastikan `SESSION_DRIVER=file` dan `CACHE_STORE=file` tetap sesuai `.env.example`.)*
   Sesuaikan koneksi MySQL pada file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=digit_tk_6ds
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Siapkan database MySQL `digit_tk_6ds` & symlink storage:**
   - Buat database kosong bernama `digit_tk_6ds` di phpMyAdmin / MySQL.
   - **Import** file `database/digit_tk_6ds.sql` ke database `digit_tk_6ds` *(atau jalankan `php artisan migrate --seed`)*.
   - Buat symlink penyimpanan foto siswa & portofolio:
     ```bash
     php artisan storage:link
     ```

6. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```
   Akses aplikasi melalui browser pada [http://127.0.0.1:8000](http://127.0.0.1:8000) (atau `http://digit-6ds.test` jika menggunakan Laravel Herd).

7. **Jalankan pengujian otomatis (opsional):**
   ```bash
   php artisan test
   ```

---

## 🔑 Akun Pengujian (Demo per Role)

Setelah meng-import `database/digit_tk_6ds.sql` (atau menjalankan `php artisan migrate --seed`), akun berikut langsung aktif dan dapat digunakan untuk menguji seluruh 4 peran:

| Peran (Role) | Nama | Username | Password | Catatan |
| :--- | :--- | :--- | :--- | :--- |
| **Admin Sekolah** | Budi Santoso | `budi.santoso` | `admin123` | Kelola akun, persetujuan pendaftar, & data induk siswa |
| **Guru Kelas** | Bu Rina Wulandari | `rina.wulandari` | `guru123` | Setelah login pertama kali, pilih kelas aktif (`TK A` / `TK B`) di Beranda Guru |
| **Orang Tua / Wali** | Ibu Sari Dewi | `sari.dewi` | `ortu123` | Terhubung dengan siswa Aisyah Putri (`TK A`) |
| **Kepala Sekolah** | Ibu Hj. Maria Kusuma | `maria.kusuma` | `kepsek123` | Verifikasi perkembangan, portofolio, rapor, & cetak laporan umum |

> **Tips uji Registrasi Mandiri Orang Tua (`/daftar`):** Gunakan data siswa aktif yang belum terhubung wali, misalnya **Bima Pratama** (`NIS`: `1002`, `Tanggal Lahir`: `2020-07-02`, Kelas `TK A`) atau **Citra Lestari** (`NIS`: `1003`, `Tanggal Lahir`: `2019-11-21`, Kelas `TK B`), lalu setujui akun pendaftarnya melalui akun **Admin**.

---

## 🔄 Alur Penggunaan Aplikasi (User Flow)

1. **Portal Publik & Registrasi:** Pengguna mengunjungi Landing Page TK Telkom Mojokerto, lalu masuk melalui `/login` atau melakukan registrasi mandiri `/daftar` (status awal `pending`, dengan validasi NIS + tanggal lahir untuk Orang Tua).
2. **Aktivasi & Data Induk (Admin Sekolah):** Admin menyetujui akun pendaftar pada `/kelola-akun`, mengelola pemetaan wali siswa (JSON `guardians`), dan mengatur data induk murid di `/data-siswa`.
3. **Pencatatan Harian (Guru Kelas):** Guru memilih kelas aktif (`TK A` / `TK B`), lalu mengisi absensi harian/batch (`/absensi`), mencatat observasi 7 aspek (`/perkembangan`), agenda kegiatan (`/kegiatan`), mengunggah foto karya (`/portofolio`), dan menyusun draft rapor (`/laporan-guru`).
4. **Verifikasi Kendali Mutu (Kepala Sekolah):** Kepala Sekolah meninjau antrean item berstatus `pending`, kemudian memilih **Setujui (`approved`)** atau **Minta Revisi (`revision`)** beserta catatan perbaikan wajib.
5. **Transparansi & Pelaporan (Orang Tua & Kepala Sekolah):** Orang Tua memantau kehadiran, perkembangan, berdiskusi pada karya anak yang telah `approved`, serta mencetak **Rapor Semester PDF A4** (`/laporan-ortu`), sementara Kepala Sekolah dapat mencetak **6 Laporan Umum Sekolah** (`/laporan`).

---

## 👥 Tim Pengembang

Proyek ini disusun untuk mata kuliah **Rekayasa Perangkat Lunak (`CBK3FAB3`)** — Kelas **IT-07-02**, Program Studi Teknologi Informasi, Fakultas Informatika, **Universitas Telkom Surabaya (2026)**:

| No | Nama Lengkap | NIM |
| :-: | :--- | :--- |
| 1 | **Gerrald Asher Kristiawan** | `103092400085` |
| 2 | **Dirga Raya Firnanda** | `103092400070` |
| 3 | **Yohanes Setiawan** | `103092400028` |
| 4 | **Sungging Chandra Darmawan** | `103092400072` |
| 5 | **Mochammad Fikry Adhim** | `103092400008` |

---

## 🗺️ Roadmap Pengembangan

- [x] **Autentikasi Aman & RBAC 4 Peran:** Lockout 3×/15 menit, *Last-Active-Admin Guard*, dan isolasi akses `DigitScope`.
- [x] **Arsitektur 6 Data Store MySQL:** Integrasi penuh tabel `D1`–`D6` dengan validasi Foreign Key & JSON terstruktur.
- [x] **Verifikasi Berlapis & Cetak PDF A4:** Alur `draft` → `pending` → `approved` / `revision`, Rapor Semester, dan 6 Laporan Umum.
- [x] **Pengujian Otomatis PHPUnit:** 18 skenario *Feature Test* (217 assertions) lulus penuh.
- [ ] **Notifikasi Real-Time / WhatsApp Gateway:** Pemberitahuan otomatis ke orang tua saat catatan atau rapor anak disetujui.
- [ ] **Ekspor Rekap Excel (`.xlsx`):** Unduh rekap absensi dan laporan sekolah dalam format spreadsheet.
- [ ] **Dukungan Multi-Tahun Ajaran & Kenaikan Kelas:** Fitur arsip semester dan migrasi kelas otomatis antar tahun ajaran.

---
<div align="center">
  <i>Dikembangkan untuk mendukung transparansi tumbuh kembang dan portofolio murid TK Telkom Mojokerto 🇮🇩</i><br>
  <b>© 2026 Tim Sistem DIGIT — IT-07-02 · Universitas Telkom Surabaya.</b>
</div>
