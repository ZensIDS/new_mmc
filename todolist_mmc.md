# Todolist — Kunci Tanggal Kasir & Halaman Saldo Customer (Mobile)

Status: **Tahap A dan B selesai (file dikirim, menunggu uji di lokal). Berikutnya: Tahap C.**
Dikerjakan bertahap; tiap tahap menunggu ACC sebelum lanjut. Todolist ini diperbarui setiap selesai satu tahap.

Dua pekerjaan:
1. Kasir di `/dashboard` dan `/penjualan`: filter terkunci **hanya hari ini**.
2. Customer: setelah login, 1 halaman mobile friendly berisi **saldo + mutasi saldo**.

---

## Temuan dari kode (hasil baca project)

### Bagian 1 — Filter tanggal
- `/penjualan`: semua endpoint (`index`, `data`, `summary`, `rekap` Excel) memakai satu kelas, `app/Support/PenjualanFilter.php::fromRequest()`. Default sudah hari ini, tapi `preset` (kemarin, 7 hari, bulan lalu, custom) dan `tanggal_mulai/selesai` dari URL diterima untuk semua role. Role `kasir` dan `staff-outlet` saat ini hanya dikunci ke **outlet**, belum ke tanggal.
- `/dashboard`: `DashboardController::salesData()` menerima `tanggal_mulai/selesai` bebas (maks 366 hari). Default di UI (`_sales-script.blade.php`) adalah **awal bulan s/d hari ini**, bukan hari ini. Datepicker punya pilihan Kemarin, 7/30 hari, Bulan Lalu, Tahun Ini.
- Dashboard juga menampilkan angka kemarin: kartu "vs kemarin (Rp …)" dan perbandingan periode sebelumnya (`DashboardSalesService::payload()`). Untuk periode 1 hari, "periode sebelumnya" = kemarin, jadi lolosnya angka kemarin bukan hanya lewat filter.
- Nota per ID (`/penjualan/{id}`, `/detail`, `/print`) hanya dicek outlet, tidak dicek tanggal.
- `GET /get-penjualan/{outlet_id}` mengembalikan **semua** penjualan outlet tanpa batas tanggal, dan terbuka untuk kasir outlet itu.
- Grup route yang sama dengan dashboard memuat `laporan/pdf/outlet/penjualan` dst. untuk role kasir — perlu dicek apakah kasir bisa membukanya dengan rentang bebas.

### Bagian 2 — Customer
- Login sudah ada: `LoginRequest` menerima email / no_telp / username + password (semua role).
- Setelah login semua role diarahkan ke `/dashboard`. `RoleMiddleware` lalu melempar customer ke route `market.index`.
- **Masalah:** route bernama `market.index` **tidak terdaftar** di `routes/web.php` (hanya dipanggil dari `RoleMiddleware`, view `layouts/market/*`, dan `ReviewController`; `MarketplaceController` ada tapi tanpa route). Jadi customer yang login kemungkinan besar kena error 500 (`RouteNotFoundException`). Perlu konfirmasi: apakah di server memang begitu?
- Data saldo sudah lengkap dan bisa dipakai ulang tanpa diubah: `CustomerWalletService::balanceOf()` dan `statement()` (saldo awal, total top up/pengurangan, baris mutasi dengan saldo berjalan), model `CustomerWallet`, `CustomerWalletEntry`.
- `CustomerWalletController` dan route `saldo-customer/*` khusus superadmin (dan memang harus tetap begitu). Halaman customer = controller + route baru yang terpisah.
- "Customer Umum" (`customer-umum`) tidak boleh punya saldo (`canHaveWallet()`).
- `statement()` mengembalikan semua baris periode sekaligus (tanpa paginasi) — perlu dibatasi di tampilan mobile.
- Halaman login sekarang AdminLTE login-box; sudah ada meta viewport dan Bootstrap 3, jadi dasarnya responsif.

---

## Keputusan (FINAL, sudah dijawab)

