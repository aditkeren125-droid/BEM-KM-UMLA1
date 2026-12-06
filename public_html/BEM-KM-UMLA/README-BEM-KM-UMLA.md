# BEM-KM-UMLA — Portal Utama

Portal utama BEM-KM-UMLA (Universitas Muhammadiyah Lamongan) yang diadaptasi dari proyek PHP native + MySQL yang dikirimkan.

## Pengaturan untuk server devaditya.my.id (sudah diterapkan)

- Alamat: https://devaditya.my.id/BEM-KM-UMLA (diatur di `baseurl.php`).
- Database: memakai database yang sama dengan project-satu; kredensial default sudah diisi di `config.php`.
- Tabel diberi awalan `bem_` (bukan `tb_`) supaya tidak bentrok dengan portal PojokLogika di database yang sama.
- Session memakai nama sendiri (`bem_sid`) supaya login tidak tercampur dengan project-satu.
- Import `database/schema.sql` lewat phpMyAdmin ke database tersebut, lalu daftar akun lewat `/admin/register.php`.

## Fitur yang sudah tersedia

- Beranda dengan hero, nilai gerakan, struktur kabinet, layanan mahasiswa, agenda, artikel terbaru, dan FAQ.
- Halaman Tentang Kami, Kegiatan, Layanan Mahasiswa, dan Kontak.
- CMS berita dan dashboard admin lama tetap dipertahankan di `/admin/`, dengan branding yang sudah disesuaikan.
- Kategori, tag, media, komentar, statistik views, artikel draft/pending/published.
- Skema database baru pada `database/schema.sql`.
- Koneksi database menggunakan environment variable, tidak lagi memakai kredensial proyek lama.
- URL menggunakan konfigurasi relatif sehingga dapat dipasang di document root atau subfolder.

## Instalasi MySQL

1. Buat database MySQL, lalu import `database/schema.sql` melalui phpMyAdmin atau CLI.
2. Buat user database dan berikan hak akses ke database tersebut.
3. Atur koneksi dengan environment variable berikut bila server mendukung:

```text
BEM_DB_HOST=127.0.0.1
BEM_DB_PORT=3306
BEM_DB_NAME=bem_km_umla
BEM_DB_USER=nama_user_database
BEM_DB_PASS=password_database
BEM_BASE_URL=
```

Jika shared hosting tidak mendukung environment variable, ubah nilai default di `config.php` sebelum upload. Jangan mengunggah file konfigurasi berisi password ke repositori publik.

## Upload ke server

1. Upload seluruh isi folder `project-satu` ke document root/domain/subfolder server.
2. Pastikan ekstensi PHP `mysqli` aktif dan versi PHP minimal 8.0.
3. Import database sebelum membuka situs.
4. Pastikan folder `uploads/` dapat ditulis oleh PHP, misalnya permission 755 atau sesuai aturan hosting.
5. Buka `/index.php` untuk situs publik dan `/admin/login.php` untuk CMS.
6. Buat akun admin melalui `/admin/register.php`, lalu hapus atau batasi akses halaman pendaftaran setelah akun dibuat.

## Catatan implementasi

Data struktur kabinet, agenda, dan FAQ pada beranda saat ini berupa konten awal yang mudah diganti di file PHP. Konten artikel memakai tabel CMS yang sama dengan proyek awal. Tahap berikutnya dapat menambahkan tabel khusus `events`, `services`, `organization_members`, dan `aspiration_reports` bila ingin seluruh fitur BEM dikelola dari dashboard.

## Validasi

Runtime PHP tidak tersedia di sandbox ini, sehingga lint dan koneksi MySQL perlu dijalankan kembali pada server yang memiliki PHP dan database. Sebelum produksi, uji login admin, upload media, pembuatan artikel, komentar, dan seluruh tautan navigasi.

## Standar penulisan kode

Format kode mengikuti proyek acuan `project-satu`:

- Indentasi 4 spasi, satu elemen HTML per baris, tidak ada kode yang di-minify dalam satu baris.
- Komentar pembagi seksi `// ===` pada PHP dan `<!-- === -->` pada HTML.
- Halaman publik memakai pola yang sama: set `$active_page` dan `$page_title`, lalu `include 'header.php'` ... `include 'footer.php'`.
- Output HTML memakai `<?php echo e(...); ?>`.
