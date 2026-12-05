# Sistem POS Minimart

Sistem Point of Sale (POS) untuk minimart dengan PHP PDO dan hak akses multi-role.

## Fitur

### 🔐 Sistem Autentikasi
- Login dengan username dan password
- 3 level akses: Admin, Kasir, Gudang
- Session management yang aman

### 👨‍💼 Admin
- Dashboard dengan statistik lengkap
- Manajemen user (CRUD)
- Manajemen kategori barang
- Manajemen vendor
- Manajemen customer
- Manajemen payment
- Laporan penjualan
- Akses ke semua fitur

### 🛒 Kasir
- Dashboard dengan statistik penjualan
- Point of Sale (POS) dengan interface modern
- Pencarian barang otomatis
- Perhitungan PPN otomatis
- Cetak struk transaksi
- Laporan penjualan

### 📦 Gudang
- Dashboard dengan statistik stok
- Manajemen data barang (CRUD)
- Sistem pembelian dari vendor
- Manajemen stok dengan alert
- Penyesuaian stok manual

## Instalasi

### 1. Persyaratan Sistem
- PHP 7.4 atau lebih baru
- MySQL 5.7 atau lebih baru
- Web server (Apache/Nginx)
- PDO MySQL extension

### 2. Setup Database
1. Buat database MySQL dengan nama `pos_minimart`
2. Import file `database/schema.sql` ke database
3. Konfigurasi koneksi database di `config/database.php`

### 3. Konfigurasi
Edit file `config/database.php`:
```php
private $host = 'localhost';
private $db_name = 'pos_minimart';
private $username = 'root';
private $password = '';
```

### 4. Akses Sistem
- URL: `http://localhost/pos_minimartUAS/`
- Otomatis redirect ke halaman login

## Akun Default

| Username | Password | Role  | Akses |
|----------|----------|-------|-------|
| admin    | password | Admin | Semua fitur |
| kasir1   | password | Kasir | POS dan laporan |
| gudang1  | password | Gudang| Barang dan stok |

## Struktur File

```
pos_minimartUAS/
├── assets/
│   └── css/
│       ├── style.css          # CSS utama
│       └── dynamic.php        # CSS dinamis dari pengaturan tema
├── config/
│   ├── config.php             # Konfigurasi umum & helper
│   └── database.php           # Koneksi database
├── database/
│   └── schema.sql             # Database schema
├── models/
│   ├── User.php               # Model user
│   ├── Barang.php             # Model barang
│   ├── Penjualan.php          # Model penjualan
│   ├── Pembelian.php          # Model pembelian
│   ├── KategoriBarang.php     # Model kategori
│   ├── Vendor.php             # Model vendor
│   ├── Customer.php           # Model customer
│   ├── Payment.php            # Model payment
│   └── Pengaturan.php         # Model pengaturan
├── index.php                  # Halaman utama
├── login.php                  # Halaman login
├── logout.php                 # Logout
├── dashboard.php              # Dashboard
├── barang.php                 # CRUD barang
├── penjualan.php              # POS kasir
├── struk.php                  # Cetak struk
├── pembelian.php              # Pembelian gudang
├── stok.php                   # Manajemen stok
├── laporan_penjualan.php      # Laporan penjualan
├── laporan_pembelian.php      # Laporan pembelian
├── kategori.php               # CRUD kategori
├── vendor.php                 # CRUD vendor
├── customer.php               # CRUD customer
├── payment.php                # CRUD payment
├── users.php                  # CRUD user
├── pengaturan.php             # Pengaturan aplikasi
├── install.php                # Instalasi database
└── unauthorized.php           # Halaman akses ditolak
```

## Fitur Teknis

### 🔒 Keamanan
- Password hashing dengan `password_hash()`
- Input sanitization dengan `htmlspecialchars()`
- SQL injection prevention dengan PDO prepared statements
- Role-based access control

### 💾 Database
- Normalized database design
- Foreign key constraints
- Auto-generated transaction numbers
- Audit trail dengan timestamps

### 🎨 Interface
- Responsive design
- Modern CSS dengan grid dan flexbox
- Interactive JavaScript untuk POS
- Print-friendly receipt design

### 📊 Laporan
- Filter berdasarkan tanggal
- Summary statistik
- Export ke PDF (struk)
- Real-time dashboard updates

## Cara Penggunaan

### 1. Login
- Buka `http://localhost/pos_minimartUAS/`
- Gunakan akun default atau yang dibuat admin

### 2. Kasir - Transaksi Penjualan
1. Masuk ke menu "Penjualan"
2. Cari barang dengan mengetik di search box
3. Klik barang untuk menambah ke keranjang
4. Atur jumlah dengan tombol +/- atau input manual
5. Masukkan jumlah bayar
6. Klik "Proses Transaksi"
7. Struk akan otomatis dicetak

### 3. Gudang - Pembelian Barang
1. Masuk ke menu "Pembelian"
2. Pilih vendor dan tanggal
3. Tambah item barang dengan jumlah dan harga
4. Simpan pembelian
5. Klik "Terima" untuk update stok

### 4. Admin - Manajemen
1. Buat user baru di "Manajemen User"
2. Kelola kategori di "Kategori Barang"
3. Kelola vendor di "Vendor"
4. Lihat laporan di "Laporan Penjualan"

## Troubleshooting

### Database Connection Error
- Pastikan MySQL service running
- Check username/password di `config/database.php`
- Pastikan database `pos_minimart` sudah dibuat

### Permission Denied
- Pastikan web server memiliki akses read/write ke folder
- Check file permissions (755 untuk folder, 644 untuk file)

### CSS Tidak Load
- Pastikan path ke `assets/css/style.css` benar
- Check browser console untuk error

## Pengembangan

### Menambah Fitur Baru
1. Buat model di folder `models/`
2. Buat controller/view di root
3. Update sidebar navigation
4. Update role permissions di `requireRole()`

### Custom Styling
- Edit `assets/css/style.css`
- Gunakan CSS Grid dan Flexbox
- Responsive design untuk mobile

## Lisensi

Project ini dibuat untuk keperluan pembelajaran dan dapat digunakan secara bebas.

## Support

Untuk pertanyaan atau bug report, silakan buat issue di repository atau hubungi developer.
