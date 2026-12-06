# agents.md

# SIBEL — Private Tutoring Management System

## 1. Identitas Produk

**SIBEL** adalah aplikasi manajemen les privat mandiri yang menghubungkan **Tutor** dengan **Wali Murid**. Sistem bukan aplikasi operasional lembaga bimbel, bukan school management system, dan bukan platform multi-tenant SaaS.

Aplikasi memiliki tepat dua role:
- `tutor`
- `parent` (wali murid)

Tidak ada role admin, super admin, staf akademik, staf keuangan, atau akun siswa. Tutor mengelola kegiatan les dan membuat akun wali murid beserta data siswa yang diasuhnya. Wali murid menggunakan akun tersebut untuk memantau pembelajaran anak.

Sistem mendukung:
- Jenjang SD, SMP, dan SMA.
- Pembelajaran offline dan online.
- Satu akun wali murid untuk beberapa anak.
- Satu siswa dapat terhubung dengan lebih dari satu tutor.
- Penjadwalan, sesi belajar, kehadiran, materi, tugas, evaluasi, dan laporan perkembangan.
- Paket/pertemuan, tagihan, pembayaran, kuitansi, serta pencatatan keuangan pribadi tutor.

Gunakan Bahasa Indonesia untuk antarmuka. Zona waktu `Asia/Jakarta` dan mata uang `IDR`.

## 2. Stack Teknologi

Gunakan:
- Laravel 13 dan PHP 8.3+
- Livewire 4
- MySQL 8
- Tailwind CSS 4 melalui NPM/Vite
- Alpine.js untuk interaksi ringan bila diperlukan
- Chart.js untuk grafik
- Font Awesome untuk ikon
- SweetAlert2 untuk konfirmasi dan notifikasi
- Laravel Notifications dan Queue jika dibutuhkan
- Pest atau PHPUnit sesuai konfigurasi repository

Jangan menggunakan Tailwind CDN/browser untuk production. Simpan CSS dan JavaScript aplikasi pada asset project dan build melalui Vite. Sebelum menambah dependency, periksa `composer.json`, `package.json`, dan package yang sudah tersedia.

## 3. Model Pengguna dan Batas Produk

### Tutor
Tutor adalah pengguna utama yang mengelola:
- Profil, kontak, bio, foto, mata pelajaran, jenjang, tarif, dan metode pembelajaran.
- Akun wali murid yang dibuatnya.
- Data siswa dan relasi siswa-wali murid.
- Relasi mengajar dengan siswa.
- Jadwal dan ketersediaan waktu.
- Sesi belajar, presensi, catatan, materi, tugas, nilai, dan evaluasi.
- Paket belajar, tagihan, pembayaran, kuitansi, dan pengeluaran.
- Laporan pendapatan dan pencatatan akuntansi miliknya sendiri.

### Wali Murid (`parent`)
Wali murid dapat:
- Melihat dan memperbarui informasi akun sendiri yang diizinkan.
- Melihat anak-anak yang terhubung ke akunnya.
- Melihat tutor yang mengajar setiap anak.
- Melihat jadwal, presensi, materi, tugas, nilai, evaluasi, dan laporan perkembangan.
- Melihat tagihan, status pembayaran, dan kuitansi.
- Mengirim konfirmasi pembayaran beserta bukti jika fitur tersebut diaktifkan.
- Berkomunikasi dengan tutor melalui fitur komunikasi yang tersedia.

Wali murid tidak boleh mengubah catatan akademik, jadwal, tagihan, tarif, atau data keuangan tutor.

