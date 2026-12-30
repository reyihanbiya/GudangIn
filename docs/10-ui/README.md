# Paket Riset dan Sistem Desain GudangIn

Dokumen ini menjadi bukti tugas UI/UX 1–10. Status “belum tersedia/terlaksana” dipakai jujur bila wawancara, pengamatan, pengukuran fisik, atau berita acara belum diberikan oleh klien. Bukti yang berasal dari PRD diberi kode **KF/AB/AK/UC** sebagaimana ditetapkan pada PRD dan dokumen use case.

## 1. Persona

### Persona pengguna harian — Raka, Pegawai Gudang dan Kasir

| Kartu persona | Penanda asal |
|---|---|
| Nama: Raka (nama sintetis) | Nama dikarang; peran berasal dari **AB-01** |
| Foto: avatar inisial “R” | Dikaryakan; bukan foto orang nyata |
| Peran: Pegawai kasir/gudang yang mencatat penjualan, pembelian, dan persediaan | **AB-01; KF-02; KF-03; KF-04; KF-05; UC-02/03/05/06/07** |
| Tujuan: menyelesaikan penjualan dengan cepat, menjaga stok benar, dan mendokumentasikan penerimaan barang | **KF-03; KF-04; KF-05; AK-03** |
| Hambatan utama yang harus dirancang: keterlambatan akibat pencarian, verifikasi jumlah, stok tidak cukup, atau hasil input gagal diverifikasi | **AK-02; AK-03; UC-03 pengecualian 1–2** |
| Kemampuan teknis: menengah | **ANALISIS_USE_CASE_GUDANGIN.md — tabel aktor Pegawai** |
| Perangkat kerja: laptop/desktop sebagai basis utama; antarmuka harus tetap dapat digunakan pada layar lebih kecil | **PRD 8.4 Compatibility** |
| Lama pemakaian: hipotesis desain harian, belum ada durasi hasil wawancara/pengamatan | **Belum tersedia — validasi lapangan wajib** |
| Lingkungan kerja: kasir/gudang; pencahayaan, posisi duduk, dan jaringan lokasi belum diukur | **Belum tersedia — lihat bagan lingkungan** |
| Pola kerja: sering melakukan banyak tugas operasional dengan kemungkinan input melalui tabel dan formulir | **PRD 4.3–4.6; UC-02/03/06/07** |

### Persona pembaca laporan — Bu Sari, Owner

| Kartu persona | Penanda asal |
|---|---|
| Nama: Sari (nama sintetis) | Nama dikarang; peran berasal dari **AB-02** |
| Foto: avatar inisial “S” | Dikaryakan; bukan foto orang nyata |
| Peran: pemilik toko yang memantau laporan penjualan/pembelian dan menggunakan akses khusus | **AB-02; KF-08; UC-09/10** |
| Tujuan: memahami hasil transaksi, membandingkan periode, dan mendeteksi masalah operasional | **KF-08; PRD 3.7 dan 4.7** |
| Hambatan utama yang harus dirancang: laporan harus mudah difilter, dibaca sebagai angka, dan tidak memerlukan navigasi operasional | **PRD 5.5; UC-09/10** |
| Kemampuan teknis: menengah | **ANALISIS_USE_CASE_GUDANGIN.md — tabel aktor Owner** |
| Perangkat kerja: laptop/tablet sebagai basis pembaca laporan; desktop atau layar lebih kecil tetap kompatibel | **Keputusan rancangan — harus divalidasi; PRD 8.4** |
| Lama pemakaian: hipotesis intermiten harian atau berkala, belum ada durasi hasil wawancara/pengamatan | **Belum tersedia — validasi lapangan wajib** |
| Lingkungan kerja: kantor/kamar belakang toko; pencahayaan, posisi duduk, jaringan, dan resolusi belum diukur | **Belum tersedia — lihat bagan lingkungan** |
| Pola kerja: login khusus, memilih rentang/filter, melihat ringkasan dan detail laporan | **UC-09/10; PRD 4.7** |

**Perbedaan tegas antarpersona**