| # | Pertanyaan | Keputusan |
|---|---|---|
| K1 | Role yang dikunci tanggalnya | Hanya `kasir` (`DATE_LOCKED_ROLES`, terpisah dari `OUTLET_BOUND_ROLES`) |
| K2 | Shift kasir lewat tengah malam | "Hari ini" = tanggal kalender zona waktu aplikasi (sama dengan K10 lama) |
| K3 | Nota lama per ID (retur butuh nota kemarin) | Tidak dikunci; hanya daftar, ringkasan, rekap, dan dashboard yang dikunci |
| K4 | Dashboard kasir: angka kemarin, periode sebelumnya, tren | Disembunyikan (server tidak mengirimnya) |
| K5 | Dashboard kasir: "Top Kasir" | Tetap tampil |
| K6 | Route home customer | `customer.saldo` (`/akun/saldo`); `RoleMiddleware` dan redirect login customer ke sini; `market.index` tidak dipakai lagi |
| K7 | Nama petugas pada mutasi | Disembunyikan dari customer |
| K8 | Periode default mutasi | 30 hari terakhir, terbaru di atas, chip 30 hari / Bulan ini / Bulan lalu / Semua, tombol "Muat lebih banyak" |
| K9 | Ganti password customer & polish login | Disetujui, dikerjakan sekalian (Tahap G) |

---

## Tahap A — Kunci `/penjualan` untuk kasir (server dulu) — SELESAI, menunggu uji lokal
- [x] A1. `PenjualanFilter`: tambah `DATE_LOCKED_ROLES = ['kasir']` + `isDateLocked($user)`.
- [x] A2. `fromRequest()`: bila user terkunci, paksa `preset = today`, abaikan `preset`, `tanggal_mulai`, `tanggal_selesai` dari request. Berlaku otomatis ke `data`, `summary`, `rekap`, dan Excel.
- [x] A3. `PenjualanController::index()`: kirim flag `dateLocked` ke view.
- [x] A4. `penjualan/index.blade.php`: untuk kasir, sembunyikan dropdown Periode dan datepicker; tampilkan label terkunci "Hari ini · dd/mm/yyyy" (gaya sama dengan label outlet terkunci di dashboard); tombol Reset tidak mengubah periode.
  File dikirim: `app/Support/PenjualanFilter.php`, `app/Http/Controllers/PenjualanController.php`, `resources/views/penjualan/index.blade.php`.
- [ ] A5. Uji manual (oleh Anda di lokal; PHP tidak tersedia di sisi saya, jadi belum dijalankan): kasir menembak `?preset=yesterday`, `?tanggal_mulai=…`, `/penjualan/data`, `/penjualan/summary`, `/penjualan/rekap` → semuanya tetap hari ini. Role lain tidak berubah.

## Tahap B — Kunci `/dashboard` untuk kasir — SELESAI, menunggu uji lokal
- [x] B1. `DashboardController::salesData()`: bila kasir, paksa `start = end = hari ini`, abaikan parameter tanggal, dan tidak mengirim data kemarin/periode sebelumnya (K4).
- [x] B2. `DashboardSalesService`: tambah opsi "tanpa pembanding" agar `cards.hari_ini.kemarin/delta` dan `previous` tidak ikut dihitung/dikirim untuk kasir; cache key tetap per (periode, outlet).
- [x] B3. `dashboard/_sales.blade.php` + `_sales-script.blade.php`: untuk kasir, ganti datepicker dengan label terkunci "Hari ini"; kirim tanggal hari ini; sembunyikan teks "vs kemarin" dan blok perbandingan.
  Catatan implementasi: untuk kasir, kartu "Omzet Periode" dan "Transaksi Periode" disembunyikan (sama dengan kartu hari ini), grafik Tren dan teks "vs kemarin" dihilangkan, grafik Metode Pembayaran melebar penuh. Blok "Top 10 Produk" dan "Top Kasir" di view memang sudah disembunyikan (`display:none`) dari sebelumnya, jadi K5 tidak mengubah apa pun. Kunci cache dashboard kasir dipisah dari role lain.
  File dikirim: `app/Http/Controllers/DashboardController.php`, `app/Services/DashboardSalesService.php`, `resources/views/dashboard/_sales.blade.php`, `resources/views/dashboard/_sales-script.blade.php`.
- [ ] B4. Uji manual (oleh Anda di lokal): kasir memanggil `/dashboard/sales-data?tanggal_mulai=2026-11-01` → tetap hari ini dan tanpa angka kemarin. Role lain (owner, admin, staff-outlet) tidak berubah.

## Tahap C — Tutup celah sekitar
- [ ] C1. Cek pemakaian `GET /get-penjualan/{outlet_id}` di views/JS; bila dipakai kasir, batasi ke hari ini untuk role terkunci, bila tidak dipakai usulkan dibatasi/dihapus.
- [ ] C2. Cek apakah kasir bisa membuka `laporan.pdf.outlet.*` dengan rentang bebas; bila ya, laporkan dulu sebelum diubah (di luar permintaan awal).

