<?php
class Penjualan {
    private $conn;
    private $table_name = "penjualan";

    public $id;
    public $no_transaksi;
    public $user_id;
    public $customer_id;
    public $diskon;
    public $ppn;
    public $total_harga;
    public $total_bayar;
    public $kembalian;
    public $note;
    public $metode_pembayaran;
    public $tanggal_penjualan;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET no_transaksi=:no_transaksi, user_id=:user_id, customer_id=:customer_id, 
                      diskon=:diskon, ppn=:ppn, total_harga=:total_harga, 
                      total_bayar=:total_bayar, kembalian=:kembalian, note=:note,
                      metode_pembayaran=:metode_pembayaran";

        $stmt = $this->conn->prepare($query);

        $this->no_transaksi = htmlspecialchars(strip_tags($this->no_transaksi));
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->customer_id = !empty($this->customer_id) ? htmlspecialchars(strip_tags($this->customer_id)) : null;
        $this->diskon = htmlspecialchars(strip_tags($this->diskon));
        $this->ppn = htmlspecialchars(strip_tags($this->ppn));
        $this->total_harga = htmlspecialchars(strip_tags($this->total_harga));
        $this->total_bayar = htmlspecialchars(strip_tags($this->total_bayar));
        $this->kembalian = htmlspecialchars(strip_tags($this->kembalian));
        $this->note = !empty($this->note) ? htmlspecialchars(strip_tags($this->note)) : null;
        $this->metode_pembayaran = htmlspecialchars(strip_tags($this->metode_pembayaran ?? 'tunai'));

