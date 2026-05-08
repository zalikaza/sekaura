# Aplikasi Absensi Sekolah — Role Sekretaris (UI/UX Dummy)

Teknologi: PHP (server-side rendering), HTML, CSS murni, sedikit JS. Tidak memakai framework.

## Struktur
- beranda.php — dashboard ringkasan + aksi cepat
- kelas.php — daftar kelas + tambah kelas (modal)
- absensimurid.php — input & monitoring absensi per murid (kalender per murid)
- kalender.php — kalender kegiatan (bulanan)
- obrolan.php — UI chat dummy
- akun.php — pengaturan akun
- menu.php — layout bersama (sidebar + navbar)
- data_dummy.php — data dummy di sesi + helper
- css/sekre.css — stylesheet utama
- assets/logo.svg — logo sederhana

## Cara Menjalankan (XAMPP)
1. Salin folder `absensi/` ke `htdocs` XAMPP Anda.
2. Jalankan Apache dari XAMPP.
3. Buka di browser: `http://localhost/absensi/beranda.php`.
4. Navigasi antar halaman via sidebar. Tema bisa di-toggle (🌗). Data tersimpan di sesi (dummy).

## Catatan
- Semua aksi hanya UI/dummy: modal, toast, chat, tambah kelas.
- Responsif untuk desktop, tablet, mobile. Tema light/dark.