- **Perangkat:** Raka ditargetkan desktop/laptop kasir dan dapat memakai layar kecil; Sari ditargetkan laptop/tablet untuk pembacaan berkala. Perangkat aktual belum dibuktikan dengan pengukuran lapangan.
- **Durasi:** Raka memakai sistem secara terus-menerus saat operasional; Sari memakai sistem secara intermiten untuk tinjauan. Durasi aktual belum diwawancarai.
- **Kemampuan teknis:** sama-sama menengah menurut analisis use case, tetapi tingkat detail tugas berbeda; Raka membutuhkan efisiensi input dan verifikasi, sedangkan Sari membutuhkan pemahaman ringkasan dan filter.
- **Hak akses:** Raka berhubungan dengan Pegawai dan use case operasional; Sari berhubungan dengan Owner dan use case laporan, jurnal, serta pembatasan akun.

**Hubungan dengan aktor use case**

- Raka adalah representasi sintetis aktor **Pegawai (AB-01)** pada UC-01, UC-02, UC-03, UC-04, UC-05, UC-06, UC-07, UC-08, dan UC-11. Ia berbeda dari “kasir” atau “petugas gudang” sebagai peran terpisah karena use case saat ini tidak memodelkannya sebagai aktor tersendiri.
- Sari adalah representasi sintetis aktor **Owner (AB-02)** pada UC-01, UC-08, UC-09, UC-10, dan UC-11. Ia tidak menjalankan pencatatan operasional harian sebagai tujuan utama.

## 2. Peta Empati dan Peta Perjalanan

### Tugas paling sering: mencatat satu transaksi penjualan

#### Kutipan dari wawancara

Belum tersedia. Tidak ada catatan wawancara atau kutipan yang diserahkan untuk tugas ini.

#### Pengamatan langsung

Belum tersedia. Tidak ada pengamatan lapangan yang disertai nomor catatan atau tanggal.

#### Simpulan penyusun — ditandai jelas

- **[SIMPULAN]** Pegawai perlu memilih pelanggan dan barang, memasukkan jumlah, memverifikasi stok, lalu menyelesaikan pembayaran.
- **[SIMPULAN]** Tabel baris dan total dapat mengurangi kesalahan hitung manual.
- **[SIMPULAN]** Pesan stok tidak mencukupi harus menjelaskan jumlah tersedia dan tindakan berikutnya.
- **[SIMPULAN]** Alur harus menjaga pembatalan atomik jika penyimpanan atau jurnal gagal.

Simpulan ini berasal dari **UC-03, PRD 4.4, AK-02, AK-03, dan AK-05**, bukan klaim hasil wawancara.

### Peta empati

| SAYS — perlu bukti langsung | THINKS — simpulan |
|---|---|
| “Belum tersedia — kutipan wawancara tidak diberikan.” | **[SIMPULAN]** “Saya harus yakin barang dan jumlahnya cocok sebelum pembayaran.” |

| DOES — pengamatan langsung | FEELS — simpulan |
|---|---|
| “Belum tersedia — pengamatan langsung tidak diberikan.” | **[SIMPULAN]** Tertahan saat stok atau stok minimum tidak jelas; tenang saat total dan stok diperbarui seketika. |

| PAINS — simpulan | GAINS — simpulan |
|---|---|
| **[SIMPULAN]** Input jumlah berulang, stok tidak cukup, dan kegagalan penyimpanan dapat menimbulkan transaksi ganda atau salah. | **[SIMPULAN]** Sistem menyimpan transaksi hanya sekali, menambah total dengan benar, dan memperbarui stok tanpa perhitungan manual. |

### Peta perjalanan