        $stmt->bindParam(':no_transaksi', $this->no_transaksi);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':customer_id', $this->customer_id);
        $stmt->bindParam(':diskon', $this->diskon);
        $stmt->bindParam(':ppn', $this->ppn);
        $stmt->bindParam(':total_harga', $this->total_harga);
        $stmt->bindParam(':total_bayar', $this->total_bayar);
        $stmt->bindParam(':kembalian', $this->kembalian);
        $stmt->bindParam(':note', $this->note);
        $stmt->bindParam(':metode_pembayaran', $this->metode_pembayaran);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT p.*, u.nama_lengkap as kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  ORDER BY p.tanggal_penjualan DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function readOne() {
        $query = "SELECT p.*, u.nama_lengkap as kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  WHERE p.id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->no_transaksi = $row['no_transaksi'];
            $this->user_id = $row['user_id'];
            $this->customer_id = $row['customer_id'];
            $this->diskon = $row['diskon'];
            $this->ppn = $row['ppn'];
            $this->total_harga = $row['total_harga'];
            $this->total_bayar = $row['total_bayar'];
            $this->kembalian = $row['kembalian'];
            $this->note = $row['note'];
            $this->metode_pembayaran = $row['metode_pembayaran'] ?? 'tunai';
            $this->tanggal_penjualan = $row['tanggal_penjualan'];
            return true;
        }
        return false;
    }

    public function readRecent($limit = 10) {
        $query = "SELECT p.*, u.nama_lengkap as kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  ORDER BY p.tanggal_penjualan DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    public function getDetailPenjualan($penjualan_id) {
        $query = "SELECT dp.*, o.nama_barang, o.kode_barang
                  FROM detail_penjualan dp
                  LEFT JOIN barang o ON dp.barang_id = o.id
                  WHERE dp.penjualan_id = :penjualan_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':penjualan_id', $penjualan_id);
        $stmt->execute();

        return $stmt;
    }

    public function getTotalPenjualanHari() {
        $query = "SELECT COALESCE(SUM(total_harga), 0) as total 
                  FROM " . $this->table_name . " 
                  WHERE DATE(tanggal_penjualan) = CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getTotalPenjualanBulan() {
        $query = "SELECT COALESCE(SUM(total_harga), 0) as total 
                  FROM " . $this->table_name . " 
                  WHERE MONTH(tanggal_penjualan) = MONTH(CURDATE()) 
                  AND YEAR(tanggal_penjualan) = YEAR(CURDATE())";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getTotalTransaksiHari() {
        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->table_name . " 
                  WHERE DATE(tanggal_penjualan) = CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getLaporanPenjualan($start_date, $end_date) {
        $query = "SELECT p.*, u.nama_lengkap as kasir
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.user_id = u.id
                  WHERE DATE(p.tanggal_penjualan) BETWEEN :start_date AND :end_date
                  ORDER BY p.tanggal_penjualan DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    /** Ringkasan penjualan per hari untuk grafik (termasuk hari tanpa transaksi). */
    public function getPenjualanHarian($days = 7) {
        $days = max(1, min(30, (int)$days));
        $start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $query = "SELECT DATE(tanggal_penjualan) AS tanggal,
                         COALESCE(SUM(total_harga), 0) AS total,
                         COUNT(*) AS transaksi
                  FROM " . $this->table_name . "
                  WHERE DATE(tanggal_penjualan) BETWEEN :start AND CURDATE()
                  GROUP BY DATE(tanggal_penjualan)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start', $start);
        $stmt->execute();

        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[$row['tanggal']] = $row;
        }

        $nama_hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $nama_bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $result = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime('-' . $i . ' days'));
            $row = $rows[$date] ?? ['total' => 0, 'transaksi' => 0];
            $result[] = [
                'tanggal' => $date,
                'label' => $nama_hari[(int)date('w', strtotime($date))],
                'full' => date('d', strtotime($date)) . ' ' . $nama_bulan[(int)date('n', strtotime($date)) - 1],
                'total' => (float)$row['total'],
                'transaksi' => (int)$row['transaksi'],
            ];
        }
        return $result;
    }

    /** Komposisi metode pembayaran pada bulan berjalan. */
    public function getMetodePembayaranBulanIni() {
        $query = "SELECT metode_pembayaran AS metode, COUNT(*) AS jumlah,
                         COALESCE(SUM(total_harga), 0) AS total
                  FROM " . $this->table_name . "
                  WHERE MONTH(tanggal_penjualan) = MONTH(CURDATE())
                    AND YEAR(tanggal_penjualan) = YEAR(CURDATE())
                  GROUP BY metode_pembayaran
                  ORDER BY total DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Barang paling laris pada bulan berjalan. */
    public function getTopBarangBulanIni($limit = 5) {
        $limit = max(1, min(10, (int)$limit));
        $query = "SELECT b.nama_barang, SUM(dp.jumlah) AS qty, SUM(dp.subtotal) AS total
                  FROM detail_penjualan dp
                  INNER JOIN " . $this->table_name . " p ON dp.penjualan_id = p.id
                  INNER JOIN barang b ON dp.barang_id = b.id
                  WHERE MONTH(p.tanggal_penjualan) = MONTH(CURDATE())
                    AND YEAR(p.tanggal_penjualan) = YEAR(CURDATE())
                  GROUP BY b.id, b.nama_barang
                  ORDER BY qty DESC
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Total penjualan dan jumlah transaksi pada rentang tanggal tertentu. */
    public function getTotalPenjualanRange($start_date, $end_date) {
        $query = "SELECT COALESCE(SUM(total_harga), 0) AS total, COUNT(*) AS transaksi
                  FROM " . $this->table_name . "
                  WHERE DATE(tanggal_penjualan) BETWEEN :start_date AND :end_date";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function generateNoTransaksi() {
        // Gunakan MAX(id) alih-alih COUNT(*) agar nomor tidak terpakai ulang
        // ketika ada transaksi yang dihapus. Cek juga nomor yang sudah ada
        // supaya tidak bentrok dengan data lama.
        $row = $this->conn->query("SELECT COALESCE(MAX(id), 0) AS max_id FROM " . $this->table_name)->fetch(PDO::FETCH_ASSOC);
        $sequence = (int)$row['max_id'] + 1;
        $prefix = 'TRX' . date('Ymd');

        $check = $this->conn->prepare("SELECT COUNT(*) FROM " . $this->table_name . " WHERE no_transaksi = :no");
        do {
            $no_transaksi = $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $check->execute([':no' => $no_transaksi]);
            if ((int)$check->fetchColumn() === 0) {
                return $no_transaksi;
            }
            $sequence++;
        } while (true);
    }
}
?>
