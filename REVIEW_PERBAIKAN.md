# Hasil Review dan Perbaikan POS Minimart

Dokumen ini merangkum bug yang ditemukan saat pengujian, perbaikan yang sudah diterapkan, dan hal yang masih disarankan untuk produksi.

## Bug yang ditemukan dan diperbaiki

### 1. Halaman `payment.php` gagal total
- **Gejala:** `PDOException: Table 'pos_minimart.payment' doesn't exist`.
- **Perbaikan:** menambahkan tabel `payment` pada `database/schema.sql` dan database aktif.

### 2. Pencarian barang di POS error
- **Gejala:** AJAX `penjualan.php?action=search_barang` menghasilkan `SQLSTATE[HY093]: Invalid parameter number`.
- **Penyebab:** placeholder `:keyword` dipakai dua kali dalam satu query, sedangkan PDO memakai native prepared statement.
- **Perbaikan:** `Barang::search()` memakai `:keyword_nama` dan `:keyword_kode`.

### 3. Simpan pengaturan gagal
- **Gejala:** `SQLSTATE[HY093]: Invalid parameter number` saat menyimpan pengaturan.
- **Penyebab:** placeholder `:nilai` dipakai dua kali.
- **Perbaikan:** `Pengaturan::set()` memakai `:nilai` dan `:nilai_update`.

### 4. Transaksi penjualan tidak divalidasi di server
- **Gejala:** harga, diskon, PPN, total, bayar, dan kembalian berasal dari browser sehingga bisa dimanipulasi.
- **Perbaikan di `penjualan.php`:**
  - Item digabung berdasarkan `barang_id`, jumlah wajib bilangan bulat positif.
  - Harga diambil dari database, bukan dari browser.
  - Baris barang dikunci dengan `SELECT ... FOR UPDATE`.
  - Stok dicek dan dikurangi dengan kondisi `stok >= jumlah`, di dalam transaksi database.
  - Diskon, PPN, total, kembalian dihitung ulang di server.
  - Metode pembayaran divalidasi (`tunai`, `qris`, `debit`).
  - Customer divalidasi keberadaannya.

### 5. Stok bisa menjadi negatif lewat penyesuaian manual
- **Gejala:** input penyesuaian bebas sehingga stok bisa minus.
- **Perbaikan di `stok.php` dan `Barang::adjustStok()`:**
  - ID barang dan penyesuaian divalidasi sebagai bilangan bulat.
  - Penyesuaian `0`, kosong, atau non-numerik ditolak.
  - Update memakai kondisi `stok + adjustment >= 0`.

### 6. Pembelian tidak divalidasi dan bisa diproses dua kali
- **Gejala:** total dan subtotal dipercaya dari browser; tombol "Terima" bisa menambah stok berkali-kali.
- **Perbaikan di `pembelian.php`:**
  - Vendor, tanggal, item, jumlah, dan harga divalidasi.
  - Subtotal dan total dihitung ulang di server.
  - Barang dicek keberadaannya.
  - Penyelesaian pembelian hanya untuk status `pending`, memakai `FOR UPDATE` dan update bersyarat.
  - Pembelian yang sudah `completed` tidak menambah stok lagi.

### 7. Form POST rentan CSRF
- **Perbaikan:** token CSRF ditambahkan dan divalidasi pada seluruh form/handler:
  `barang`, `customer`, `vendor`, `kategori`, `users`, `pengaturan`, `pembelian`, `stok`, `payment`, dan transaksi `penjualan`.
  Aksi hapus berbasis JavaScript juga mengirim token CSRF.

### 8. Tanggal laporan tidak divalidasi
- **Perbaikan:** `laporan_penjualan.php` dan `laporan_pembelian.php` memvalidasi format `Y-m-d`, mengembalikan nilai default jika tidak valid, dan menukar rentang jika tanggal mulai lebih besar dari tanggal akhir.

### 9. Barang tanpa tanggal expired gagal disimpan
- **Gejala:** input tanggal expired kosong dikirim sebagai string kosong sehingga MySQL menolak kolom `DATE`.
- **Perbaikan:** `Barang::create()` dan `Barang::update()` mengubah tanggal kosong menjadi `NULL`.

### 10. Nomor transaksi/faktur berpotensi bentrok
- **Perbaikan:** `generateNoTransaksi()` dan `generateNoFaktur()` memakai `MAX(id)` dan mengecek keunikan nomor sebelum dipakai.

### 11. `install.php` dapat dijalankan ulang tanpa konfirmasi
- **Perbaikan:** instalasi hanya berjalan jika diakses dengan `install.php?run=1`.