| Tahap | Tindakan pengguna | Lancar/tertahan | Bukti/asalan |
|---|---|---|---|
| 1. Masuk kasir | Membuka menu penjualan dan halaman kasir | Lancar | UC-03 |
| 2. Pilih pelanggan | Pilih pelanggan lama atau isi pelanggan baru | Tertahan jika pelanggan baru harus memasukkan beberapa data | UC-03 alternatif 1; PRD 4.4 |
| 3. Cari dan pilih barang | Cari nama/kode, pilih kategori, tambah produk | Tertahan jika daftar besar atau nama/kode sulit dikenali | PRD 5.5, kompatibilitas; data pengamatan lapangan belum tersedia |
| 4. Masukkan jumlah | Atur kuantitas pada setiap baris | Tertahan jika satuan pecahan/angka terlalu banyak jenis | KF-03; MasterDataTest mendukung stok pecahan |
| 5. Verifikasi stok dan total | Sistem memeriksa stok dan menghitung subtotal/total | Lancar jika respons cepat dan jelas | PRD 3.4; UC-03 |
| 6. Pilih pembayaran/pengiriman | Pilih cash/QRIS dan status kirim | Tertahan jika bukti atau alamat belum lengkap | UC-04; UC-05 |
| 7. Simpan | Kirim transaksi dan tunggu konfirmasi | Tertahan jika stok berubah atau penyimpanan gagal | UC-03 pengecualian 2; AK-05 |
| 8. Konfirmasi | Terima status berhasil dan lihat transaksi | Lancar bila pesan ringkas dan dapat ditelusuri | PRD 4.4 |

### Titik nyeri dan keputusan rancangan

| Titik nyeri | Bukti/asalan | Keputusan rancangan |
|---|---|---|
| P1. Jumlah melebihi stok | UC-03 pengecualian 1; AK-03 | Cegah penyimpanan; tampilkan stok tersedia, jumlah yang diminta, dan tombol “Kurangi jumlah” atau “Catat pembelian”. |
| P2. Pelanggan baru harus mengisi nama/telepon/alamat | UC-03 alternatif 1; PRD 4.4 | Kelompokkan field pelanggan dalam satu panel, tandai field alamat wajib hanya untuk pengiriman, dan gunakan validasi `+628/08` dari implementasi kasir. |
| P3. Daftar barang sulit dipindai | Hipotesis penyusun; belum ada pengamatan lapangan | Cari nama/kode, filter kategori, dan kartu barang menampilkan kode, satuan, harga, stok. |
| P4. Hasil penyimpanan gagal muncul terlalu generik | UC-03 pengecualian 2; AK-05 | Pesan menyebut penyebab dan cara memperbaiki; jangan menyatakan transaksi berhasil bila transaksi dibatalkan. |
| P5. Total tidak terlihat jelas saat scroll | Hipotesis penyusun; belum ada pengamatan lapangan | Pertahankan ringkasan total di sisi keranjang dan gunakan CTA tetap pada pembaruan jumlah. |

P5 ditunda sebagai keputusan desain: mockup saat ini sudah menempatkan total di panel keranjang, tetapi perlu pengukuran device lapangan dan uji kegunaan sebelum membuat sticky footer menjadi standar global.

P3 adalah titik nyeri hipotesis, tidak ditunda karena dipenuhi pencarian, kategori, dan kartu barang yang sudah tersedia pada implementasi kasir.

## 3. Catatan Lingkungan Pemakaian

| Aspek | Temuan saat ini | Status sumber | Implikasi rancangan |
|---|---|---|---|
| Jenis dan ukuran layar klien | Desktop/laptop diprioritaskan; layar lebih kecil didukung. Ukuran aktual belum diukur. | PRD 8.4; pengukuran lapangan belum tersedia | Gunakan layout responsif, tabel dapat discroll, dan titik sentuh minimum. |
| Resolusi | Belum tersedia | Pengukuran lapangan wajib | Target awal 1366×768 untuk desktop kasir dan 360×800 untuk perangkat kecil; jangan diperlakukan sebagai temuan klien. |
| Pencahayaan ruangan | Belum tersedia | Pengamatan lapangan wajib | Kontras teks kuat, hindari hanya warna untuk status, hindari latar sangat tipis. |
| Posisi kerja | Belum tersedia | Pengamatan lapangan wajib | Tindakan utama dekat kartu/keranjang, target sentuh cukup besar, form tidak sempit. |
| Perangkat masukan | Keyboard dan mouse diasumsikan untuk desktop; touchscreen belum dibuktikan | Implementasi web; pengamatan lapangan belum tersedia | Dukungan input mouse/keyboard, tinggi target 40 px, shortcut pencarian opsional. |
| Kualitas jaringan | Belum tersedia | Pengukuran lokasi wajib | Optimalkan respons, tampilkan status proses, cegah duplikasi submit, dan jangan menyimpan pembayaran sebagai sukses sebelum server mengonfirmasi. |
| Foto lokasi | Belum tersedia/diizinkan | Bukti belum tersedia | Lampirkan foto setelah izin tertulis klien dan tutupi identitas serta informasi sensitif. |

