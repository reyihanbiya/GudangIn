# Purwarupa dan validasi GudangIn

## Batas purwarupa

Purwarupa tugas ini menggunakan aplikasi GudangIn yang sudah ada, bukan implementasi aplikasi paralel. Lima kebutuhan inti berikut dipilih karena tersedia di PRD dan sudah memiliki alur aplikasi serta pengujian fitur. Kriteria penerimaan di bawah dirumuskan dari hasil yang dijanjikan pada PRD; kriteria ini bukan kutipan atau ID baru dari PRD.

| Kebutuhan | Kriteria penerimaan yang diuji | Pengujian yang tersedia |
|---|---|---|
| Akses pengguna | Halaman autentikasi tersedia; halaman operasional dan laporan yang dilindungi mengarahkan pengguna yang belum terautentikasi ke login yang sesuai. | `tests/Feature/ExampleTest.php`: `test_employee_login_page_is_available`, `test_employee_master_data_requires_employee_login`, `test_owner_dashboard_redirects_to_owner_login`, `test_owner_reports_require_owner_login` |
| Persediaan | Pegawai dapat menyimpan barang dengan satuan dan jumlah stok pecahan; data tersimpan dengan nilai yang dimasukkan. | `tests/Feature/MasterDataTest.php`: `test_employee_can_create_inventory_with_fractional_stock_and_unit` |
| Penjualan | Penjualan yang valid menyimpan detail dan mengurangi stok; jumlah melebihi stok membatalkan transaksi tanpa mengubah stok. | `tests/Feature/TransactionFlowTest.php`: `test_sale_reduces_stock_and_persists_line_items`, `test_sale_with_insufficient_stock_is_rolled_back` |
| Pembelian dan penerimaan | Pencatatan pembelian belum menaikkan stok; penerimaan menambahkan hanya jumlah yang diterima dan penerimaan duplikat ditolak. | `tests/Feature/TransactionFlowTest.php`: `test_purchase_adds_stock_only_after_receipt_is_confirmed`, `test_purchase_can_receive_multiple_partial_deliveries_until_complete`, `test_partial_receipt_rejects_overdelivery_and_delete_reverses_only_arrived_stock` |
| Ayat jurnal | Penerimaan pembelian dan penjualan yang memenuhi syarat menghasilkan jurnal seimbang, terkait ke sumber, dan tidak terduplikasi; kegagalan menyimpan detail membatalkan seluruh jurnal. | `tests/Feature/JurnalUmumManagementTest.php`: `test_received_purchase_is_posted_once_against_inventory_and_payable`, `test_completed_paid_cash_sale_is_posted_once_using_coa_roles`, `test_incomplete_unpaid_and_cod_sales_are_not_journaled`, `test_journal_posting_rolls_back_when_detail_persistence_fails` |

## Validasi yang dijalankan

Jalankan tes terarah dari root repositori:

```powershell
php vendor\phpunit\phpunit\phpunit --configuration phpunit.xml tests\Feature\JurnalUmumManagementTest.php
php vendor\phpunit\phpunit\phpunit --configuration phpunit.xml tests\Feature\TransactionFlowTest.php
php vendor\phpunit\phpunit\phpunit --configuration phpunit.xml tests\Feature\MasterDataTest.php
php vendor\phpunit\phpunit\phpunit --configuration phpunit.xml tests\Feature\ExampleTest.php
```

Tes menggunakan basis data SQLite sementara dan data sintetis. Jangan memasukkan kredensial atau data pelanggan nyata.

### Hasil pemeriksaan pada 2026-12-21

- `JurnalUmumManagementTest.php`: lulus, 9 tes dan 55 assertion, termasuk simulasi kegagalan simpan detail jurnal.
- `ExampleTest.php`: lulus, 5 tes dan 15 assertion.
- `TransactionFlowTest.php`: 47 error saat setup `RefreshDatabase`, sebelum badan tes berjalan. Migrasi `2026_11_26_000001_create_material_calculator_tables.php` mensyaratkan tabel `persediaan`, tetapi tabel sumber aplikasi tidak dibuat oleh rangkaian migrasi uji.
- `MasterDataTest.php`: 2 error pada setup `RefreshDatabase` dengan prasyarat migrasi yang sama.

Kegagalan setup pada dua berkas tersebut merupakan masalah konfigurasi/migrasi yang sudah ada dan tidak diperbaiki dalam cakupan ini.

## Batas dan bukti

- Pengujian otomatis memverifikasi perilaku backend; peninjauan manual UI dan penerimaan pemilik proses tetap diperlukan.
- Tangkapan layar prompt harus diambil dari sesi VS Code yang sebenarnya dan disimpan sebagai bukti terpisah. Tidak ada tangkapan layar yang dibuat atau diklaim oleh dokumen ini.
