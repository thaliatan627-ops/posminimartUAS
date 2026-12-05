<?php
class Barang {
    private $conn;
    private $table_name = "barang";

    public $id;
    public $kode_barang;
    public $nama_barang;
    public $kategori_id;
    public $satuan;
    public $harga_beli;
    public $harga_jual;
    public $diskon;
    public $stok;
    public $stok_minimum;
    public $tanggal_expired;
    public $deskripsi;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET kode_barang=:kode_barang, nama_barang=:nama_barang, kategori_id=:kategori_id, 
                      satuan=:satuan, harga_beli=:harga_beli, harga_jual=:harga_jual, 
                      diskon=:diskon, stok=:stok, stok_minimum=:stok_minimum, tanggal_expired=:tanggal_expired, 
                      deskripsi=:deskripsi";

        $stmt = $this->conn->prepare($query);

        $this->kode_barang = htmlspecialchars(strip_tags($this->kode_barang));
        $this->nama_barang = htmlspecialchars(strip_tags($this->nama_barang));
        $this->kategori_id = htmlspecialchars(strip_tags($this->kategori_id));
        $this->satuan = htmlspecialchars(strip_tags($this->satuan));
        $this->harga_beli = htmlspecialchars(strip_tags($this->harga_beli));
        $this->harga_jual = htmlspecialchars(strip_tags($this->harga_jual));
        $this->diskon = htmlspecialchars(strip_tags($this->diskon));
        $this->stok = htmlspecialchars(strip_tags($this->stok));
        $this->stok_minimum = htmlspecialchars(strip_tags($this->stok_minimum));
        $this->tanggal_expired = htmlspecialchars(strip_tags((string)$this->tanggal_expired));
        if ($this->tanggal_expired === '') { $this->tanggal_expired = null; }
        $this->deskripsi = htmlspecialchars(strip_tags($this->deskripsi));

