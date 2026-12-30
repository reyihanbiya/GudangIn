# Analisis Use Case — GudangIn

## Tugas 1 — Daftar Aktor

| Nama peran | Asal | Deskripsi singkat | Tingkat kemampuan teknis |
|---|---|---|---|
| Pegawai | Peran PRD | Mengelola data master, penjualan, pembelian, penerimaan barang, OCR nota, pengiriman, pembayaran, COA, dan jurnal sesuai hak akses. | Menengah |
| Owner | Peran PRD | Memantau laporan, mengelola akun pegawai, mengelola COA dan jurnal, serta memverifikasi pembayaran. | Menengah |
| Customer | Lajur customer/katalog web | Melakukan pembayaran, pelacakan pesanan, dan kalkulasi material. | Rendah |

Petugas Gudang, Kurir, dan Supplier tidak dimodelkan sebagai aktor karena berinteraksi melalui Pegawai. Sistem tidak menggunakan generalisasi aktor.

## Tugas 2 — Use Case Diagram

### Daftar Use Case

| ID | Use case | Prioritas | Aktor utama |
|---|---|---|---|
| UC-01 | Login pengguna | Wajib | Pegawai, Owner |
| UC-02 | Kelola pelanggan | Wajib | Pegawai |
| UC-03 | Kelola supplier | Wajib | Pegawai |
| UC-04 | Kelola persediaan | Wajib | Pegawai |
| UC-05 | Catat penjualan | Wajib | Pegawai |
| UC-06 | Kelola pembayaran | Wajib | Customer, Pegawai |
| UC-07 | Kelola pengiriman | Pendukung | Pegawai |
| UC-08 | Catat pembelian | Wajib | Pegawai |
| UC-09 | Terima barang | Wajib | Pegawai |
| UC-10 | Proses OCR nota | Wajib | Pegawai |
| UC-11 | Validasi hasil OCR | Wajib | Pegawai |
| UC-13 | Kelola COA | Wajib | Owner, Pegawai |
| UC-14 | Kelola jurnal umum | Wajib | Owner, Pegawai |
| UC-15 | Laporan penjualan | Wajib | Owner |
| UC-16 | Laporan pembelian | Wajib | Owner |
| UC-17 | Verifikasi pembayaran | Wajib | Owner, Pegawai |
| UC-18 | Pelacakan pesanan | Pendukung | Customer |
| UC-19 | Kalkulasi material | Pendukung | Customer, Pegawai, Owner |
| UC-20 | Kelola akun pegawai | Wajib | Owner |
| UC-21 | Validasi akun | Pendukung | Sistem |

UC-12 tidak digunakan karena kartu stok merupakan bagian dari pengelolaan persediaan, bukan use case terpisah.

### PlantUML

```plantuml
@startuml
left to right direction
skinparam linetype polyline
skinparam shadowing false

actor "Pegawai" as Pegawai
actor "Owner" as Owner
actor "Customer" as Customer

rectangle "GudangIn" {
  usecase "UC-01 Login pengguna" as UC1
  usecase "UC-02 Kelola pelanggan" as UC2
  usecase "UC-03 Kelola supplier" as UC3
  usecase "UC-04 Kelola persediaan" as UC4
  usecase "UC-05 Catat penjualan" as UC5
  usecase "UC-06 Kelola pembayaran" as UC6
  usecase "UC-07 Kelola pengiriman" as UC7
  usecase "UC-08 Catat pembelian" as UC8
  usecase "UC-09 Terima barang" as UC9
  usecase "UC-10 Proses OCR nota" as UC10
  usecase "UC-11 Validasi hasil OCR" as UC11
  usecase "UC-13 Kelola COA" as UC13
  usecase "UC-14 Kelola jurnal umum" as UC14
  usecase "UC-15 Laporan penjualan" as UC15
  usecase "UC-16 Laporan pembelian" as UC16
  usecase "UC-17 Verifikasi pembayaran" as UC17
  usecase "UC-18 Pelacakan pesanan" as UC18
  usecase "UC-19 Kalkulasi material" as UC19
  usecase "UC-20 Kelola akun pegawai" as UC20
  usecase "UC-21 Validasi akun" as UC21

  UC1 .> UC21 : <<include>>
  UC5 .> UC21 : <<include>>
  UC14 .> UC21 : <<include>>
  UC10 .> UC11 : <<include>>
  UC9 .> UC14 : <<include>>
  UC5 .> UC14 : <<include>>

  UC2 .> UC5 : <<extend>>\n(extension point:\npelanggan belum terdaftar)
  UC17 .> UC6 : <<extend>>\n(extension point:\npembayaran manual)
  UC10 .> UC8 : <<extend>>\n(extension point:\ngunakan OCR nota)
}

Pegawai -- UC1
Pegawai -- UC2
Pegawai -- UC3
Pegawai -- UC4
Pegawai -- UC5
Pegawai -- UC6
Pegawai -- UC7
Pegawai -- UC8
Pegawai -- UC9
Pegawai -- UC10
Pegawai -- UC11
Pegawai -- UC13
Pegawai -- UC14
Pegawai -- UC17
Pegawai -- UC19

Owner -- UC1
Owner -- UC13
Owner -- UC14
Owner -- UC15
Owner -- UC16
Owner -- UC17
Owner -- UC19
Owner -- UC20

Customer -- UC6
Customer -- UC18
Customer -- UC19
@enduml
```

