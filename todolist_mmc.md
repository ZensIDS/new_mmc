# Todolist — Kunci Tanggal Kasir & Halaman Saldo Customer (Mobile)

Status: **Semua tahap A sampai G selesai dikerjakan (file dikirim, menunggu uji di lokal). Berikutnya: Tahap H (uji akhir, dilakukan oleh Anda).**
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

## Tahap C — Tutup celah sekitar — SELESAI, menunggu uji lokal
- [x] C1. `GET /get-penjualan/{outlet_id}`: dipakai **hanya** oleh `resources/views/refunds/create.blade.php` dan `refunds/edit.blade.php` (dropdown "Pilih Penjualan"). View itu dipanggil `RefundController`, yang di-`use` di `routes/web.php` tetapi **tidak punya route** sama sekali (retur penjualan yang aktif memakai `RefundPenjualanController`, route `refundPenjualan.*`). Kesimpulan: endpoint ini kode lama yang tidak terpakai oleh halaman mana pun yang hidup. Kasir tetap bisa menembaknya langsung lewat URL (hanya dicek outlet, outlet sendiri) dan dapat **semua** penjualan outletnya tanpa batas tanggal (kolom lengkap, termasuk `total` dll).
  Usulan (butuh ACC): (a) hapus route + method `getPenjualan` (paling bersih, karena tak ada yang memakai), atau (b) bila ingin dipertahankan, role terkunci dibatasi ke hari ini. Rekomendasi: (a). Sebelum menghapus, mohon cek di server bahwa `refunds/*` memang tidak pernah dibuka.
- [x] C2. Rute `laporan.*` (Excel dan PDF) ada di grup route yang sama dengan dashboard, role `kasir` termasuk, **tanpa pengecekan role per route**. Yang menentukan hanya menu sidebar lewat `config/laporan.php` (kunci `roles` per laporan), dan file itu **tidak ada di zip**, jadi belum bisa dipastikan kasir melihat menu Laporan atau tidak. Lewat URL langsung, temuannya:
  - **Laporan outlet** (`/laporan/outlet/penjualan`, `rafaksi`, `retur`, dst. dan `/laporan/pdf/outlet/*`): outlet sudah dikunci ke outlet kasir (`OutletAccess::id`), tetapi `tanggal_mulai/tanggal_selesai` diterima bebas (`OutletLaporanService::dateRange`, default awal bulan s/d hari ini). Batas `max_days` hanya diterapkan di tampilan modal, tidak di server. Jadi kasir bisa menarik penjualan outletnya untuk rentang apa pun.
  - **Laporan penjualan lama** (`/laporan/penjualan`, `/laporan/penjualan-kasir`, `/laporan/penjualan-supplier`): `PenjualanExport` dan `PenjualanKasirExport` memakai `outlet_id` dari request **tanpa** `OutletAccess`, dan `tanggal` bebas, jadi kasir bisa menarik penjualan **outlet lain** dan semua tanggal (bila tidak mengisi tanggal, semua data).
  - Rute `laporan/pdf/*` dan `laporan/export/*` gudang (PO, stok, kartu stok, dst.) juga terbuka untuk kasir lewat URL.
  Ini di luar permintaan awal, jadi **belum diubah**. Usulan (butuh ACC): (1) kunci laporan bertanggal untuk role terkunci ke hari ini di sisi server; (2) pasang `OutletAccess` pada ketiga export penjualan lama; (3) batasi rute `laporan.*` gudang hanya untuk role yang memang diizinkan di `config/laporan.php`. Mohon kirim `config/laporan.php` bila ingin saya mencocokkan role-nya.
- [x] C3. Dikerjakan (atas persetujuan Anda):
  - C1: route `GET /get-penjualan/{outlet_id}` dan method `PenjualanController::getPenjualan` dihapus. File: `routes/web.php`, `app/Http/Controllers/PenjualanController.php`.
  - C2 (1): kasir terkunci hari ini di laporan outlet (`OutletLaporanService::dateRange`, berlaku juga untuk PDF outlet) dan di tiga export penjualan lama (`PenjualanExport`, `PenjualanKasirExport`, `PenjualanSupplierExport`).
  - C2 (2): ketiga export penjualan lama kini memaksa outlet milik user untuk role terikat outlet (`OutletAccess`); `PenjualanSupplierExport` sebelumnya tanpa filter outlet sama sekali.
  File dikirim: `app/Services/OutletLaporanService.php`, `app/Exports/PenjualanExport.php`, `app/Exports/PenjualanKasirExport.php`, `app/Exports/PenjualanSupplierExport.php`, plus dua file C1 di atas.
- [ ] C4. Uji manual (oleh Anda di lokal; PHP tidak tersedia di sisi saya): kasir membuka `/laporan/outlet/penjualan?tanggal_mulai=2026-11-01&tanggal_selesai=2026-11-30` dan `/laporan/penjualan?outlet_id=<outlet lain>&tanggal=…` → hanya hari ini dan outlet sendiri. Role lain tidak berubah. `/get-penjualan/1` kini 404.
- [ ] C5. **Belum dikerjakan (menunggu `config/laporan.php`):** usulan (3), membatasi rute `laporan.*` gudang (PO, stok, kartu stok, dst.) hanya untuk role yang diizinkan. Kirim file config itu bila mau dikerjakan.