## 4. Moodboard

Kanva visual dapat dibuka langsung di [moodboard.html](moodboard.html). Kanvas memuat logo GudangIn, palet utama, 12 kartu referensi antarmuka, empat contoh yang tidak dikehendaki, dan empat sumbu kata sifat.

### Keempat bagian visual

1. **Arah utama:** sederhana, hangat, profesional, operasional, dan tidak dekoratif.
2. **Referensi antarmuka:**

| # | Referensi | Jenis | Sumber | Alasan relevansi |
|---|---|---|---|---|
| 1 | Shopify POS | POS/retail | https://www.shopify.com/pos | Produk, keranjang, dan transaksi kasir |
| 2 | Square Point of Sale | POS/retail | https://squareup.com/us/en/point-of-sale | Pemilihan barang dan pembayaran |
| 3 | SAP Fiori | Pustaka aplikasi bisnis | https://experience.sap.com/fiori-design/ | Tabel, status, dan pola enterprise |
| 4 | Oracle Redwood | Pustaka aplikasi bisnis | https://www.oracle.com/application-development/redwood/ | Hierarki, kartu, dan formulir |
| 5 | Microsoft Fluent 2 | Pustaka desain | https://fluent2.microsoft.design/ | Fokus, feedback, dan komponen |
| 6 | Material Design 3 | Pustaka desain | https://m3.material.io/ | States, elevation, dan touch target |
| 7 | Stripe Dashboard | Dashboard bisnis | https://dashboard.stripe.com/ | Tabel laporan dan filter |
| 8 | QuickBooks | Perangkat akuntansi | https://quickbooks.intuit.com/ | Laporan keuangan dan periode |
| 9 | Xero | Perangkat akuntansi | https://www.xero.com/ | Ringkasan angka dan navigasi |
| 10 | Odoo | ERP/POS | https://www.odoo.com/ | Persediaan, pembelian, penjualan |
| 11 | Shopee Seller Center | Aplikasi dagang | https://seller.shopee.co.id/ | Daftar pesanan dan status pengiriman |
| 12 | GNUCash | Aplikasi akuntansi | https://gnucash.org/ | Keterbacaan angka dan jurnal |

Tiga dari 12 atau lebih dapat dipakai sebagai acuan tanpa menyalin merek.

3. **Tidak dikehendaki:**

| Contoh | Alasan |
|---|---|
| Gradien warna ungu/neon pada dashboard POS | Menyalahi identitas cokelat-krem dan mengurangi ketenangan operasional |
| Efek glassmorphism dan bayangan berlebihan | Membuat hierarki kabur pada meja kasir dan layar kaca |
| Ilustrasi besar sebagai pengganti data/instruksi | Mengurangi kepadatan informasi, memperlambat pencarian, dan memakan ruang layar |
| Typografi dekoratif/script pada tabel | Sulit dibaca dan berisiko salah membaca angka |

4. **Nada dan aksen:** hangat, ringkas, seimbang, tegas pada CTA.

### Empat sumbu kata sifat