## Tugas 3 — Skenario Use Case

Setiap use case memuat aktor, pemicu, prasyarat, alur utama, alternatif, pengecualian, dan pascakondisi.

### UC-01 Login pengguna — Wajib

- **Aktor:** Pegawai, Owner.
- **Pemicu:** Pengguna membuka halaman login.
- **Prasyarat:** Akun terdaftar dan password tersimpan dalam bentuk hash.
- **Alur utama:** 1) Pengguna memilih jenis akun. 2) Pengguna memasukkan username dan password. 3) Sistem memanggil UC-21 untuk memvalidasi akun. 4) Sistem mengarahkan pengguna ke dashboard sesuai peran.
- **Alternatif 1:** Owner login melalui halaman khusus Owner.
- **Alternatif 2:** Pegawai login melalui portal Pegawai.
- **Pengecualian 1:** Kredensial tidak valid; login ditolak.
- **Pengecualian 2:** Akun tidak memiliki peran yang sesuai; sesi tidak dibuat.
- **Pascakondisi:** Sesi aktif pada peran yang bersangkutan; tidak ada perubahan stok atau jurnal.

### UC-02 Kelola pelanggan — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Pegawai membuka menu pelanggan.
- **Prasyarat:** Pegawai telah login.
- **Alur utama:** 1) Sistem menampilkan daftar pelanggan. 2) Pegawai memilih tambah, ubah, atau hapus. 3) Sistem memvalidasi data. 4) Sistem menyimpan perubahan.
- **Alternatif 1:** Pegawai menambahkan pelanggan baru saat mencatat penjualan.
- **Pengecualian 1:** Data pelanggan wajib tidak lengkap atau tidak valid.
- **Pengecualian 2:** Pelanggan sudah digunakan pada transaksi dan tidak dapat dihapus.
- **Pascakondisi:** Data pelanggan tersimpan atau berubah; tidak ada perubahan stok atau jurnal.

### UC-03 Kelola supplier — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Pegawai membuka menu supplier.
- **Prasyarat:** Pegawai telah login.
- **Alur utama:** 1) Sistem menampilkan daftar supplier. 2) Pegawai menambah, mengubah, atau menghapus supplier. 3) Sistem memvalidasi data. 4) Sistem menyimpan perubahan.
- **Alternatif 1:** Pegawai memilih supplier yang sudah tersedia saat membuat pembelian.
- **Pengecualian 1:** Data supplier wajib tidak lengkap.
- **Pengecualian 2:** Supplier sudah digunakan pada pembelian dan tidak dapat dihapus.
- **Pascakondisi:** Master supplier tersimpan; tidak ada perubahan stok atau jurnal.

### UC-04 Kelola persediaan — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Pegawai membuka menu persediaan.
- **Prasyarat:** Pegawai telah login dan memiliki hak operasional.
- **Alur utama:** 1) Sistem menampilkan data barang dan stok. 2) Pegawai menambah atau mengubah barang. 3) Sistem memvalidasi nama, satuan, harga, dan stok minimum. 4) Sistem menyimpan data.
- **Alternatif 1:** Pegawai membuka kartu stok untuk menelusuri barang masuk dan keluar.
- **Alternatif 2:** Sistem menampilkan status barang kosong atau stok rendah.
- **Pengecualian 1:** Satuan atau nilai numerik tidak valid.
- **Pengecualian 2:** Satuan tidak dapat diubah karena barang memiliki riwayat transaksi.
- **Pascakondisi:** Master persediaan tersimpan; stok hanya berubah melalui transaksi penerimaan atau penjualan.