### 12. Manajemen user kurang divalidasi
- **Gejala:** role di luar `admin/kasir/gudang` dapat dikirim dan memicu error database; username duplikat menimbulkan error mentah; admin bisa menghapus dirinya sendiri atau admin terakhir sehingga tidak ada lagi yang bisa mengelola aplikasi.
- **Perbaikan di `users.php`:**
  - Role dibatasi ke `admin`, `kasir`, `gudang`.
  - Username, nama lengkap, dan password wajib diisi; password minimal 6 karakter; email divalidasi jika diisi.
  - Username duplikat ditangani dengan pesan yang ramah.
  - Akun sendiri tidak bisa dihapus.
  - Admin terakhir tidak bisa dihapus atau diturunkan role-nya.

### 13. Perbaikan lain
- `struk.php` memvalidasi `id` dan menampilkan metode pembayaran.
- `models/Payment.php` memakai nama class `Payment` yang konsisten dengan nama file (aman untuk sistem case-sensitive).
- `login.php` tidak lagi memicu warning jika field password tidak dikirim.
- `README.md` disesuaikan dengan nama database `pos_minimart`, struktur file, dan istilah barang/vendor.

## Peningkatan tampilan dashboard

Dashboard dirapikan agar menampilkan ringkasan visual, bukan hanya angka dan tabel:

- **Kartu statistik** dengan ikon, nilai utama, dan indikator tren (hari ini vs kemarin, bulan ini vs bulan lalu).
- **Grafik penjualan 7 hari terakhir** berbentuk bar chart per hari, termasuk hari tanpa transaksi.
- **Diagram donat metode pembayaran** (tunai/QRIS/debit) beserta persentase dan jumlah transaksi.
- **Grafik perbandingan penjualan vs pembelian** 7 hari untuk admin.
- **Produk terlaris** dan **vendor terbesar** bulan ini dalam bentuk bar horizontal.
- **Ringkasan kondisi stok** (aman/menipis/habis) dan daftar **barang perlu perhatian** (stok menipis, habis, atau hampir expired).
- **Aksi cepat** sesuai role (transaksi baru, pembelian, sesuaikan stok, data barang, manajemen user, laporan).
- **Aktivitas terbaru** penjualan dan pembelian dengan status yang lebih jelas.
- Seluruh grafik dibuat dengan **HTML/CSS/SVG murni** sehingga tetap tampil tanpa koneksi internet atau library eksternal.
- Data pendukung ditambahkan melalui method baru di `Penjualan`, `Pembelian`, dan `Barang`.

## Pengujian yang dilakukan

Pengujian HTTP end-to-end memakai PHP built-in server dan MySQL aktif:

- Login admin dan kasir berhasil.
- Semua halaman utama mengembalikan HTTP 200 tanpa fatal error/warning.
- Hak akses kasir ke halaman admin/gudang dialihkan ke `unauthorized.php`.
- CRUD barang berhasil, termasuk barang tanpa tanggal expired.
- Pencarian AJAX POS berhasil.
- Simpan pengaturan berhasil.
- Penyesuaian stok negatif ditolak; penyesuaian valid berhasil.
- Transaksi penjualan: total, PPN, kembalian, dan harga detail dihitung server-side; stok berkurang benar.
- Pembelian: total/subtotal hasil manipulasi diabaikan; stok bertambah saat diterima; proses ganda ditolak.
- Tanggal laporan tidak valid tidak menyebabkan error.
- POST tanpa token CSRF ditolak dengan HTTP 403.
- Manajemen user: pembuatan user valid berhasil, username duplikat/role tidak valid/password pendek ditolak dengan pesan jelas, hapus akun sendiri dan penurunan role admin terakhir diblokir.
- Dashboard tampil tanpa error untuk role admin, kasir, dan gudang; grafik, donat, daftar stok, dan aktivitas terbaru muncul baik saat data kosong maupun saat ada data contoh.
- `php -l` lolos untuk seluruh 32 file PHP.

Data uji yang dibuat selama pengujian sudah dibersihkan kembali.

## Saran sebelum dipakai produksi

1. **Konfigurasi produksi:** pindahkan kredensial database ke environment variable, aktifkan HTTPS, dan jangan tampilkan error PHP ke pengguna.
2. **Ganti password default** (`admin`, `kasir1`, `gudang1`) dan hapus akun demo yang tidak dipakai.
3. **Output escaping:** models masih memakai `htmlspecialchars()` saat menyimpan. Idealnya escape dilakukan saat output dengan `e()` agar data tidak ter-encode ganda. Lakukan bertahap sambil mengganti echo dinamis.
4. **Batasi percobaan login** (rate limiting) dan tambahkan logging aktivitas penting.
5. **Samakan dump database:** `database/pos_minimart.sql` masih lebih lama dari `database/schema.sql`; gunakan `schema.sql` atau regenerasi dump.
6. **Hapus `install.php`** setelah instalasi selesai.
7. **Audit ulang** setiap endpoint baru agar tetap memakai `requireRole()`, validasi input, dan CSRF.
8. **Backup database** sebelum transaksi produksi dan uji alur bersamaan (concurrent transaction) di salinan database.
