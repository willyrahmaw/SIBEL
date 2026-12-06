# design.md

# SIBEL — UI/UX Design System

## 1. Identitas dan Arah Produk

**SIBEL** adalah aplikasi manajemen les privat mandiri yang menghubungkan Tutor dan Wali Murid. Produk ini bukan dashboard lembaga bimbel dan bukan sistem administrasi sekolah.

**Role aplikasi hanya dua:**
- Tutor
- Wali Murid

Tutor membuat akun wali murid dan data siswa dari dashboard-nya. Wali murid menerima aktivasi akun, kemudian memantau pembelajaran anak. Tidak ada menu admin, staf, siswa login, cabang, atau pengelolaan lembaga.

Cakupan pendidikan: SD, SMP, SMA. Metode: offline dan online. Bahasa antarmuka: Bahasa Indonesia. Zona waktu: Asia/Jakarta. Mata uang: Rupiah (IDR).

## 2. Prinsip Visual

Arah visual:
- Premium, modern, profesional, tenang, dan terpercaya.
- Bersih dan fungsional; utamakan keterbacaan data.
- Palet navy, biru, putih, dan abu-abu netral.
- Tanpa gradient, glassmorphism, neon, atau dekorasi berlebihan.
- Hindari dashboard bento yang hanya dekoratif.
- Gunakan card hanya untuk ringkasan yang memang membantu.
- Ikon konsisten dan memiliki makna.
- Desain desktop dan mobile sama-sama diperhatikan; wali murid kemungkinan sering memakai ponsel.

Jangan membuat produk terlihat seperti aplikasi sekolah formal atau aplikasi anak-anak yang penuh ilustrasi.

## 3. Design Tokens

Gunakan CSS variables/Tailwind theme yang konsisten. Nilai berikut adalah acuan awal dan boleh diselaraskan dengan konfigurasi project:

```css
:root {
  --color-brand-950: #101D36;
  --color-brand-900: #172A4A;
  --color-brand-800: #1E3A63;
  --color-brand-700: #24518A;
  --color-brand-600: #2D67B2;
  --color-brand-500: #397FD0;
  --color-brand-100: #EAF2FC;
  --color-surface: #FFFFFF;
  --color-background: #F6F8FB;
  --color-border: #E4E9F0;
  --color-text: #172033;
  --color-muted: #687386;
  --color-success: #16834A;
  --color-warning: #B7791F;
  --color-danger: #C43D3D;
}
```

Aturan:
- Biru untuk aksi utama dan navigasi aktif.
- Hijau untuk status berhasil/lunas/hadir.
- Kuning untuk menunggu/perlu perhatian.
- Merah untuk gagal/terlambat/tidak hadir.
- Jangan mengandalkan warna saja; sertakan label atau ikon.
- Gunakan border tipis dan shadow ringan seperlunya.

## 4. Tipografi dan Spacing

- Gunakan font sans-serif modern yang mudah dibaca.
- Heading tegas tetapi tidak terlalu besar.
- Body text nyaman dibaca pada layar ponsel.
- Label form singkat dan jelas.
- Format tanggal Indonesia, misalnya `6 Desember 2026`.
- Format waktu 24 jam.
- Format uang `Rp1.250.000`.
- Gunakan skala spacing konsisten berbasis kelipatan 4 atau 8.
- Jaga lebar konten agar tabel/form tidak terlalu melebar.

## 5. Pola Layout

### Tutor
Dashboard tutor menggunakan sidebar pada desktop dan navigasi drawer pada mobile. Topbar berisi judul halaman, pencarian bila relevan, notifikasi, dan menu profil.

Navigasi tutor yang disarankan:
1. Dashboard
2. Siswa & Wali Murid
3. Jadwal Les
4. Sesi Pembelajaran
5. Materi & Tugas
6. Penilaian & Laporan
7. Paket & Tarif
8. Tagihan & Pembayaran
9. Keuangan
10. Profil dan Pengaturan

Kelompokkan navigasi secara ringkas. Jangan tampilkan menu yang belum tersedia atau tidak relevan.

### Wali Murid
Dashboard wali murid lebih sederhana dan mobile-friendly. Navigasi:
1. Ringkasan
2. Anak Saya
3. Jadwal
4. Pembelajaran
5. Materi & Tugas
6. Perkembangan
7. Tagihan & Pembayaran
8. Pesan/Notifikasi
9. Profil