### UC-05 Catat penjualan — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Pegawai membuka menu penjualan.
- **Prasyarat:** Pelanggan, barang, dan stok tersedia.
- **Alur utama:** 1) Pegawai memilih pelanggan. 2) Pegawai memilih barang dan jumlah. 3) Sistem menghitung subtotal. 4) Sistem memvalidasi stok. 5) Sistem menyimpan penjualan dan detail dalam satu transaksi. 6) Sistem mengurangi stok jika penjualan berhasil.
- **Alternatif 1:** Pegawai melakukan penjualan tunai.
- **Alternatif 2:** Pegawai menambahkan pelanggan baru sebelum penjualan.
- **Pengecualian 1:** Stok tidak mencukupi; penjualan dibatalkan.
- **Pengecualian 2:** Penyimpanan penjualan atau detail gagal; seluruh transaksi dibatalkan.
- **Pascakondisi:** Penjualan berhasil tersimpan dan stok berkurang; jurnal dibuat jika syarat posting terpenuhi.

### UC-06 Kelola pembayaran — Wajib

- **Aktor:** Customer, Pegawai.
- **Pemicu:** Customer melakukan checkout atau Pegawai menerima pembayaran.
- **Prasyarat:** Penjualan tersedia dan metode pembayaran aktif.
- **Alur utama:** 1) Sistem menentukan metode pembayaran. 2) Customer atau Pegawai memulai pembayaran. 3) Sistem menyimpan referensi dan status pembayaran. 4) Status diperbarui setelah pembayaran terverifikasi.
- **Alternatif 1:** Pembayaran tunai diproses di kasir.
- **Alternatif 2:** Pembayaran transfer atau gateway diteruskan ke UC-17 untuk verifikasi.
- **Pengecualian 1:** Nominal atau status pembayaran tidak cocok.
- **Pengecualian 2:** Penyimpanan pembayaran atau bukti gagal.
- **Pascakondisi:** Status pembayaran diperbarui jika berhasil; tidak ada perubahan stok langsung.

### UC-07 Kelola pengiriman — Pendukung

- **Aktor:** Pegawai.
- **Pemicu:** Pesanan siap dikirim atau siap diambil.
- **Prasyarat:** Penjualan dan status pembayaran memenuhi ketentuan pengiriman.
- **Alur utama:** 1) Pegawai menyiapkan surat jalan. 2) Pegawai memperbarui status pengiriman. 3) Sistem mencatat pesanan selesai.
- **Alternatif 1:** Pesanan diselesaikan sebagai pickup pelanggan.
- **Alternatif 2:** Pegawai mencetak atau melihat surat jalan.
- **Pengecualian 1:** Status pesanan tidak memungkinkan perubahan.
- **Pengecualian 2:** Penyimpanan status gagal; status sebelumnya dipertahankan.
- **Pascakondisi:** Status pengiriman atau selesai tersimpan; tidak ada perubahan stok tambahan.

### UC-08 Catat pembelian — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Pegawai membuat pembelian dari supplier.
- **Prasyarat:** Supplier dan barang tersedia.
- **Alur utama:** 1) Pegawai memilih supplier dan tanggal. 2) Pegawai memilih barang, jumlah, dan harga beli. 3) Sistem menghitung subtotal. 4) Sistem menyimpan pembelian dan detail dalam satu transaksi.
- **Alternatif 1:** Pegawai mengisi detail pembelian dari hasil UC-10 dan UC-11.
- **Alternatif 2:** Pembelian disimpan dengan status Diproses atau menunggu penerimaan.
- **Pengecualian 1:** Supplier, barang, jumlah, atau harga tidak valid.
- **Pengecualian 2:** Penyimpanan header atau detail gagal; seluruh pembelian dibatalkan.
- **Pascakondisi:** Pembelian tersimpan; stok belum bertambah sebelum UC-09.