### Aturan onboarding akun
- Akun tutor dapat dibuat melalui alur registrasi tutor yang ditentukan project.
- Akun wali murid dibuat oleh tutor dari dashboard tutor.
- Tutor mengisi identitas wali murid dan membuat/mendaftarkan data akun wali murid.
- Sistem mengirim tautan aktivasi atau instruksi set password yang aman. Jangan mengirim password plaintext melalui email, log, atau notifikasi.
- Wali murid wajib menetapkan password sendiri melalui token aktivasi/reset yang memiliki masa berlaku.
- Email atau nomor telepon yang dipakai sebagai identifier login harus mengikuti aturan keunikan yang konsisten.
- Jika wali murid sudah memiliki akun, tutor harus dapat menghubungkan siswa ke akun yang sudah ada melalui mekanisme verifikasi; jangan membuat akun duplikat.
- Tidak ada registrasi akun siswa.

## 4. Aturan Relasi dan Kepemilikan Data

Relasi inti:
- Satu `parent` dapat memiliki banyak `students`.
- Satu `student` dimiliki/diakses oleh satu atau lebih wali murid hanya jika skenario tersebut secara eksplisit didukung; default awal adalah satu wali murid utama per siswa.
- Satu `student` dapat memiliki relasi dengan beberapa tutor.
- Satu tutor dapat mengajar banyak siswa.
- Jadwal, sesi, materi, tugas, evaluasi, tagihan, dan transaksi harus mengacu pada relasi tutor-siswa yang sah.

Gunakan pivot/relasi eksplisit seperti:
- `parent_student`
- `student_tutor`

Jangan menganggap bahwa semua tutor boleh melihat seluruh siswa. Tutor hanya dapat mengakses siswa yang memiliki relasi aktif dengannya. Wali murid hanya dapat mengakses siswa yang terhubung dengan akun wali murid tersebut.

Setiap query, route model binding, Livewire action, download, dan endpoint harus menerapkan scoping berdasarkan pengguna yang sedang login. Jangan hanya menyembunyikan tombol di UI; otorisasi wajib ditegakkan di server menggunakan Policies/Gates dan validasi relasi.

Riwayat pembelajaran dan pembayaran harus tetap dapat diaudit meskipun relasi tutor-siswa dinonaktifkan. Menonaktifkan relasi tidak boleh menghapus data historis.

## 5. Ruang Lingkup Fitur

### A. Autentikasi dan profil
- Login, logout, reset password, verifikasi email bila digunakan.
- Dashboard berbeda berdasarkan role.
- Profil tutor dan profil wali murid.
- Aktivasi akun wali murid yang dibuat tutor.
- Status akun dan status relasi siswa-tutor.

### B. Data akademik
- Data siswa: nama, tanggal lahir bila diperlukan, jenjang, kelas, sekolah opsional, catatan relevan.
- Mata pelajaran dan kompetensi tutor.
- Jenjang SD/SMP/SMA.
- Relasi tutor-siswa.
- Catatan kebutuhan belajar yang relevan dan tidak berlebihan.

### C. Jadwal dan pembelajaran
- Jadwal satu kali dan berulang.
- Tanggal efektif jadwal berulang.
- Mode offline/online, lokasi atau tautan meeting.
- Deteksi bentrok jadwal tutor dan siswa.
- Sesi belajar aktual terpisah dari jadwal.
- Presensi siswa dan status sesi.
- Catatan pembelajaran, materi, tugas, nilai, dan evaluasi.
- Laporan perkembangan yang dapat dilihat wali murid.

### D. Paket dan keuangan
- Tarif tutor dan paket belajar.
- Tagihan per sesi atau paket.
- Pembayaran penuh maupun cicilan.
- Bukti pembayaran dan kuitansi.
- Pengeluaran operasional tutor.
- Rekap pendapatan, piutang, pengeluaran, dan laba bersih.
- Opsional: jurnal akuntansi double-entry untuk pembukuan tutor.

Keuangan merupakan pencatatan usaha/praktik pribadi masing-masing tutor. Jangan membangun konsolidasi keuangan antar-tutor atau keuangan lembaga. Wali murid hanya melihat tagihan dan pembayaran yang terkait dengan anaknya; wali murid tidak boleh melihat laporan pendapatan, pengeluaran, jurnal, atau data keuangan tutor lainnya.

