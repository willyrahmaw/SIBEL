# SIBEL — Sistem Informasi Bimbingan Belajar Privat

**SIBEL** adalah aplikasi manajemen bimbingan belajar privat berbasis web yang dibangun dengan **Laravel 13**, **Livewire 4**, dan **Tailwind CSS 4**. Dirancang khusus untuk operasional guru/tutor les privat bersama wali murid dengan arsitektur **2 role** yang bersih dan terisolasi:

- **Tutor (Pengajar):** Mengelola siswa, wali murid, jadwal, sesi belajar, paket kuota, materi, tugas, penilaian, rapor perkembangan, tagihan, pembayaran, dan keuangan pribadi tutor.
- **Wali Murid (Parent):** Memantau satu atau beberapa anak dalam satu akun — melihat jadwal, riwayat sesi, mengajukan *reschedule*/izin, mengunduh materi, mengunggah bukti tugas, melihat grafik tren nilai & rapor PDF, membayar tagihan, dan berkomunikasi dengan tutor.

---

## Fitur Utama

### Portal Tutor
- **Dashboard Terpadu:** KPI siswa/wali/jadwal hari ini, *onboarding checklist* untuk tutor baru, aksi cepat **Catat Hasil Sesi**, peringatan kuota hampir habis (≤ 1 sesi) dengan tombol **1-Klik Perpanjang Paket**, dan pencarian cepat global (`Ctrl+K`).
- **Siswa & Wali Murid:** Onboarding wali murid & banyak anak sekaligus, aktivasi akun aman via token SHA-256 (berlaku 48 jam), serta relasi mengajar non-destruktif (riwayat tetap terjaga).
- **Jadwal & Kalender Mingguan:** Jadwal satu kali atau berulang multi-hari (mis. Senin & Kamis) dengan deteksi bentrok otomatis (tutor & siswa), tampilan **Agenda Mingguan**, **Kalender Mingguan (7 kolom)**, dan **Daftar Jadwal**.
- **Sesi Pembelajaran & Presensi:** Pencatatan hasil pertemuan, presensi siswa, pemotongan kuota idempoten (*ledger* anti potong ganda), auto-invoice untuk paket per sesi, serta persetujuan/penolakan pengajuan *reschedule*/izin dari wali murid.
- **Akademik & Rapor PDF:** Distribusi materi privat, tugas & review bukti jawaban wali murid, penilaian dengan grafik tren nilai (**Chart.js**), dan **Export PDF Laporan Perkembangan**.
- **Paket Belajar & Kuota:** Paket kuota sesi maupun bayar per sesi, *snapshot* harga/durasi, riwayat *ledger* kuota, penyesuaian manual, dan perpanjangan paket cepat.
- **Tagihan, Pembayaran & Keuangan Pribadi:** Pembuatan tagihan otomatis/manual, **Export PDF Invoice**, kuitansi cetak, verifikasi transfer manual, integrasi **Doit.id**, pencatatan pengeluaran operasional, grafik arus kas 6 bulan, dan **Export PDF Laporan Keuangan Pribadi Tutor**.
- **Komunikasi & WhatsApp:** Pesan dua arah (*polling* realtime) + tombol **Share WhatsApp (`wa.me`)** siap kirim untuk pengingat jadwal, ringkasan sesi, tagihan, dan kuitansi.
- **Pengaturan Pembayaran Fleksibel:** Rekening bank, e-wallet, upload foto **QRIS Statis** privat, dan toggle **ON/OFF Payment Gateway Doit.id** per tutor.

### Portal Wali Murid
- **Ringkasan Multi-Anak:** *Switcher* anak terpadu dengan KPI per anak (sisa kuota, sesi selesai, rata-rata nilai, tagihan belum lunas) dan pintasan navigasi cepat.
- **Jadwal & Reschedule:** Melihat jadwal aktif, riwayat pembelajaran, catatan tutor, serta mengajukan **Reschedule / Izin Tidak Hadir** untuk sesi mendatang.
- **Materi & Tugas:** Unduh materi privat dan unggah foto/PDF **bukti pengerjaan tugas** langsung ke tutor.
- **Perkembangan Belajar:** Grafik tren nilai per mata pelajaran & unduh **Laporan Perkembangan PDF**.
- **Tagihan & Pembayaran:** Bayar otomatis via **Doit.id** (QRIS *inline* + Virtual Account dengan sinkronisasi status otomatis) saat diaktifkan tutor, atau **Konfirmasi Transfer Manual** (menampilkan rekening & foto QRIS statis tutor), plus unduh **Invoice PDF** & **Kuitansi**.