### UC-09 Terima barang — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Barang pembelian diterima.
- **Prasyarat:** Pembelian dapat diterima dan jumlah datang telah dicatat.
- **Alur utama:** 1) Pegawai memilih pembelian. 2) Pegawai mencatat jumlah diterima. 3) Sistem menyimpan penerimaan. 4) Sistem menambah stok. 5) Sistem memicu jurnal penerimaan jika COA tersedia.
- **Alternatif 1:** Penerimaan sebagian; sisa pesanan tetap dapat diterima.
- **Pengecualian 1:** Jumlah diterima melebihi sisa yang dapat diterima.
- **Pengecualian 2:** Penyimpanan penerimaan atau stok gagal; seluruh perubahan dibatalkan.
- **Pengecualian 3:** Pemetaan COA tidak tersedia; penerimaan dibatalkan agar tidak ada stok tanpa jurnal.
- **Pascakondisi:** Jika berhasil, stok bertambah dan penerimaan diposting; jika gagal, stok dan penerimaan tidak berubah.

### UC-10 Proses OCR nota — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Pegawai memilih unggah nota pada menu pembelian OCR.
- **Prasyarat:** Pegawai login dan gambar nota berformat JPG, JPEG, PNG, atau WEBP maksimal 10 MB.
- **Alur utama:** 1) Pegawai mengunggah nota. 2) Sistem menyimpan file sementara. 3) Sistem mengirim gambar ke Gemini OCR. 4) Sistem memformat hasil. 5) Sistem membuka UC-11 untuk ditinjau.
- **Alternatif 1:** Hasil OCR menjadi prapengisian form pembelian.
- **Pengecualian 1:** API key belum dikonfigurasi atau layanan OCR gagal.
- **Pengecualian 2:** Format atau ukuran file tidak valid.
- **Pengecualian 3:** OCR tidak menemukan data pembelian.
- **Pascakondisi:** Draft OCR tersedia untuk ditinjau; pembelian dan stok belum berubah.

### UC-11 Validasi hasil OCR — Wajib

- **Aktor:** Pegawai.
- **Pemicu:** Hasil OCR terbuka pada form pembelian.
- **Prasyarat:** Draft OCR, supplier, dan persediaan tersedia.
- **Alur utama:** 1) Pegawai memeriksa nama supplier, tanggal, barang, jumlah, satuan, dan harga. 2) Pegawai memperbaiki data bila diperlukan. 3) Sistem memvalidasi dan menyimpan pembelian beserta hasil OCR.
- **Alternatif 1:** Pegawai membatalkan draft dan menghapus file nota.
- **Pengecualian 1:** Data wajib atau satuan tidak valid.
- **Pengecualian 2:** Penyimpanan pembelian atau detail gagal; perubahan dibatalkan.
- **Pascakondisi:** Pembelian tersimpan dengan hasil OCR yang telah divalidasi; stok belum bertambah sebelum penerimaan.

### UC-13 Kelola COA — Wajib

- **Aktor:** Owner, Pegawai.
- **Pemicu:** Pengguna membuka menu COA.
- **Prasyarat:** Pengguna login pada portal yang berhak.
- **Alur utama:** 1) Sistem menampilkan daftar COA. 2) Pengguna menambah atau mengubah akun. 3) Sistem memvalidasi kode dan jenis akun. 4) Sistem menyimpan perubahan.
- **Alternatif 1:** Pengguna mengubah status aktif atau nonaktif COA.
- **Pengecualian 1:** Kode COA duplikat atau data tidak lengkap.
- **Pengecualian 2:** COA digunakan pada integrasi atau jurnal sehingga perubahan dibatasi.
- **Pascakondisi:** Master COA tersimpan; use case ini tidak otomatis membentuk ayat jurnal.

### UC-14 Kelola jurnal umum — Wajib