## 6. Aturan Bisnis Kritis

1. Jadwal rencana dan sesi belajar aktual harus menjadi entitas berbeda.
2. Jadwal berulang wajib memiliki rentang tanggal berlaku dan mekanisme pengecualian/perubahan.
3. Cegah bentrok jadwal tutor dan siswa pada waktu yang sama.
4. Sesi hanya dapat dibuat untuk relasi tutor-siswa yang aktif.
5. Presensi dan penyelesaian sesi harus memiliki status dan jejak perubahan.
6. Jika paket menggunakan kuota sesi, pengurangan kuota hanya terjadi satu kali setelah sesi memenuhi syarat penyelesaian dan verifikasi.
7. Catat perubahan kuota dalam ledger; jangan hanya mengubah angka saldo tanpa histori.
8. Simpan snapshot tarif dan deskripsi pada detail tagihan agar perubahan tarif tidak mengubah tagihan lama.
9. Pembayaran dapat dilakukan penuh atau bertahap; jumlah alokasi tidak boleh melebihi saldo tagihan.
10. Status pembayaran harus diturunkan dari transaksi dan alokasi yang valid, bukan input bebas.
11. Bukti pembayaran yang dikirim wali murid berstatus menunggu verifikasi sampai tutor menyetujuinya.
12. Jika jurnal double-entry diterapkan, total debit harus sama dengan total kredit.
13. Jurnal yang sudah diposting tidak boleh diedit langsung; koreksi dilakukan melalui reversal/adjustment.
14. Gunakan idempotency untuk proses otomatis agar transaksi/jurnal tidak tercatat ganda.
15. Periode yang ditutup tidak boleh menerima perubahan transaksi tanpa prosedur pembukaan kembali yang tercatat.
16. Data historis tetap tersedia ketika siswa berhenti atau relasi tutor-siswa dinonaktifkan.

## 7. Rekomendasi Entitas Database

Sesuaikan dengan kondisi repository dan normalisasi yang tepat. Kelompok tabel yang disarankan:

### Pengguna
- `users` — role `tutor` atau `parent`.
- `tutor_profiles`
- `parent_profiles`

### Akademik dan relasi
- `students`
- `parent_student`
- `student_tutor`
- `subjects`
- `tutor_subject`
- `education_levels` atau enum yang konsisten

### Jadwal dan pembelajaran
- `schedules`
- `schedule_exceptions` bila dibutuhkan
- `learning_sessions`
- `attendances`
- `learning_notes`
- `learning_materials`
- `assignments`
- `assignment_submissions`
- `assessments`
- `student_progress_reports`

### Paket dan transaksi
- `tutoring_packages`
- `student_packages`
- `session_quota_ledger`
- `invoices`
- `invoice_items`
- `payments`
- `payment_allocations`
- `payment_confirmations`
- `receipts`
- `expenses`

### Akuntansi tutor (jika diaktifkan)
- `accounts` / `chart_of_accounts`
- `journal_entries`
- `journal_lines`
- `accounting_periods`

### Sistem
- `notifications` sesuai kebutuhan
- `audit_logs`
- `attachments` atau penggunaan Laravel Storage dengan metadata aman
- `settings` hanya untuk pengaturan aplikasi yang benar-benar diperlukan

Hindari tabel atau struktur yang mengasumsikan keberadaan lembaga, cabang, staf administrasi, siswa sebagai akun login, atau multi-tenancy.

## 8. Arsitektur dan Kualitas Kode

- Ikuti struktur dan konvensi repository yang sudah ada sebelum mengubahnya.
- Gunakan Form Request atau validasi Livewire yang jelas.
- Gunakan Policies/Gates untuk otorisasi.
- Pisahkan business logic kompleks ke Service/Action class.
- Gunakan database transaction untuk operasi multi-tabel yang harus atomik.
- Gunakan Enum untuk status yang stabil.
- Hindari controller/Livewire component yang terlalu besar.
- Gunakan eager loading dan pagination untuk mencegah N+1.
- Gunakan soft delete hanya bila sesuai; jangan menghapus catatan transaksi.
- Simpan file melalui Laravel Storage, validasi MIME/ukuran, dan gunakan private disk untuk dokumen sensitif.
- Jangan pernah mempercayai ID siswa, tutor, tagihan, atau pembayaran dari client tanpa memeriksa relasinya.

