# Mapping Input Data Valid dan Tidak Valid pada Proses OCR dan Memperbarui Stok

## Alur yang dipetakan

Proses pada aplikasi terdiri dari dua tahap. Pertama, Pegawai mengunggah nota, memeriksa hasil OCR, lalu menyimpan data pembelian dengan status **Diproses**. Tahap ini **belum menambah stok**. Kedua, setelah barang benar-benar datang, Pegawai membuka aksi **Terima**, mengisi kolom **Datang**, lalu memilih **Konfirmasi terima**. Stok bertambah sejumlah barang yang dikonfirmasi dalam penerimaan.

## A. Pemetaan data pada tinjau OCR dan pencatatan pembelian

Nama kolom mengikuti label/field pada layar **Baca nota pembelian** dan form tinjau pembelian.

| Foto atau scan nota | Supplier | Tanggal | Hasil OCR nota | Barang | Jumlah barang | Harga beli satuan | Satuan | Result |
|---|---|---|---|---|---:|---:|---|---|
| JPG, jelas, ukuran 2 MB | Supplier terdaftar: CV Sumber Bangunan | 25/12/2026 | Terbaca; nama barang dan angka dicocokkan dengan nota | Semen 40 kg (dipilih dari daftar persediaan) | 10 | Rp60.000 | sak | **Valid** |
| PDF atau file selain JPG/JPEG/PNG/WEBP | CV Sumber Bangunan | 25/12/2026 | Teks ada | Semen 40 kg | 10 | Rp60.000 | sak | **Tidak Valid** — tipe berkas tidak diterima |
| PNG 11 MB | CV Sumber Bangunan | 25/12/2026 | Teks ada | Semen 40 kg | 10 | Rp60.000 | sak | **Tidak Valid** — ukuran melebihi 10 MB |
| JPG jelas | Supplier tidak dipilih | 25/12/2026 | Teks menyebut supplier | Semen 40 kg | 10 | Rp60.000 | sak | **Tidak Valid** — field Supplier wajib dipilih dari data terdaftar |
| JPG jelas | CV Sumber Bangunan | Tanggal tidak valid/kosong | Teks tanggal tidak terbaca | Semen 40 kg | 10 | Rp60.000 | sak | **Tidak Valid** — tanggal wajib berupa tanggal valid; koreksi manual sebelum simpan |
| JPG buram | CV Sumber Bangunan | 25/12/2026 | Nama/kuantitas/harga salah terbaca dan belum dikoreksi | Semen 40 kg | 100 (padahal nota 10) | Rp6.000 (padahal Rp60.000) | sak | **Tidak Valid** — hasil OCR harus dicocokkan dan dikoreksi sebelum disimpan |
| JPG jelas | CV Sumber Bangunan | 25/12/2026 | Teks ada | Tidak dipilih | 10 | Rp60.000 | sak | **Tidak Valid** — pilih Barang yang terdaftar |
| JPG jelas | CV Sumber Bangunan | 25/12/2026 | Teks ada | Semen 40 kg | 0 | Rp60.000 | sak | **Tidak Valid** — jumlah pembelian minimum 0,001 |
| JPG jelas | CV Sumber Bangunan | 25/12/2026 | Teks ada | Semen 40 kg | 10 | 0 | sak | **Tidak Valid** — harga beli satuan minimum Rp0,01 |
| JPG jelas | CV Sumber Bangunan | 25/12/2026 | Nota tidak terbaca/teks kosong | Semen 40 kg | 10 | Rp60.000 | sak | **Tidak Valid** — hasil OCR wajib tersedia; unggah ulang nota yang jelas atau koreksi hasil OCR |

### Aturan validasi tahap OCR

- Berkas wajib berupa gambar JPG/JPEG, PNG, atau WEBP dan maksimal 10 MB.
- Hasil OCR bersifat **prefill/bahan bantu**, bukan data final. Pegawai perlu memeriksa teks dan mengisi/mencocokkan field pembelian.
- Supplier harus dipilih dari data supplier yang tersedia; tanggal harus valid.
- Minimal satu baris barang harus lengkap: **Barang**, **Jumlah barang**, dan **Harga beli satuan**.
- Jumlah harus numerik, maksimal tiga angka desimal, sekurang-kurangnya 0,001; harga harus numerik dan sekurang-kurangnya 0,01.
- Satuan boleh kosong; saat disimpan sistem menggunakan satuan barang dari persediaan.
- Pembelian yang tersimpan dari OCR berstatus **Diproses**. Stok **tidak berubah** sampai penerimaan dikonfirmasi.