        $stmt->bindParam(':kode_barang', $this->kode_barang);
        $stmt->bindParam(':nama_barang', $this->nama_barang);
        $stmt->bindParam(':kategori_id', $this->kategori_id);
        $stmt->bindParam(':satuan', $this->satuan);
        $stmt->bindParam(':harga_beli', $this->harga_beli);
        $stmt->bindParam(':harga_jual', $this->harga_jual);
        $stmt->bindParam(':diskon', $this->diskon);
        $stmt->bindParam(':stok', $this->stok);
        $stmt->bindParam(':stok_minimum', $this->stok_minimum);
        $stmt->bindParam(':tanggal_expired', $this->tanggal_expired);
        $stmt->bindParam(':deskripsi', $this->deskripsi);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT o.*, k.nama_kategori 
                  FROM " . $this->table_name . " o
                  LEFT JOIN kategori_barang k ON o.kategori_id = k.id
                  ORDER BY o.nama_barang";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function readOne() {
        $query = "SELECT o.*, k.nama_kategori 
                  FROM " . $this->table_name . " o
                  LEFT JOIN kategori_barang k ON o.kategori_id = k.id
                  WHERE o.id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->kode_barang = $row['kode_barang'];
            $this->nama_barang = $row['nama_barang'];
            $this->kategori_id = $row['kategori_id'];
            $this->satuan = $row['satuan'];
            $this->harga_beli = $row['harga_beli'];
            $this->harga_jual = $row['harga_jual'];
            $this->diskon = $row['diskon'];
            $this->stok = $row['stok'];
            $this->stok_minimum = $row['stok_minimum'];
            $this->tanggal_expired = $row['tanggal_expired'];
            $this->deskripsi = $row['deskripsi'];
            return true;
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET kode_barang=:kode_barang, nama_barang=:nama_barang, kategori_id=:kategori_id, 
                      satuan=:satuan, harga_beli=:harga_beli, harga_jual=:harga_jual, 
                      diskon=:diskon, stok=:stok, stok_minimum=:stok_minimum, tanggal_expired=:tanggal_expired, 
                      deskripsi=:deskripsi
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->kode_barang = htmlspecialchars(strip_tags($this->kode_barang));
        $this->nama_barang = htmlspecialchars(strip_tags($this->nama_barang));
        $this->kategori_id = htmlspecialchars(strip_tags($this->kategori_id));
        $this->satuan = htmlspecialchars(strip_tags($this->satuan));
        $this->harga_beli = htmlspecialchars(strip_tags($this->harga_beli));
        $this->harga_jual = htmlspecialchars(strip_tags($this->harga_jual));
        $this->diskon = htmlspecialchars(strip_tags($this->diskon));
        $this->stok = htmlspecialchars(strip_tags($this->stok));
        $this->stok_minimum = htmlspecialchars(strip_tags($this->stok_minimum));
        $this->tanggal_expired = htmlspecialchars(strip_tags((string)$this->tanggal_expired));
        if ($this->tanggal_expired === '') { $this->tanggal_expired = null; }
        $this->deskripsi = htmlspecialchars(strip_tags($this->deskripsi));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bindParam(':kode_barang', $this->kode_barang);
        $stmt->bindParam(':nama_barang', $this->nama_barang);
        $stmt->bindParam(':kategori_id', $this->kategori_id);
        $stmt->bindParam(':satuan', $this->satuan);
        $stmt->bindParam(':harga_beli', $this->harga_beli);
        $stmt->bindParam(':harga_jual', $this->harga_jual);
        $stmt->bindParam(':diskon', $this->diskon);
        $stmt->bindParam(':stok', $this->stok);
        $stmt->bindParam(':stok_minimum', $this->stok_minimum);
        $stmt->bindParam(':tanggal_expired', $this->tanggal_expired);
        $stmt->bindParam(':deskripsi', $this->deskripsi);
        $stmt->bindParam(':id', $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(':id', $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function updateStok($barang_id, $jumlah) {
        $query = "UPDATE " . $this->table_name . " SET stok = stok + :jumlah WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':jumlah', $jumlah);
        $stmt->bindParam(':id', $barang_id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getTotalbarang() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getbarangExpired() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE tanggal_expired <= CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getStokMinimum() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE stok <= stok_minimum";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    /** Ringkasan stok untuk kartu/grafik dashboard. */
    public function getStockSummary() {
        $query = "SELECT
                    COUNT(*) AS total_item,
                    COALESCE(SUM(stok), 0) AS total_stok,
                    SUM(CASE WHEN stok <= 0 THEN 1 ELSE 0 END) AS stok_habis,
                    SUM(CASE WHEN stok > 0 AND stok <= stok_minimum THEN 1 ELSE 0 END) AS stok_menipis,
                    SUM(CASE WHEN stok > stok_minimum THEN 1 ELSE 0 END) AS stok_aman,
                    SUM(CASE WHEN tanggal_expired IS NOT NULL AND tanggal_expired < CURDATE() THEN 1 ELSE 0 END) AS kadaluarsa,
                    SUM(CASE WHEN tanggal_expired IS NOT NULL AND tanggal_expired BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS hampir_expired
                  FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Barang yang perlu perhatian (stok habis/menipis atau hampir expired). */
    public function getBarangPerluPerhatian($limit = 5) {
        $limit = max(1, min(10, (int)$limit));
        $query = "SELECT id, kode_barang, nama_barang, stok, stok_minimum, tanggal_expired,
                    CASE
                        WHEN stok <= 0 THEN 'Stok habis'
                        WHEN stok <= stok_minimum THEN 'Stok menipis'
                        WHEN tanggal_expired IS NOT NULL AND tanggal_expired < CURDATE() THEN 'Kadaluarsa'
                        WHEN tanggal_expired IS NOT NULL AND tanggal_expired BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Hampir expired'
                        ELSE 'Perhatian'
                    END AS status_label,
                    CASE
                        WHEN stok <= 0 THEN 'danger'
                        WHEN tanggal_expired IS NOT NULL AND tanggal_expired < CURDATE() THEN 'danger'
                        WHEN stok <= stok_minimum THEN 'warning'
                        ELSE 'warning'
                    END AS status_tone
                  FROM " . $this->table_name . "
                  WHERE stok <= stok_minimum
                     OR (tanggal_expired IS NOT NULL AND tanggal_expired <= DATE_ADD(CURDATE(), INTERVAL 30 DAY))
                  ORDER BY (stok <= 0) DESC, (tanggal_expired IS NOT NULL AND tanggal_expired < CURDATE()) DESC, stok ASC, tanggal_expired ASC
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search($keyword) {
        $query = "SELECT o.*, k.nama_kategori 
                  FROM " . $this->table_name . " o
                  LEFT JOIN kategori_barang k ON o.kategori_id = k.id
                  WHERE o.nama_barang LIKE :keyword_nama OR o.kode_barang LIKE :keyword_kode
                  ORDER BY o.nama_barang";

        $stmt = $this->conn->prepare($query);
        $keyword = "%{$keyword}%";
        $stmt->bindParam(':keyword_nama', $keyword);
        $stmt->bindParam(':keyword_kode', $keyword);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Menyesuaikan stok secara aman. Penyesuaian yang membuat stok negatif akan ditolak.
     * Mengembalikan true bila baris berhasil diubah.
     */
    public function adjustStok($barang_id, $adjustment) {
        $query = "UPDATE " . $this->table_name . "
                  SET stok = stok + :adjustment
                  WHERE id = :id AND stok + :adjustment_check >= 0";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':adjustment', $adjustment, PDO::PARAM_INT);
        $stmt->bindParam(':adjustment_check', $adjustment, PDO::PARAM_INT);
        $stmt->bindParam(':id', $barang_id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() === 1;
    }
}
?>