- **Aktor:** Owner, Pegawai.
- **Pemicu:** Jurnal manual dibuat atau transaksi sumber memerlukan posting.
- **Prasyarat:** COA aktif dan transaksi sumber tersedia.
- **Alur utama:** 1) Pengguna membuat tanggal dan nomor jurnal. 2) Pengguna memilih akun debit dan kredit. 3) Sistem memastikan debit dan kredit seimbang. 4) Sistem menyimpan dan memposting jurnal.
- **Alternatif 1:** Owner mengoreksi atau membalik jurnal sesuai kewenangan.
- **Alternatif 2:** Sistem membuat jurnal otomatis dengan `source_event_key` agar tidak diposting dua kali.
- **Pengecualian 1:** Total debit tidak sama dengan kredit.
- **Pengecualian 2:** COA atau akun integrasi belum dikonfigurasi.
- **Pengecualian 3:** Penyimpanan header atau detail gagal; seluruh jurnal dibatalkan.
- **Pascakondisi:** Jurnal berhasil tersimpan jika seimbang; jika gagal, tidak ada ayat jurnal baru.

### UC-15 Laporan penjualan — Wajib

- **Aktor:** Owner.
- **Pemicu:** Owner membuka laporan penjualan.
- **Prasyarat:** Owner login dan data penjualan tersedia.
- **Alur utama:** 1) Owner memilih rentang tanggal atau filter. 2) Sistem mengambil data. 3) Sistem menampilkan ringkasan dan detail penjualan.
- **Alternatif 1:** Owner menelusuri satu transaksi.
- **Pengecualian 1:** Rentang tanggal tidak valid.
- **Pengecualian 2:** Data laporan gagal dibaca atau ditampilkan.
- **Pascakondisi:** Tidak ada perubahan data, stok, atau jurnal.

### UC-16 Laporan pembelian — Wajib

- **Aktor:** Owner.
- **Pemicu:** Owner membuka laporan pembelian.
- **Prasyarat:** Owner login dan data pembelian tersedia.
- **Alur utama:** 1) Owner memilih rentang tanggal atau filter. 2) Sistem mengambil data pembelian. 3) Sistem menampilkan supplier, status, pegawai, dan total.
- **Alternatif 1:** Owner memfilter berdasarkan supplier atau status.
- **Alternatif 2:** Owner membuka detail atau PO pembelian.
- **Pengecualian 1:** Filter tidak valid.
- **Pengecualian 2:** Data laporan tidak dapat diambil.
- **Pascakondisi:** Tidak ada perubahan data, stok, atau jurnal.

### UC-17 Verifikasi pembayaran — Wajib

- **Aktor:** Owner, Pegawai.
- **Pemicu:** Bukti pembayaran manual dikirim atau pembayaran menunggu verifikasi.
- **Prasyarat:** Bukti dan data pesanan tersedia.
- **Alur utama:** 1) Petugas membuka bukti pembayaran. 2) Petugas mencocokkan nama, nominal, dan referensi. 3) Petugas menyetujui atau menolak. 4) Sistem menyimpan status verifikasi.
- **Alternatif 1:** Bukti dikembalikan untuk verifikasi ulang.
- **Alternatif 2:** Pembayaran pickup diselesaikan setelah disetujui.
- **Pengecualian 1:** Bukti tidak jelas atau nominal tidak cocok.
- **Pengecualian 2:** Penyimpanan status gagal; status dan jurnal tidak berubah.
- **Pascakondisi:** Pembayaran disetujui atau ditolak; ayat jurnal terbentuk hanya jika syarat posting terpenuhi.

### UC-18 Pelacakan pesanan — Pendukung

- **Aktor:** Customer.
- **Pemicu:** Customer membuka status pesanan.
- **Prasyarat:** Referensi pesanan tersedia.
- **Alur utama:** 1) Customer memasukkan atau membuka referensi pesanan. 2) Sistem menampilkan status pembayaran dan pengiriman.
- **Alternatif 1:** Customer melihat riwayat pesanan.
- **Pengecualian 1:** Pesanan tidak ditemukan atau bukan milik Customer.
- **Pascakondisi:** Tidak ada perubahan stok atau transaksi.

### UC-19 Kalkulasi material — Pendukung

- **Aktor:** Customer, Pegawai, Owner.
- **Pemicu:** Pengguna membuka kalkulator material.
- **Prasyarat:** Koefisien material tersedia.
- **Alur utama:** 1) Pengguna memilih jenis material atau perhitungan. 2) Pengguna memasukkan nilai dimensi. 3) Sistem menghitung kebutuhan material. 4) Sistem menampilkan hasil.
- **Alternatif 1:** Owner atau Pegawai mengelola koefisien material.
- **Alternatif 2:** Customer membuat penawaran yang dapat dicetak sebagai PDF.
- **Pengecualian 1:** Input kosong, negatif, atau tidak numerik.
- **Pengecualian 2:** Koefisien belum dikonfigurasi.
- **Pascakondisi:** Hasil ditampilkan; tidak ada perubahan stok atau jurnal.