---

## Tech Stack

- **Backend:** PHP 8.4+, Laravel 13, Livewire 4
- **Frontend:** Tailwind CSS 4 (Vite), Alpine.js, Chart.js, Font Awesome, SweetAlert2, `qrcode`
- **PDF & SSL:** `barryvdh/laravel-dompdf`, `composer/ca-bundle`
- **Database:** MySQL 8 (produksi/lokal) & SQLite `:memory:` (PHPUnit)
- **Lokalisasi:** Bahasa Indonesia, Zona Waktu `Asia/Jakarta`, Mata Uang `IDR`

---

## Persyaratan Sistem

- PHP >= 8.4 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- Composer 2.x
- Node.js >= 20 & npm
- MySQL 8.x (atau MariaDB yang kompatibel)

---

## Panduan Instalasi

1. **Clone repository & masuk ke folder proyek:**
   ```bash
   git clone <url-repository> sibel
   cd sibel
   ```

2. **Install dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Salin file environment & generate application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database & pengaturan di `.env`:**
   ```env
   APP_NAME=SIBEL
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sibel
   DB_USERNAME=root
   DB_PASSWORD=

   # Pendaftaran tutor publik otomatis ditutup setelah 1 tutor utama terdaftar.
   # Ubah ke true jika ingin membuka pendaftaran tutor tambahan.
   SIBEL_ALLOW_PUBLIC_TUTOR_REGISTRATION=false

   # Payment Gateway Doit.id (Opsional — bisa juga di-ON/OFF per tutor di /tutor/profil)
   DOIT_ENABLED=true
   DOIT_BASE_URL=https://pay.doit.id
   DOIT_API_KEY=
   DOIT_WEBHOOK_SECRET=
   ```

5. **Jalankan migrasi & seeder demo:**
   ```bash
   # Data demo standar (2 tutor, 3 wali murid, 4 siswa)
   php artisan migrate --seed

   # Atau data demo + 18 keluarga & 25 siswa tambahan (untuk uji paginasi & pencarian)
   php artisan migrate:fresh --force
   php artisan db:seed --class=BulkStudentSeeder --force
   ```

6. **Jalankan server lokal (aset CSS/JS hasil build sudah disertakan di `public/build/`):**
   ```bash
   # Opsional — hanya perlu jika mengubah CSS/JS (hosting tanpa Node.js tidak perlu menjalankan ini)
   npm run build

   php artisan serve
   ```
   Akses aplikasi di `http://127.0.0.1:8000`.

---

## Akun Demo (Hasil Seeder)

Password default semua akun demo: **`password`**

| Role | Nama | Email | Keterangan |
| :--- | :--- | :--- | :--- |
| Tutor Utama | Daniel Brooks, M.Ed | `tutor@sibel.test` | Tutor utama dengan data siswa, jadwal, paket, tagihan & keuangan |
| Tutor 2 | Hannah Collins, M.A | `tutor2@sibel.test` | Tutor kedua untuk uji isolasi data antar tutor |
| Wali Murid 1 | Mrs. Emily Carter | `wali@sibel.test` | Multi-anak (Liam Carter & Chloe Carter) |
| Wali Murid 2 | Mr. Michael Reed | `wali2@sibel.test` | Orang tua Ethan Reed |
| Wali Murid 3 | Mrs. Rachel Foster | `wali3@sibel.test` | Orang tua Sophia Foster |

---

## Pengujian & Utilitas

### Automated Test Suite
Seluruh fitur inti, otorisasi antar-role, anti-bentrok jadwal, ledger kuota, webhook Doit.id, PDF export, dan toggle payment gateway diverifikasi dengan PHPUnit:

```bash
php artisan test
```
*(51 tests, 333 assertions)*

### Screenshot Otomatis Semua Halaman
Script Node.js (`playwright-core`) tersedia untuk mengambil screenshot penuh seluruh halaman Auth, Portal Tutor, dan Portal Wali Murid (pastikan `php artisan serve` berjalan):

```bash
# Desktop (1440x900) -> screenshots/desktop/
npm run screenshots

# Mobile (390x844) -> screenshots/mobile/
npm run screenshots:mobile
```

---

## Lisensi

Proyek ini dirilis menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