| Sumbu berpasangan | Posisi | Alasan posisi | Akibat pada rancangan |
|---|---|---|---|
| Hangat ↔ Teknokratik | 2/3 hangat | PRD menetapkan Warm Sand | Cokelat-krem sebagai identitas; bentuk tetap tegas dan tidak berornamen |
| Padat ↔ Lapang | 2/3 padat | Kasir perlu banyak informasi tanpa merasa penuh | Tabel ringkas, jarak 12–16 px, total tetap terlihat |
| Serius ↔ Ramah | 3/4 serius | Transaksi dan stok berisiko kesalahan | Bahasa langsung, pesan penyebab/perbaikan, konfirmasi berhasil |
| Dekoratif ↔ Fungsional | 4/5 fungsional | Operasional lebih penting daripada ilustrasi | Ikon 24 px, label teks, warna semantik sebagai sinyal tambahan |

### Berita acara moodboard

**Status:** belum ditandatangani klien karena notulen, identitas peserta, tanggal, dan pilihan formal belum tersedia.

Template yang wajib diisi klien:

| Waktu | Peserta | Pilihan | Alasan |
|---|---|---|---|
| Belum tersedia | Belum tersedia | Arah hangat, padat, serius, fungsional | Menunggu persetujuan klien |

Rancangan akan dianggap diterima setelah klien mencatat pilihan referensi dan menandatangani BAP.

## 5. Penentuan Warna

### Asal warna utama

- Bahan identitas: `public/images/gudangin-logo.png`.
- Pengukuran menggunakan sampling piksel: dominan **#764A2D** pada logo.
- PRD menetapkan warna utama **#764C2D**; kami memilih **#764C2D** sebagai token resmi untuk keselarasan desain/PRD, sedangkan warna hasil sampling ditulis sebagai bukti identitas.
- Skema: analogus hangat karena PRD sudah mengunci cokelat dan krem.

### Palet

| Token | Nama peran | Kode |
|---|---|---|
| `--color-brand-50` | brand/subtle-background | #FAF7F4 |
| `--color-brand-100` | brand/tint | #F3EBE4 |
| `--color-brand-200` | brand/border-soft | #E7D5C6 |
| `--color-brand-300` | brand/accent-light | #D2B39B |
| `--color-brand-400` | brand/accent-medium | #B58B6B |
| `--color-brand-500` | brand/primary | #764C2D |
| `--color-brand-600` | brand/primary-hover | #684227 |
| `--color-brand-700` | brand/pressed | #593720 |
| `--color-brand-800` | brand/strong | #492C1A |
| `--color-brand-900` | brand/ink | #382214 |
| `--color-neutral-50` | surface/canvas | #FFFEFA |
| `--color-neutral-100` | surface/page | #F6F0EB |
| `--color-neutral-200` | surface/cream | #EFE1D6 |
| `--color-neutral-300` | border/control | #DED2C8 |
| `--color-neutral-400` | border/strong | #BAA99C |
| `--color-neutral-500` | text/muted | #82766B |
| `--color-neutral-600` | text/secondary | #66574B |
| `--color-neutral-700` | text/strong-secondary | #514337 |
| `--color-neutral-800` | text/primary | #302820 |
| `--color-neutral-900` | text/max | #211A15 |

| Token | Nama peran | Kode |
|---|---|---|
| `--color-semantic-success` | feedback/success-text | #286344 |
| `--color-semantic-success-bg` | feedback/success-background | #E8F4EC |
| `--color-semantic-warning` | feedback/warning-text | #9A5A12 |
| `--color-semantic-warning-bg` | feedback/warning-background | #FFF2D9 |
| `--color-semantic-danger` | feedback/danger-text | #9C342B |
| `--color-semantic-danger-bg` | feedback/danger-background | #FFF0ED |
| `--color-semantic-info` | feedback/info-text | #315F85 |
| `--color-semantic-info-bg` | feedback/info-background | #EAF3FA |

### Tabel pemeriksaan kontras

| Teks | Latar | Rasio | Ketentuan | Status |
|---|---|---|---|---|
| #302820 | #FFFFFF | 14.48:1 | Normal ≥4.5:1; besar ≥3:1 | Lolos AAA |
| #66574B | #F6F0EB | 6.13:1 | Normal ≥4.5:1 | Lolos AA |
| #764C2D | #FFFFFF | 7.39:1 | Normal ≥4.5:1 | Lolos AAA |
| #FFFFFF | #764C2D | 7.39:1 | Normal ≥4.5:1 | Lolos AAA |
| #9C342B | #FFF0ED | 6.44:1 | Normal ≥4.5:1 | Lolos AA |
| #286344 | #E8F4EC | 6.28:1 | Normal ≥4.5:1 | Lolos AA |
| #9A5A12 | #FFF2D9 | 4.93:1 | Normal ≥4.5:1 | Lolos AA |