Jika wali murid memiliki beberapa anak, sediakan pemilih anak yang selalu mudah ditemukan. Semua halaman akademik harus menunjukkan anak yang sedang dipilih agar tidak terjadi kebingungan.

## 6. Dashboard Tutor

Dashboard tutor menampilkan ringkasan operasional pribadi:
- Jadwal hari ini dan berikutnya.
- Sesi yang perlu diselesaikan atau dilengkapi catatannya.
- Jumlah siswa aktif.
- Wali murid yang baru dibuat/menunggu aktivasi.
- Tugas atau evaluasi yang perlu diperiksa.
- Tagihan belum dibayar.
- Ringkasan pendapatan periode berjalan.
- Aksi cepat: tambah wali murid, tambah siswa, buat jadwal, catat sesi, buat tagihan.

Jangan menampilkan data gabungan tutor lain. Jika belum ada data, tampilkan empty state dengan CTA yang relevan, misalnya “Tambahkan wali murid pertama”.

## 7. Dashboard Wali Murid

Dashboard wali murid menampilkan:
- Sapaan dan ringkasan akun.
- Pemilih anak.
- Jadwal les terdekat.
- Kehadiran/pertemuan terakhir.
- Ringkasan perkembangan terbaru.
- Tugas yang perlu diperhatikan.
- Tagihan yang belum lunas.
- Pengumuman atau pesan dari tutor.

Jangan tampilkan pendapatan, pengeluaran, laba, jurnal, atau laporan internal tutor. Tampilkan informasi yang terkait dengan anak pada akun wali murid tersebut saja.

## 8. Alur Tutor Membuat Akun Wali Murid dan Siswa

Ini adalah alur onboarding utama dan harus dibuat sederhana.

1. Tutor memilih “Tambah Wali Murid”.
2. Tutor mengisi nama, email/nomor telepon, dan informasi kontak.
3. Tutor menambahkan satu atau beberapa data anak.
4. Tutor menentukan relasi siswa dan mata pelajaran/layanan yang akan diberikan.
5. Sistem membuat akun wali murid atau menghubungkan ke akun yang sudah ada setelah verifikasi.
6. Sistem mengirim tautan aktivasi/set password yang aman.
7. Status akun ditampilkan: Menunggu Aktivasi, Aktif, atau Dinonaktifkan.

Form dapat dibuat bertahap (stepper) bila jumlah field cukup banyak. Jangan meminta tutor memasukkan password wali murid secara manual atau mengirim password plaintext.

Pada detail wali murid tampilkan:
- Informasi kontak.
- Status akun.
- Daftar anak.
- Tutor dan relasi pembelajaran.
- Jadwal mendatang.
- Ringkasan tagihan yang relevan.

## 9. Data Siswa dan Relasi Tutor

Halaman daftar siswa menampilkan nama siswa, jenjang/kelas, wali murid, mata pelajaran, status relasi, dan jadwal berikutnya.

Detail siswa menggunakan tab atau section:
- Ringkasan
- Wali Murid
- Tutor
- Jadwal
- Riwayat Sesi
- Materi & Tugas
- Penilaian dan Perkembangan
- Tagihan

Jika seorang siswa memiliki lebih dari satu tutor, tampilkan identitas tutor dan mata pelajaran/layanan masing-masing secara jelas. Tutor hanya melihat bagian data yang diizinkan untuk relasinya.

## 10. Jadwal dan Sesi

### Kalender
- Sediakan tampilan kalender bulanan dan mingguan.
- Bedakan offline dan online menggunakan label/icon.
- Tampilkan jam, siswa, mata pelajaran, dan status.
- Sediakan filter siswa dan status.
- Berikan peringatan konflik jadwal sebelum penyimpanan.
- Jadwal berulang harus menampilkan periode berlakunya.

### Sesi pembelajaran
Sesi aktual tidak boleh disamakan dengan jadwal. Detail sesi berisi:
- Waktu aktual.
- Status pelaksanaan.
- Presensi.
- Materi yang dibahas.
- Catatan tutor.
- Tugas lanjutan.
- Durasi dan ringkasan hasil.

Wali murid melihat ringkasan yang relevan dan mudah dipahami, bukan form administrasi internal tutor.

## 11. Materi, Tugas, dan Perkembangan

