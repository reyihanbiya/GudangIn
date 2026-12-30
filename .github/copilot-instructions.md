# Instruksi proyek GudangIn

## Konteks proyek
- GudangIn adalah aplikasi persediaan dan point-of-sale yang menggunakan Laravel 12, PHP 8.2+, Livewire, dan MariaDB.
- Pastikan perubahan sesuai dengan struktur Laravel, antarmuka berbahasa Indonesia, dan mekanisme otorisasi yang sudah digunakan.
- Sebelum mengubah perilaku, baca bagian PRD dan implementasi atau tes terkait. Perlakukan perubahan yang sudah ada di worktree sebagai pekerjaan pengguna.

## Aturan rekayasa
- Batasi perubahan pada lingkup yang diminta dan pertahankan perilaku yang ada, kecuali permintaan secara eksplisit mengubahnya.
- Tempatkan aturan bisnis mengikuti pola controller, service, dan model yang sudah ada. Hindari penggandaan logika transaksi atau akuntansi.
- Validasi semua masukan yang dikendalikan pengguna dan tegakkan otorisasi di server, bukan hanya di antarmuka.
- Gunakan transaksi basis data untuk penulisan data yang saling terkait. Kegagalan penjualan, penerimaan pembelian, atau penjurnalan tidak boleh meninggalkan data parsial atau stok yang keliru.
- Kaitkan perubahan stok dengan penjualan yang berhasil atau penerimaan barang yang terkonfirmasi. Cegah pemrosesan callback dan peristiwa akuntansi secara berulang.
- Ayat jurnal harus seimbang, menggunakan peran integrasi COA yang aktif dan dikonfigurasi, serta dapat ditelusuri ke transaksi sumbernya.
- Jangan mencatat kata sandi, kredensial pembayaran, data nota privat, atau informasi sensitif lainnya ke log. Jangan pernah menambahkan kredensial pelanggan atau penyedia layanan yang asli ke kode, fixture, atau dokumentasi.
- Gunakan data sintetis dalam tes. Palsukan permintaan HTTP eksternal; jangan melakukan panggilan nyata ke penyedia layanan atau API AI dari tes.
- Tambahkan tes terarah untuk perilaku baru dan jalur kegagalan yang relevan. Utamakan tes fitur PHPUnit yang sudah ada.
- Jangan menyembunyikan kesalahan secara diam-diam atau mengembalikan hasil seolah-olah berhasil ketika penyimpanan wajib gagal.
- Perbarui dokumentasi terkait langsung jika perilaku atau petunjuk penggunaan berubah.

## Validasi
- Jalankan tes relevan dengan cakupan paling sempit terlebih dahulu menggunakan `php vendor\phpunit\phpunit\phpunit --configuration phpunit.xml <file-tes-atau-filter>`.
- Jalankan seluruh rangkaian tes PHPUnit jika perubahan memengaruhi perilaku bersama atau tes terarah menemukan regresi.
- Gunakan Laravel Pint untuk merapikan berkas PHP yang diubah bila diperlukan.
- Jangan menjalankan migrasi, seeder, atau perintah basis data yang merusak data pada basis data pengembang tanpa izin eksplisit.

## Perubahan berbantuan AI
- Perlakukan saran yang dihasilkan AI sebagai hal yang belum terverifikasi sampai diperiksa terhadap kode, kebutuhan, dan tes.
- Catat bantuan AI yang bermakna dan keputusan peninjauan teknis di `docs/JURNAL_PROMPT_AI.csv`.
- Jangan mengarang prompt, informasi model/versi, hasil tes, tangkapan layar, atau referensi commit. Tandai bukti sebagai belum tersedia atau tertunda jika belum diambil.
- Pengelola manusia harus meninjau diff akhir dan menjalankan pemeriksaan proyek sebelum menerima perubahan.