### UC-20 Kelola akun pegawai — Wajib

- **Aktor:** Owner.
- **Pemicu:** Owner membuka menu pengelolaan akun pegawai.
- **Prasyarat:** Owner login.
- **Alur utama:** 1) Owner melihat daftar pegawai. 2) Owner menambah atau mengubah akun. 3) Sistem memvalidasi username dan password. 4) Sistem menyimpan perubahan.
- **Alternatif 1:** Owner mengubah jabatan atau status akun.
- **Pengecualian 1:** Username duplikat atau data wajib tidak lengkap.
- **Pengecualian 2:** Penyimpanan akun gagal.
- **Pascakondisi:** Akun pegawai tersedia atau diperbarui; tidak ada perubahan transaksi.

### UC-21 Validasi akun — Pendukung

- **Aktor:** Sistem.
- **Pemicu:** Pengguna login atau mengakses fungsi yang memerlukan otorisasi.
- **Prasyarat:** Sesi pengguna tersedia.
- **Alur utama:** 1) Sistem membaca identitas pengguna. 2) Sistem memeriksa guard dan role. 3) Sistem menentukan akses yang diizinkan.
- **Alternatif 1:** Sistem mengizinkan akses sesuai role.
- **Pengecualian 1:** Sesi tidak valid atau role tidak sesuai; akses ditolak.
- **Pascakondisi:** Hak akses diterapkan pada permintaan; tidak ada perubahan transaksi.

## Tugas 4 — Matriks Hak Akses

| Use case | Pegawai | Owner | Customer |
|---|:---:|:---:|:---:|
| UC-01 Login pengguna | ✓ | ✓ |  |
| UC-02 Kelola pelanggan | ✓ |  |  |
| UC-03 Kelola supplier | ✓ |  |  |
| UC-04 Kelola persediaan | ✓ |  |  |
| UC-05 Catat penjualan | ✓ |  |  |
| UC-06 Kelola pembayaran | ✓ |  | ✓ |
| UC-07 Kelola pengiriman | ✓ |  |  |
| UC-08 Catat pembelian | ✓ |  |  |
| UC-09 Terima barang | ✓ |  |  |
| UC-10 Proses OCR nota | ✓ |  |  |
| UC-11 Validasi hasil OCR | ✓ |  |  |
| UC-13 Kelola COA | ✓ | ✓ |  |
| UC-14 Kelola jurnal umum | ✓ | ✓ |  |
| UC-15 Laporan penjualan |  | ✓ |  |
| UC-16 Laporan pembelian |  | ✓ |  |
| UC-17 Verifikasi pembayaran | ✓ | ✓ |  |
| UC-18 Pelacakan pesanan |  |  | ✓ |
| UC-19 Kalkulasi material | ✓ | ✓ | ✓ |
| UC-20 Kelola akun pegawai |  | ✓ |  |
| UC-21 Validasi akun | ✓ | ✓ |  |

### Analisis Pengendalian Internal

1. **Satu peran dapat menjalankan seluruh rangkaian.** Ya, Pegawai dapat login, mencatat pembelian, menerima barang, mencatat penjualan, memverifikasi pembayaran, dan mengelola jurnal. Risiko utamanya adalah konflik tugas karena transaksi, stok, dan pencatatan akuntansi dapat diproses oleh satu akun.

2. **Pengendalian kompensasi.** Gunakan persetujuan Owner atas pembelian dan penerimaan, pembatasan perubahan COA/jurnal setelah posting, persetujuan pihak kedua untuk posting manual dan jurnal pembalik, serta rekonsiliasi berkala stok fisik dan jurnal dengan dokumen sumber. Setiap koreksi perlu mencatat pelaku, waktu, alasan, dan nilai sebelum/sesudah. Transaksi database dan `source_event_key` mengurangi kesalahan teknis, sedangkan pemisahan tugas dan pemeriksaan independen menutup risiko otorisasi.