### Perhitungan manual dua pasangan

Rumus: `L = 0.2126R + 0.7152G + 0.0722B`, kanal sRGB dinormalisasi `c/255` dan `c <= 0.04045 ? c/12.92 : ((c+0.055)/1.055)^2.4`. Rasio `=(lighter+0.05)/(darker+0.05)`.

**A. #302820 pada #FFFFFF**

- #302820: R=48/255=.188235, G=40/255=.156863, B=32/255=.125490.
- Linear dengan rumus: R≈.029556, G≈.021220, B≈.014444.
- `L_text≈0.2126×.029556 + 0.7152×.021220 + 0.0722×.014444≈0.02250`.
- #FFFFFF: linear=1.000000.
- Rasio `=(1.00000+0.05)/(0.02250+0.05)=14.48:1`.

**B. #66574B pada #F6F0EB**

- #66574B: R=102/255=.400000; G=87/255=.341176; B=75/255=.294118.
- Linear: R≈.133218, G≈.095307, B≈.072272; `L_text≈0.10149`.
- #F6F0EB: R=246/255=.964706; G=240/255=.941176; B=235/255=.921569.
- Linear: R≈.921570, G≈.871367, B≈.834409; `L_latar≈0.87911`.
- Rasio `=(0.87911+0.05)/(0.10149+0.05)=6.13:1`.

### Kaidah 60–30–10

Pada mockup Kasir, `mockups.html` menandai:

- 60%: latar krem/netral (`--color-neutral-100`, kartu putih dan area halaman).
- 30%: panel produk/keranjang dan elemen cokelat-brand.
- 10%: status semantik hijau/kuning serta aksi penting.

## 6. Penentuan Huruf

### Kandidat

| Kandidat | Kriteria: keterbacaan 13 px | Angka tabular | Kualitas 0O/1lI | Hasil |
|---|---|---|---|---|
| Inter | Tinggi x dan bentuk terbuka baik | Mendukung `tnum` | 0, O dan 1, l, I relatif jelas | Terpilih |
| Noto Sans | Stabil lintas bahasa | Mendukung tabular | 0 dan O cukup jelas | Cadangan |
| IBM Plex Sans | Karakter teknis tegas | Mendukung tabular | 1/l/I dapat dibedakan | Alternatif UI teknis |

Tangkapan layar hasil uji disediakan pada `font-candidates.html`, tetapi tangkapan layar asli dari browser harus diambil dan disimpan sebagai bukti pascapemasangan font.

**Keputusan:** Inter. Alasan: sudah ditetapkan oleh PRD 5.3, diterapkan pada implementasi saat ini, memiliki bentuk angka dan karakter 0/1 yang stabil untuk kasir dan tabel.

| Peran | Ukuran | Tebal | Tinggi baris |
|---|---:|---:|---:|
| Caption | 11 px | 500/600 | 16 px |
| Body small | 13 px | 400/500 | 20 px |
| Body | 14 px | 400/600 | 21 px |
| Heading small | 16 px | 700 | 24 px |
| Heading medium | 20 px | 700 | 28 px |
| Heading large | 24 px | 700 | 32 px |
| Display | 38 px | 700 | 41 px |

Nama: Inter. Versi rujukan: 4.1. Tautan: https://fonts.google.com/specimen/Inter. Lisensi: SIL Open Font License 1.1.

## 7. Penentuan Ikon

- Set: Lucide Icons.
- Versi rujukan: 0.468.0; lakukan lock version pada paket produksi.
- Tautan: https://lucide.dev/
- Lisensi: ISC untuk kode, ikon dapat digunakan sesuai lisensi set.
- Alasan: stroke 1.8–2 px konsisten, kanvas 24×24, lengkap untuk aksi kasir, gudang, laporan, dan status.