## Tahap C+ — Filter akun kasir (permintaan tambahan) — SELESAI, menunggu uji lokal
Aturan: kasir pada filter lanjutan **tidak boleh memilih akun kasir lain**.
- [x] C+1. `PenjualanFilter`: konstanta `OWN_ACCOUNT_ROLES = ['kasir']`, `isOwnAccountOnly()`, `requestedKasirId()` (kasir_id akun lain → 403). Dropdown "Akun kasir" di `/penjualan` hanya memuat akun kasir itu sendiri.
- [x] C+2. Laporan outlet (`OutletLaporanService`, 2 tempat), `PenjualanKasirExport`, dan dropdown kasir di `LaporanController` (`index` dan `indexOutlet`) memakai aturan yang sama.
  File dikirim: `app/Support/PenjualanFilter.php`, `app/Services/OutletLaporanService.php`, `app/Exports/PenjualanKasirExport.php`, `app/Http/Controllers/LaporanController.php`.
- [ ] C+3. Uji manual (oleh Anda): kasir membuka `/penjualan/data?kasir_id=<id kasir lain>` → 403; dropdown "Akun kasir" hanya berisi dirinya. Role lain tidak berubah.
- Catatan: pilihan "Semua kasir" tetap ada dan tetap menampilkan penjualan semua kasir di outletnya. Bila kasir juga harus hanya melihat penjualan **miliknya sendiri**, itu perubahan lebih besar; mohon konfirmasi.

## Tahap D — Perbaiki jalur login customer — SELESAI, menunggu uji lokal
- [x] D1. Dikonfirmasi dari kode: nama route `market.index` tidak terdaftar di `routes/web.php` maupun `routes/auth.php` (hanya dipanggil dari `RoleMiddleware`, `ReviewController`, dan `layouts/market/*`). Mohon cek juga di server.
- [x] D2. `routes/web.php`: grup `['auth','role:customer']` → `GET /akun/saldo` → `CustomerAccountController@saldo` (`customer.saldo`).
- [x] D3. `RoleMiddleware`: `homeRoutes['customer'] = 'customer.saldo'`.
- [x] D4. `AuthenticatedSessionController::store()`: customer ke `customer.saldo`, role lain tetap ke HOME.
- [x] D5. `/profile` dan `POST /logout` hanya memakai middleware `auth`, jadi tetap bisa dipakai customer (tidak diubah).
- Tambahan: karena route butuh controller, dibuat `CustomerAccountController` dan `resources/views/customer/saldo.blade.php` versi **sementara** (hanya nama, tombol Keluar, dan saldo). Akan diganti penuh di Tahap E-F.
- Catatan: `ReviewController` dan `layouts/market/*` masih memanggil `market.index`; tidak diubah (di luar lingkup).
  File dikirim: `routes/web.php`, `app/Http/Middleware/RoleMiddleware.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Controllers/CustomerAccountController.php`, `resources/views/customer/saldo.blade.php`.
- [ ] D6. Uji manual (oleh Anda): login customer → langsung `/akun/saldo`; buka `/dashboard` → dialihkan ke `/akun/saldo`; Customer Umum → 403.

## Tahap E — Backend halaman saldo customer — SELESAI, menunggu uji lokal
- [x] E1. `CustomerAccountController` hanya memakai `auth()->user()`, tanpa parameter id di URL.
- [x] E2. Ditolak 403 bila `! canHaveWallet()` (Customer Umum atau bukan customer).
- [x] E3. Memakai `CustomerWalletService::balanceOf()` dan `statement()` apa adanya. Periode lewat `?periode=30hari|bulan_ini|bulan_lalu|semua` (default 30 hari), urut terbaru di atas, 20 baris per halaman lewat `?hal=`. Route baru `GET /akun/saldo/mutasi` (`customer.saldo.mutasi`) mengembalikan JSON: `saldo`, `saldo_awal`, `total_masuk`, `total_keluar`, `total_baris`, `ada_lagi`, `items[]` (`tanggal`, `catatan`, `jenis` masuk/keluar, `nominal`, `saldo_setelah`). Halaman `/akun/saldo` sudah menerima data halaman pertama (`$mutasi`) untuk dipakai Tahap F.
- [x] E4. Nama petugas tidak ada di respons (K7).
  File dikirim: `app/Http/Controllers/CustomerAccountController.php`, `routes/web.php`.
- [ ] E5. Uji manual (oleh Anda): login customer, buka `/akun/saldo/mutasi?periode=semua` → JSON saldo dan mutasi cocok dengan `saldo-customer/{id}/mutasi` milik superadmin; `?hal=2` memberi 20 baris berikutnya; tidak ada field `petugas`.

