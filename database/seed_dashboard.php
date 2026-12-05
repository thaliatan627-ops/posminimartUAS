<?php
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$pdo = $database->getConnection();
$pdo->beginTransaction();

try {
    $categoryId = (int)$pdo->query("SELECT id FROM kategori_barang ORDER BY id LIMIT 1")->fetchColumn();
    if ($categoryId === 0) {
        $stmt = $pdo->prepare("INSERT INTO kategori_barang (nama_kategori, deskripsi) VALUES (:nama, :deskripsi)");
        $stmt->execute([':nama' => 'Produk Harian', ':deskripsi' => 'Produk kebutuhan harian']);
        $categoryId = (int)$pdo->lastInsertId();
    }

    $vendorId = (int)$pdo->query("SELECT id FROM vendor ORDER BY id LIMIT 1")->fetchColumn();
    if ($vendorId === 0) {
        $stmt = $pdo->prepare("INSERT INTO vendor (nama_vendor, alamat, telepon, email) VALUES (:nama, :alamat, :telepon, :email)");
        $stmt->execute([
            ':nama' => 'Supplier Utama',
            ':alamat' => 'Jl. Pasar Raya',
            ':telepon' => '021-5551234',
            ':email' => 'supplier@example.com',
        ]);
        $vendorId = (int)$pdo->lastInsertId();
    }

    $products = [
        ['KODE001', 'Beras 5kg', 65000, 85000, 42, 10, null],
        ['KODE002', 'Minyak Goreng 2L', 35000, 48000, 36, 8, null],
        ['KODE003', 'Gula Pasir 1kg', 14000, 20000, 28, 5, null],
        ['KODE004', 'Susu UHT 1L', 15000, 22000, 18, 6, '2030-08-30'],
        ['KODE005', 'Mie Instan', 2500, 4000, 3, 20, null],
        ['KODE006', 'Sabun Mandi', 6000, 10000, 0, 12, null],
        ['KODE007', 'Air Mineral 600ml', 3000, 5000, 9, 15, null],
        ['KODE008', 'Roti Tawar', 12000, 18000, 5, 8, '2026-12-10'],
    ];

    $productIds = [];
    $checkProduct = $pdo->prepare("SELECT id FROM barang WHERE kode_barang = :kode");
    $insertProduct = $pdo->prepare(
        "INSERT INTO barang (kode_barang, nama_barang, kategori_id, satuan, harga_beli, harga_jual, diskon, stok, stok_minimum, tanggal_expired, deskripsi)
         VALUES (:kode, :nama, :kategori, :satuan, :beli, :jual, 0, :stok, :minimum, :expired, :deskripsi)"
    );

    foreach ($products as $product) {
        [$kode, $nama, $beli, $jual, $stok, $minimum, $expired] = $product;
        $checkProduct->execute([':kode' => $kode]);
        $id = $checkProduct->fetchColumn();
        if (!$id) {
            $insertProduct->execute([
                ':kode' => $kode,
                ':nama' => $nama,
                ':kategori' => $categoryId,
                ':satuan' => 'pcs',
                ':beli' => $beli,
                ':jual' => $jual,
                ':stok' => $stok,
                ':minimum' => $minimum,
                ':expired' => $expired,
                ':deskripsi' => 'Data contoh dashboard',
            ]);
            $id = $pdo->lastInsertId();
        }
        $productIds[$kode] = (int)$id;
    }

    $customers = ['Pelanggan Umum', 'Ibu Sari', 'Bapak Deni'];
    $customerIds = [];
    $checkCustomer = $pdo->prepare("SELECT id FROM customer WHERE nama_customer = :nama");
    $insertCustomer = $pdo->prepare(
        "INSERT INTO customer (nama_customer, alamat, telepon, email) VALUES (:nama, :alamat, :telepon, :email)"
    );
    foreach ($customers as $index => $nama) {
        $checkCustomer->execute([':nama' => $nama]);
        $id = $checkCustomer->fetchColumn();
        if (!$id) {
            $insertCustomer->execute([
                ':nama' => $nama,
                ':alamat' => $index === 0 ? 'Walk-in customer' : 'Alamat pelanggan',
                ':telepon' => $index === 0 ? '-' : '0812' . str_pad((string)(100000 + $index), 6, '0', STR_PAD_LEFT),
                ':email' => $index === 0 ? null : strtolower(str_replace(' ', '.', $nama)) . '@example.com',
            ]);
            $id = $pdo->lastInsertId();
        }
        $customerIds[] = (int)$id;
    }

    $sales = [
        [-6, 8, 'tunai', [['KODE001', 2], ['KODE003', 3], ['KODE007', 4]]],
        [-5, 11, 'qris', [['KODE002', 2], ['KODE004', 3], ['KODE005', 5]]],
        [-4, 6, 'debit', [['KODE001', 1], ['KODE008', 2]]],
        [-3, 15, 'tunai', [['KODE003', 4], ['KODE005', 10], ['KODE007', 6]]],
        [-2, 9, 'qris', [['KODE002', 2], ['KODE004', 4], ['KODE006', 3]]],
        [-1, 13, 'debit', [['KODE001', 2], ['KODE008', 3], ['KODE005', 8]]],
        [0, 18, 'tunai', [['KODE002', 3], ['KODE003', 5], ['KODE007', 10]]],
    ];

    $checkSale = $pdo->prepare("SELECT id FROM penjualan WHERE no_transaksi = :no");
    $insertSale = $pdo->prepare(
        "INSERT INTO penjualan (no_transaksi, user_id, customer_id, diskon, ppn, total_harga, total_bayar, kembalian, metode_pembayaran, tanggal_penjualan)
         VALUES (:no, 1, :customer, 0, :ppn, :total, :bayar, :kembalian, :metode, :tanggal)"
    );
    $insertSaleDetail = $pdo->prepare(
        "INSERT INTO detail_penjualan (penjualan_id, barang_id, jumlah, harga_satuan, diskon, subtotal)
         VALUES (:penjualan, :barang, :jumlah, :harga, 0, :subtotal)"
    );
    $getPrice = $pdo->prepare("SELECT harga_jual FROM barang WHERE id = :id");

    foreach ($sales as $index => $sale) {
        [$dayOffset, $transactionCount, $method, $items] = $sale;
        $date = (new DateTimeImmutable())->modify(($dayOffset >= 0 ? '+' : '') . $dayOffset . ' days')->format('Y-m-d');
        $noPrefix = 'SEEDTRX-' . $date;
        $grandTotal = 0;
        $saleDetails = [];

        foreach ($items as $item) {
            [$kode, $qty] = $item;
            $getPrice->execute([':id' => $productIds[$kode]]);
            $price = (float)$getPrice->fetchColumn();
            $subtotal = $price * $qty;
            $grandTotal += $subtotal;
            $saleDetails[] = [$productIds[$kode], $qty, $price, $subtotal];
        }

        $ppn = round($grandTotal * 0.10, 2);
        $grandTotalWithTax = round($grandTotal + $ppn, 2);
        $no = $noPrefix . '-' . str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT);
        $checkSale->execute([':no' => $no]);
        $saleId = $checkSale->fetchColumn();

        if (!$saleId) {
            $insertSale->execute([
                ':no' => $no,
                ':customer' => $customerIds[$index % count($customerIds)],
                ':ppn' => $ppn,
                ':total' => $grandTotalWithTax,
                ':bayar' => round($grandTotalWithTax / 1000) * 1000,
                ':kembalian' => (round($grandTotalWithTax / 1000) * 1000) - $grandTotalWithTax,
                ':metode' => $method,
                ':tanggal' => $date . ' ' . str_pad((string)(9 + $index), 2, '0', STR_PAD_LEFT) . ':30:00',
            ]);
            $saleId = (int)$pdo->lastInsertId();
            foreach ($saleDetails as $detail) {
                $insertSaleDetail->execute([
                    ':penjualan' => $saleId,
                    ':barang' => $detail[0],
                    ':jumlah' => $detail[1],
                    ':harga' => $detail[2],
                    ':subtotal' => $detail[3],
                ]);
            }
        }
    }

    $checkPurchase = $pdo->prepare("SELECT id FROM pembelian WHERE no_faktur = :no");
    $insertPurchase = $pdo->prepare(
        "INSERT INTO pembelian (no_faktur, vendor_id, user_id, total_harga, tanggal_pembelian, status)
         VALUES (:no, :vendor, 1, :total, :tanggal, 'completed')"
    );
    $insertPurchaseDetail = $pdo->prepare(
        "INSERT INTO detail_pembelian (pembelian_id, barang_id, jumlah, harga_satuan, subtotal)
         VALUES (:pembelian, :barang, :jumlah, :harga, :subtotal)"
    );
    $getBuyPrice = $pdo->prepare("SELECT harga_beli FROM barang WHERE id = :id");

    for ($i = 6; $i >= 0; $i--) {
        $date = (new DateTimeImmutable())->modify('-' . $i . ' days')->format('Y-m-d');
        $no = 'SEEDPBL-' . $date;
        $checkPurchase->execute([':no' => $no]);
        $purchaseId = $checkPurchase->fetchColumn();
        if ($purchaseId) {
            continue;
        }

        $selectedCodes = $i % 2 === 0
            ? [['KODE001', 10], ['KODE002', 12], ['KODE003', 15]]
            : [['KODE004', 10], ['KODE005', 30], ['KODE006', 20]];

        $total = 0;
        $details = [];
        foreach ($selectedCodes as $item) {
            [$kode, $qty] = $item;
            $getBuyPrice->execute([':id' => $productIds[$kode]]);
            $price = (float)$getBuyPrice->fetchColumn();
            $subtotal = $price * $qty;
            $total += $subtotal;
            $details[] = [$productIds[$kode], $qty, $price, $subtotal];
        }

        $insertPurchase->execute([
            ':no' => $no,
            ':vendor' => $vendorId,
            ':total' => $total,
            ':tanggal' => $date,
        ]);
        $purchaseId = (int)$pdo->lastInsertId();
        foreach ($details as $detail) {
            $insertPurchaseDetail->execute([
                ':pembelian' => $purchaseId,
                ':barang' => $detail[0],
                ':jumlah' => $detail[1],
                ':harga' => $detail[2],
                ':subtotal' => $detail[3],
            ]);
            $updateStock = $pdo->prepare("UPDATE barang SET stok = stok + :qty WHERE id = :id");
            $updateStock->execute([':qty' => $detail[1], ':id' => $detail[0]]);
        }
    }

    $pdo->commit();
    echo "Data dashboard berhasil ditambahkan.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Gagal: " . $e->getMessage() . "\n");
    exit(1);
}