### Lembar ikon yang dipakai

| Ikon | Nama | Kanvas/tebal | Pemakaian |
|---|---|---|---|
| + | Plus | 24×24 / 2 px | Tambah barang |
| − | Minus | 24×24 / 2 px | Kurangi jumlah |
| × | X | 24×24 / 2 px | Tutup/hapus |
| ⌕ | Search | 24×24 / 2 px | Cari |
| ≡ | ListFilter | 24×24 / 2 px | Penyaringan |
| ‹/› | ChevronLeft/Right | 24×24 / 2 px | Paginasi |
| ⏷ | ChevronDown | 24×24 / 2 px | Select/dropdown |
| ✓ | Check | 24×24 / 2 px | Berhasil |
| ! | CircleAlert | 24×24 / 2 px | Peringatan |
| ! | CircleX | 24×24 / 2 px | Kesalahan |
| 🖨 | Printer | 24×24 / 2 px | Cetak |
| ✎ | Pencil | 24×24 / 2 px | Ubah |
| 🗑 | Trash2 | 24×24 / 2 px | Hapus |
| ↗ | ExternalLink | 24×24 / 2 px | Buka tautan |
| ⇩ | Download | 24×24 / 2 px | Ekspor |
| 📦 | Package | 24×24 / 2 px | Persediaan |
| 🧾 | ReceiptText | 24×24 / 2 px | Penjualan/pembelian |
| 📊 | ChartColumn | 24×24 / 2 px | Laporan |
| ↩ | LogOut | 24×24 / 2 px | Keluar |

Seluruh ikon ditempatkan pada kanvas 24 px, stroke 1.8–2 px, dan tidak boleh memakai emoji sebagai ikon aksi baku. Emoji pada prototipe lama dibatasi pesan kosong atau dekorasi, bukan kontrol.

### Pemetaan tindakan

| Tindakan | Ikon | Label wajib? | Status |
|---|---|---|---|
| Tambah barang | Plus | Ya pada aksi primer atau teks padat; tidak wajib pada tombol FAB ber-ARIA-label | Baku |
| Kurangi jumlah | Minus | Ya | Baku |
| Tutup modal | X | Tidak untuk close icon, tetapi wajib `aria-label` | Baku |
| Cari | Search | Ya pada field karena label eksplisit | Baku |
| Filter | ListFilter | Ya | Baku |
| Paginasi sebelumnya/selanjutnya | ChevronLeft/Right | Ya pada layar sempit atau tooltips | Baku |
| Ekspor/cetak | Download/Printer | Ya | Baku |
| Ubah | Pencil | Ya pada tabel; di toolbar ikon+teks | Baku |
| Hapus | Trash2 | Ya pada aksi berisiko; konfirmasi wajib | Baku |
| Selesaikan pembayaran | ReceiptText/Check | Ya | Baku |
| Keluar | LogOut | Ya | Baku |
| Hitung dari proyek | Calculator | Ya | Ikon baku Lucide tersedia |
| Verifikasi OCR | ScanText | Ya | Ikon baku Lucide tersedia |
| Tampilkan status pengiriman | Truck | Ya | Ikon baku Lucide tersedia |
| Masuk ke menu jurnal | BookOpenText | Ya | Ikon baku Lucide tersedia |
| Tindakan khusus tidak ada di set | Tidak ada | Ya dan wajib teks | Label seperti “Posting jurnal”, “Terima barang”, “Batal transaksi” |

## 8. Token dan Pustaka Komponen

Token lengkap ada di `tokens.css`. Daftar komponen dan keadaan:

| Komponen | Keadaan | Keterangan token | Saat dipakai |
|---|---|---|---|
| Tombol primer | default, hover, pressed, disabled, loading | brand 500/600/700, neutral 400, radius md, shadow float | Aksi utama satu di panel |
| Tombol sekunder | default, hover, pressed, disabled | white, border control, brand 500, radius md | Aksi alternatif |
| Tombol bahaya | default, hover, disabled | danger, danger-bg, radius md | Hapus/batal berisiko |
| Field teks | default, hover, focus, filled, disabled, error | neutral 50/800, border control/focus, focus ring | Semua form |
| Textarea | default, focus, error, disabled | sama field teks; radius md | Alamat/keterangan |
| Select | closed, open, selected, disabled, error | border control/focus; brand subtle | Pelanggan/metode/status |
| Checkbox | unchecked, checked, indeterminate, disabled, error | brand 500, success/danger | Persetujuan/filter |
| Radio | unchecked, checked, disabled, error | brand 500, border strong | Metode pembayaran |
| Tabel | header, row, hover, selected, loading, empty | neutral 100/200, brand subtle, radius lg | Data operasional dan laporan |
| Baris tabel | normal, hover, selected, error | border subtle, brand 50, danger bg | Detail penjualan/pembelian |
| Kartu barang | default, hover, selected, stok habis, disabled | surface white, shadow card, success/warning/danger | Pemilihan barang kasir |
| Kartu ringkas | default, hover, selected | border subtle, surface white | Ringkasan persediaan/laporan |
| Navigasi/sidebar | default, active, collapsed, hover | brand 500/900, neutral 100 | Seluruh halaman berlogin |
| Breadcrumb | default, active, hover | neutral 600/800 | Navigasi dalam halaman kompleks |
| Tabs | default, active, disabled | brand 500, brand 100 | Pembagian grup laporan/data |
| Filter/search | empty, filled, loading, no-result | neutral 300, brand 500, danger | Daftar dan tabel |
| Paginasi | available, active, disabled | brand 500, neutral 300 | Laporan/daftar |
| Modal | closed, opening, open, confirming, error | shadow modal, radius xl | OCR, kalkulator, konfirmasi hapus |
| Drawer | closed, open | shadow float/modal | Detail atau filter pada layar kecil |
| Notice success | default, closeable | success text/bg | Penyimpanan berhasil |
| Notice warning | default, closeable | warning text/bg | Stok menipis/sisa konfirmasi |
| Notice error | default, closeable | danger text/bg | Validasi atau kegagalan penyimpanan |
| Toast | enter, visible, dismissed | shadow float, semantic surface | Konfirmasi singkat |
| Badge status | success/warning/danger/info | semantic colors | Status stok, pembayaran, pengiriman |
| Skeleton | idle, animating | neutral 200/300 | Loading tabel/kartu |
| Empty state | no-data, no-result, no-permission | neutral 100, brand 500 | Daftar kosong/pencarian nihil |
| Error state | field-error, page-error, transaction-error | danger text/bg | Penyebab dan cara perbaikan |
| Tooltip | default, hover/focus | neutral 900, neutral 50 | Ikon tanpa label teks |
| Progress/stepper | pending, active, complete, error | brand 500, semantic | Pembelian/penerimaan/OCR |
| Dropdown menu | closed, open, focus, disabled | surface white, shadow float | Aksi baris dan profil |
| Divider | default | border subtle | Pemisah panel/section |
| Pagination summary | default | neutral 600 | “Menampilkan 1–10 dari 42” |

State wajib dilengkapi pada implementasi Storybook/Figma; tanpa state, komponen belum dinyatakan siap.

## 10. Mockup layar utama

Mockup interaktif statis tersedia di `mockups.html` dan memakai `tokens.css`. Lima layar tercakup:

1. pencatatan penjualan dengan tabel baris;
2. daftar persediaan dengan penyaringan dan paginasi;
3. laporan penjualan dengan ringkasan angka;
4. keadaan kosong;
5. keadaan salah yang menyebut penyebab dan cara memperbaiki.

## Pemetaan input OCR dan pembaruan stok

Contoh data valid/tidak valid untuk setiap field pada tinjau OCR dan konfirmasi penerimaan tersedia di [mapping-input-ocr-stok.md](mapping-input-ocr-stok.md). Pemetaan membedakan pencatatan hasil OCR dari penerimaan terkonfirmasi karena OCR sendiri tidak menambah stok.