## Tahap F — Tampilan mobile friendly — SELESAI, menunggu uji lokal
- [x] F1. `resources/views/layouts/customer.blade.php` baru: mobile-first, tanpa AdminLTE/sidebar, tanpa library luar (tanpa CDN); header ringkas (nama customer + tombol Keluar, POST `logout`), `viewport-fit=cover`, area aman iOS (`env(safe-area-inset-*)`), fokus keyboard terlihat. Menyediakan `@stack('styles')` dan `@stack('scripts')`.
- [x] F2. `resources/views/customer/saldo.blade.php` diganti penuh: kartu **Saldo saat ini** besar, ringkasan **Total masuk / Total keluar** periode, chip 30 hari / Bulan ini / Bulan lalu / Semua (tinggi 44px), keterangan rentang tanggal, daftar mutasi bentuk kartu (tanggal, catatan, nominal hijau `+` / merah `−`, saldo setelahnya), keadaan kosong ("Belum ada mutasi"), keadaan gagal muat + tombol "Coba lagi", tombol "Muat lebih banyak". Data lewat `GET /akun/saldo/mutasi` (Tahap E); halaman pertama sudah tertanam. Teks dari server dimasukkan lewat `textContent` (aman dari XSS).
  File dikirim: `resources/views/layouts/customer.blade.php`, `resources/views/customer/saldo.blade.php`.
- [ ] F3. Uji di lebar 360–414px (oleh Anda; di sisi saya hanya JS yang dicek sintaksnya, belum dibuka di browser): tidak ada scroll horizontal di halaman (chip boleh digeser sendiri), tombol/chip mudah ditekan, angka Rupiah tidak terpotong, ganti chip dan "Muat lebih banyak" bekerja, tombol Keluar bekerja.

## Tahap G — Polish login & ganti password customer (disetujui, K9) — SELESAI, menunggu uji lokal
- [x] G1. `auth/login.blade.php`: input 16px (cegah zoom iOS) dan tinggi 48px, tombol Masuk penuh selebar form (52px), tombol Tampilkan/Sembunyikan password, placeholder "Email, no. telepon, atau username" (sesuai `LoginRequest`), atribut `autocapitalize/autocomplete` yang benar. Nama field dan logika login tidak diubah.
- [x] G2. Halaman ganti password mobile: `GET /akun/password` (`customer.password`) memakai layout customer dan mengirim ke `PUT /password` (`password.update`) yang sudah ada (tanpa mengubah `PasswordController`). Validasi password lama, password baru minimal 8 karakter (aturan bawaan Laravel `Password::defaults()`, belum diubah di project) + konfirmasi. Pesan sukses ("Password berhasil diganti") dan gagal ditandai per kolom. Ada checkbox "Tampilkan password". Layout customer kini punya menu tab **Saldo | Ganti password** (tab Saldo disembunyikan untuk Customer Umum).
  File dikirim: `resources/views/auth/login.blade.php`, `resources/views/customer/password.blade.php`, `resources/views/layouts/customer.blade.php`, `app/Http/Controllers/CustomerAccountController.php`, `routes/web.php`.
- [ ] G3. Uji (oleh Anda): customer ganti password lewat `/akun/password` → pesan sukses; logout; login dengan password baru berhasil, password lama gagal. Password lama salah / konfirmasi beda → pesan error. Login: tombol Tampilkan bekerja, tidak ada zoom di iOS.

## Tahap H — Uji akhir
- [ ] H1. Kasir: semua jalur tanggal terkunci (Tahap A–B), role lain tidak berubah.
- [ ] H2. Customer: login (email / no_telp / username) → langsung ke halaman saldo; saldo dan mutasi cocok dengan `saldo-customer/{id}/mutasi` milik superadmin; customer A tidak bisa melihat data customer B; customer tidak bisa membuka `/dashboard`, `/penjualan`, `/saldo-customer`.
- [ ] H3. Superadmin: `saldo-customer/*` tidak berubah.

---

## Daftar file yang diperkirakan berubah/baru
Diubah: `app/Support/PenjualanFilter.php`, `app/Http/Controllers/PenjualanController.php`, `app/Http/Controllers/DashboardController.php`, `app/Services/DashboardSalesService.php`, `resources/views/penjualan/index.blade.php`, `resources/views/dashboard/_sales.blade.php`, `resources/views/dashboard/_sales-script.blade.php`, `routes/web.php`, `app/Http/Middleware/RoleMiddleware.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`.
Baru: `app/Http/Controllers/CustomerAccountController.php`, `resources/views/layouts/customer.blade.php`, `resources/views/customer/saldo.blade.php`.
Tanpa migrasi database.

## Catatan kerja (aturan pengiriman, berlaku untuk seluruh tahap)
- Lanjut **tahap demi tahap**; setelah tiap tahap selesai, todolist ini **selalu diperbarui** dan **dikirim sebagai file**.
- Kirim **hanya file yang dibutuhkan/berubah**, satu per satu. **Jangan** dalam bentuk zip.
- **Jangan menempel isi file di chat**; chat hanya berisi ringkasan singkat.

Catatan: zip hanya berisi `app`, `routes`, `resources`, `database`; `config/roles.php` dan folder `tests` tidak ada, jadi isi `sales_dashboard` dan tes otomatis belum bisa dicek. Rekomendasi mulai dari Tahap A.