## Tahap D — Perbaiki jalur login customer
- [ ] D1. Konfirmasi dulu bahwa `market.index` memang tidak ada di server.
- [ ] D2. `routes/web.php`: grup `['auth','role:customer']` → `GET /akun/saldo` → `CustomerAccountController@saldo` (`customer.saldo`).
- [ ] D3. `RoleMiddleware`: `homeRoutes['customer'] = 'customer.saldo'`.
- [ ] D4. `AuthenticatedSessionController::store()`: role `customer` langsung ke `customer.saldo`, role lain tetap ke HOME.
- [ ] D5. Pastikan `/profile` dan logout tetap bisa dipakai customer.

## Tahap E — Backend halaman saldo customer
- [ ] E1. `app/Http/Controllers/CustomerAccountController.php` baru: data **hanya milik `auth()->user()`**, tanpa parameter id di URL (cegah mengintip customer lain).
- [ ] E2. Tolak (403/404) bila `! canHaveWallet()` (Customer Umum, atau bukan customer).
- [ ] E3. Pakai `CustomerWalletService::balanceOf()` dan `statement()` apa adanya (tidak mengubah service/superadmin flow). Periode dari query string (K8), urut terbaru di atas, dipotong per halaman (mis. 20 baris) lewat endpoint JSON atau query `?hal=`.
- [ ] E4. Response tidak membawa nama petugas (K7).

## Tahap F — Tampilan mobile friendly
- [ ] F1. `layouts/customer.blade.php` baru: mobile-first, tanpa sidebar AdminLTE; header ringkas (nama customer + Keluar), viewport sudah diatur, area aman iOS.
- [ ] F2. `customer/saldo.blade.php`: kartu **Saldo Saat Ini** besar di atas, ringkasan Total Masuk / Total Keluar periode, chip periode, daftar mutasi bentuk kartu (tanggal, catatan, nominal hijau `+` / merah `−`, saldo setelahnya), keadaan kosong ("Belum ada mutasi"), tombol Muat lebih banyak.
- [ ] F3. Uji di lebar 360–414px: tidak ada scroll horizontal, tombol/chip mudah ditekan, angka Rupiah tidak terpotong.

## Tahap G — Polish login & ganti password customer (disetujui, K9)
- [ ] G1. Login: input 16px (cegah zoom iOS), tombol Masuk lebih besar, tampilkan/sembunyikan password.
- [ ] G2. Ganti password customer di tampilan mobile (memakai `PUT /password` / `password.update` yang sudah ada, layout customer), validasi password lama, pesan sukses/gagal jelas.
- [ ] G3. Uji: customer bisa ganti password dan login ulang dengan password baru.

## Tahap H — Uji akhir
- [ ] H1. Kasir: semua jalur tanggal terkunci (Tahap A–B), role lain tidak berubah.
- [ ] H2. Customer: login (email / no_telp / username) → langsung ke halaman saldo; saldo dan mutasi cocok dengan `saldo-customer/{id}/mutasi` milik superadmin; customer A tidak bisa melihat data customer B; customer tidak bisa membuka `/dashboard`, `/penjualan`, `/saldo-customer`.
- [ ] H3. Superadmin: `saldo-customer/*` tidak berubah.

---

## Daftar file yang diperkirakan berubah/baru
Diubah: `app/Support/PenjualanFilter.php`, `app/Http/Controllers/PenjualanController.php`, `app/Http/Controllers/DashboardController.php`, `app/Services/DashboardSalesService.php`, `resources/views/penjualan/index.blade.php`, `resources/views/dashboard/_sales.blade.php`, `resources/views/dashboard/_sales-script.blade.php`, `routes/web.php`, `app/Http/Middleware/RoleMiddleware.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`.
Baru: `app/Http/Controllers/CustomerAccountController.php`, `resources/views/layouts/customer.blade.php`, `resources/views/customer/saldo.blade.php`.
Tanpa migrasi database.

Catatan: zip hanya berisi `app`, `routes`, `resources`, `database`; `config/roles.php` dan folder `tests` tidak ada, jadi isi `sales_dashboard` dan tes otomatis belum bisa dicek. Rekomendasi mulai dari Tahap A.