- Materi disusun berdasarkan siswa, mata pelajaran, dan sesi bila relevan.
- Tugas menampilkan instruksi, tenggat, lampiran, dan status.
- Penilaian menampilkan nilai, tanggal, mata pelajaran, dan catatan.
- Grafik perkembangan harus memiliki rentang waktu dan label yang jelas.
- Laporan perkembangan menggunakan bahasa yang mudah dipahami wali murid.
- Hindari memberi label negatif yang menghakimi siswa; gunakan deskripsi objektif dan saran tindak lanjut.

## 12. Paket, Tagihan, dan Pembayaran

### Tutor
Tutor dapat membuat paket/tarif, menerbitkan tagihan, mencatat pembayaran, memverifikasi bukti pembayaran, dan menerbitkan kuitansi.

### Wali Murid
Wali murid hanya melihat:
- Tagihan untuk anak yang terhubung.
- Rincian layanan/pertemuan.
- Jatuh tempo dan status.
- Riwayat pembayaran.
- Kuitansi.
- Form konfirmasi pembayaran jika diaktifkan.

Status yang disarankan:
- Draft
- Menunggu Pembayaran
- Menunggu Verifikasi
- Dibayar Sebagian
- Lunas
- Terlambat
- Dibatalkan

Tampilkan nominal dan status dengan jelas. Hindari menyembunyikan biaya tambahan atau rincian tagihan.

## 13. Keuangan Tutor

Area keuangan hanya tersedia untuk role Tutor dan merupakan catatan usaha/praktik pribadi tutor tersebut.

Halaman dapat memuat:
- Ringkasan pemasukan.
- Pengeluaran.
- Piutang.
- Arus kas.
- Laba/rugi sederhana.
- Daftar transaksi.
- Jurnal dan buku besar jika akuntansi double-entry diterapkan.

Jangan membuat laporan konsolidasi antar-tutor. Jangan pernah menampilkan halaman ini pada navigasi atau route wali murid.

## 14. Komponen UI

Bangun komponen reusable:
- Button: primary, secondary, outline, danger, ghost.
- Input, select, textarea, date picker, time picker.
- Searchable select untuk memilih siswa/wali murid.
- Status badge dengan label teks.
- Table dengan pagination, sorting, filter, dan empty state.
- Modal/drawer untuk tindakan singkat.
- Confirmation dialog untuk tindakan destruktif.
- Toast/alert untuk hasil aksi.
- Tabs untuk detail siswa dan wali murid.
- Calendar dan schedule item.
- File uploader dengan validasi format/ukuran.
- Empty state dan skeleton loading.

Setiap komponen harus memiliki state normal, hover, focus, disabled, loading, error, dan success yang sesuai.

## 15. Responsive dan Aksesibilitas

- Pastikan seluruh alur utama dapat digunakan pada layar ponsel.
- Tabel kompleks dapat berubah menjadi list/card row pada layar kecil.
- Form menggunakan satu kolom pada ponsel.
- Tombol aksi utama mudah dijangkau.
- Area sentuh cukup besar.
- Kontras teks memadai.
- Semua input memiliki label.
- Status tidak hanya dibedakan dengan warna.
- Modal dan drawer dapat ditutup dengan jelas dan tidak memotong konten.

## 16. Bahasa dan Microcopy

Gunakan bahasa Indonesia yang jelas, ramah, dan profesional.

Contoh:
- “Tambah Wali Murid”
- “Tambah Siswa”
- “Buat Jadwal Les”
- “Catat Hasil Pertemuan”
- “Aktivasi Akun”
- “Menunggu Verifikasi Pembayaran”
- “Belum ada jadwal”
- “Belum ada laporan perkembangan”

Hindari istilah teknis internal pada tampilan wali murid. Gunakan “Pertemuan” atau “Sesi Les” daripada istilah database/akuntansi.

## 17. Acceptance Criteria

Desain dianggap sesuai jika:
- Hanya ada dua pengalaman role: Tutor dan Wali Murid.
- Tidak ada navigasi Admin, Super Admin, Staf, atau Siswa.
- Tutor dapat membuat akun wali murid dan menambahkan beberapa siswa.
- Wali murid dapat memilih dan memantau anak-anaknya.
- Tutor hanya melihat data siswa yang terhubung dengannya.
- Wali murid hanya melihat data anak yang terhubung dengan akunnya.
- Keuangan internal tutor tidak terlihat oleh wali murid.
- Semua halaman nyaman digunakan di desktop dan mobile.
- Tampilan konsisten, ringan, profesional, dan tidak berlebihan.