## B. Pemetaan data pada konfirmasi penerimaan dan pembaruan stok

Nama kolom mengikuti tabel dialog **Terima pembelian**. Supplier dan tanggal pembelian tampil pada bagian kepala dialog, sedangkan **Catatan penerimaan** ada di bawah tabel.

| Barang | Dipesan | Sudah | Datang | Sisa (setelah jumlah Datang) | Catatan penerimaan | Result |
|---|---:|---:|---:|---:|---|---|
| Semen 40 kg (sak) | 10 | 2 | 8 | Lengkap (sisa 0) | Semua sisa pesanan diterima | **Valid** — penerimaan lengkap; stok bertambah 8 sak |
| Semen 40 kg (sak) | 10 | 2 | 3 | Backorder 5 | Sisa 5 sak menyusul | **Valid** — penerimaan parsial; stok bertambah 3 sak dan sisa 5 tetap backorder |
| Semen 40 kg (sak) | 10 | 2 | 9 | Melebihi sisa | Semua barang datang | **Tidak Valid** — jumlah Datang melebihi sisa pesanan 8; tidak ada perubahan stok |
| Semen 40 kg (sak) | 10 | 2 | -1 | Tidak dihitung | Koreksi | **Tidak Valid** — jumlah Datang tidak boleh negatif |
| Semen 40 kg (sak) | 10 | 2 | 1,2345 | Tidak dihitung | Sebagian datang | **Tidak Valid** — lebih dari tiga angka desimal |
| Semen 40 kg (sak) | 10 | 2 | 0 | Backorder 8 | Belum ada barang datang | **Tidak Valid** bila semua baris bernilai 0 — minimal satu barang harus diterima |
| Semen 40 kg (sak) | 10 | 2 | 8 | Lengkap (sisa 0) | Catatan lebih dari 1.000 karakter | **Tidak Valid** — Catatan penerimaan maksimal 1.000 karakter |
| Semen 40 kg (sak) | 10 | 2 | 8 | Lengkap (sisa 0) | Penerimaan normal, tetapi penambahan melewati batas stok sistem | **Tidak Valid** — stok tidak ditambahkan; seluruh proses dibatalkan |
| ID barang tidak termasuk dalam pembelian ini | 10 | 0 | 2 | Tidak dihitung | Barang salah dipilih | **Tidak Valid** — baris penerimaan harus berasal dari rincian pembelian terkait |
| Semen 40 kg (sak) | 10 | 10 | 0 | Tidak ada sisa | Pembelian sudah seluruhnya diterima | **Tidak Valid** untuk penerimaan baru — status pembelian tidak lagi Diproses |

### Aturan validasi dan dampak stok

- Field **items** wajib berupa daftar; setiap `jumlah_datang` wajib numerik, 0 sampai 999999999999.999, maksimal tiga angka desimal.
- Untuk setiap baris, `jumlah_datang` tidak boleh melebihi `Dipesan - Sudah`.
- Setidaknya satu baris harus memiliki jumlah datang lebih dari nol.
- Catatan penerimaan opsional dan maksimal 1.000 karakter.
- Hanya penerimaan pada pembelian yang masih berstatus **Diproses** yang dapat dikonfirmasi.
- Jika input valid, stok tiap barang bertambah tepat sebesar nilai **Datang**; penerimaan parsial menyisakan backorder.
- Kolom antarmuka **Sisa** diperbarui menjadi status **Backorder [jumlah sisa]** atau **Lengkap** setelah nilai Datang diubah.
- Jika salah satu validasi gagal, transaksi penerimaan dibatalkan dan stok tidak berubah sebagian.
- Pembaruan stok dan pencatatan penerimaan dilakukan dalam transaksi database; jurnal penerimaan dijalankan setelah commit.

## Rujukan implementasi

- Tampilan unggah OCR: `resources/views/transactions/ocr-upload.blade.php`
- Tampilan tinjau OCR dan rincian pembelian: `resources/views/transactions/form.blade.php`
- Dialog penerimaan pembelian: `resources/views/transactions/purchase-index.blade.php`
- Validasi serta pembaruan stok: `app/Http/Controllers/PembelianController.php`
- Ekstraksi teks dan pengisian awal OCR: `app/Http/Controllers/ReceiptOcrController.php` dan `app/Services/ReceiptOcrParser.php`
- Dasar kebutuhan: PRD bagian 3.5–3.6 dan use case UC-06/UC-07.

Contoh nilai di tabel adalah data sintetis untuk pemetaan, bukan data transaksi atau supplier nyata.