## 9. Keamanan dan Privasi

- Terapkan authorization pada setiap operasi baca/tulis.
- Lindungi data pribadi anak dan wali murid.
- Jangan tampilkan data siswa kepada tutor yang tidak memiliki relasi.
- Jangan tampilkan data anak kepada wali murid yang tidak memiliki relasi.
- Lindungi bukti pembayaran, lampiran tugas, dan laporan dengan signed/authorized download.
- Jangan menyimpan password plaintext.
- Gunakan CSRF protection, validasi input, rate limiting untuk autentikasi, dan output escaping.
- Audit perubahan relasi, jadwal, presensi, nilai, tagihan, dan pembayaran.
- Jangan mencatat password, token aktivasi, atau data rahasia ke log.

## 10. Pengujian Wajib

Minimal uji:
- Tutor dapat membuat akun wali murid dan siswa.
- Wali murid menerima/menyelesaikan aktivasi akun.
- Tutor dapat menghubungkan beberapa siswa ke satu wali murid.
- Satu siswa dapat memiliki lebih dari satu tutor sesuai aturan relasi.
- Tutor A tidak dapat membaca atau mengubah siswa milik Tutor B tanpa relasi.
- Wali murid A tidak dapat melihat siswa milik Wali murid B.
- Tutor tidak dapat membuat jadwal untuk siswa yang tidak terhubung.
- Bentrok jadwal ditolak.
- Kuota tidak terpotong dua kali.
- Tagihan, pembayaran, dan alokasi tetap konsisten.
- Wali murid tidak dapat menyetujui pembayaran sendiri jika verifikasi harus dilakukan tutor.
- Wali murid tidak dapat mengakses laporan keuangan internal tutor.
- File privat tidak dapat diunduh tanpa otorisasi.

## 11. Cara Kerja Agent

Sebelum mengubah kode:
1. Baca `agents.md` dan `design.md`.
2. Periksa struktur repository, route, model, migration, komponen Livewire, asset, dan dependency yang sudah ada.
3. Identifikasi implementasi yang sudah tersedia.
4. Buat rencana perubahan kecil dan terukur.
5. Jangan mengganti struktur project atau menghapus fitur yang ada tanpa alasan dan persetujuan.

Implementasikan secara bertahap:
1. Foundation, autentikasi, role dua jenis, dan aktivasi akun wali murid.
2. Profil tutor/wali murid, siswa, dan relasi.
3. Mata pelajaran, tarif, dan paket.
4. Jadwal, sesi, dan presensi.
5. Materi, tugas, penilaian, dan laporan perkembangan.
6. Tagihan, pembayaran, dan kuitansi.
7. Pengeluaran dan laporan keuangan tutor.
8. Akuntansi double-entry jika memang diperlukan.
9. Notifikasi, audit, pengujian, dan hardening.

Setiap tahap harus memiliki migration, authorization, validasi, UI states, dan test yang relevan.

## 12. Definition of Done

Sebuah fitur dianggap selesai jika:
- Sesuai ruang lingkup dua role.
- Tidak memperkenalkan role lembaga/admin tanpa persetujuan.
- Otorisasi server-side berjalan.
- Relasi tutor-siswa dan wali murid-siswa tervalidasi.
- Tampilan konsisten dengan `design.md`.
- Loading, empty, success, validation, dan error states tersedia.
- Pengujian relevan lulus.
- Tidak ada akses silang data antar-tutor atau antar-wali murid.
- Dokumentasi singkat diperbarui bila perilaku sistem berubah.
