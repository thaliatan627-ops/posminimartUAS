<?php
require_once 'config/config.php';
requireLogin();

require_once 'models/User.php';
require_once 'models/Barang.php';
require_once 'models/Penjualan.php';
require_once 'models/Pembelian.php';

$database = new Database();
$db = $database->getConnection();

$role = $_SESSION['user_role'];
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');
$last_month_start = date('Y-m-01', strtotime('first day of last month'));
$last_month_end = date('Y-m-t', strtotime('last day of last month'));
$nama_bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$bulan_ini = $nama_bulan[(int)date('n') - 1] . ' ' . date('Y');

function pctChange($current, $previous) {
    $current = (float)$current;
    $previous = (float)$previous;
    if ($previous == 0.0) {
        return $current > 0 ? 100.0 : 0.0;
    }
    return (($current - $previous) / $previous) * 100;
}
function trendMeta($pct) {
    if ($pct > 0) return ['class' => 'up', 'label' => '▲ ' . number_format($pct, 1, ',', '.') . '%'];
    if ($pct < 0) return ['class' => 'down', 'label' => '▼ ' . number_format(abs($pct), 1, ',', '.') . '%'];
    return ['class' => 'flat', 'label' => '● 0%'];
}
function rupiahShort($n) {
    $n = (float)$n;
    if (abs($n) >= 1000000000) return 'Rp ' . number_format($n / 1000000000, 1, ',', '.') . 'M';
    if (abs($n) >= 1000000) return 'Rp ' . number_format($n / 1000000, 1, ',', '.') . 'jt';
    if (abs($n) >= 1000) return 'Rp ' . number_format($n / 1000, 1, ',', '.') . 'rb';
    return 'Rp ' . number_format($n, 0, ',', '.');
}

$sales_daily = [];
$payment_mix = [];
$top_products = [];
$purchase_daily = [];
$top_vendors = [];
$stock_summary = null;
$attention_items = [];
$recent_penjualan = [];
$recent_pembelian = [];
$total_penjualan_hari = 0; $total_penjualan_kemarin = 0; $total_penjualan_bulan = 0; $total_penjualan_bulan_lalu = 0;
$total_transaksi_hari = 0; $total_transaksi_kemarin = 0;
$total_pembelian_bulan = 0; $total_pembelian_bulan_lalu = 0;
$total_barang = 0; $stok_minimum = 0;

if ($role === 'admin' || $role === 'kasir') {
    $penjualan = new Penjualan($db);
    $total_penjualan_hari = (float)$penjualan->getTotalPenjualanHari();
    $total_penjualan_bulan = (float)$penjualan->getTotalPenjualanBulan();
    $total_transaksi_hari = (int)$penjualan->getTotalTransaksiHari();
    $today_stats = $penjualan->getTotalPenjualanRange($today, $today);
    $yesterday_stats = $penjualan->getTotalPenjualanRange($yesterday, $yesterday);
    $month_stats = $penjualan->getTotalPenjualanRange($month_start, $today);
    $last_month_stats = $penjualan->getTotalPenjualanRange($last_month_start, $last_month_end);
    $total_penjualan_kemarin = (float)($yesterday_stats['total'] ?? 0);
    $total_transaksi_kemarin = (int)($yesterday_stats['transaksi'] ?? 0);
    $total_penjualan_bulan_lalu = (float)($last_month_stats['total'] ?? 0);
    $sales_daily = $penjualan->getPenjualanHarian(7);
    $payment_mix = $penjualan->getMetodePembayaranBulanIni();
    $top_products = $penjualan->getTopBarangBulanIni(5);
    $stmt = $penjualan->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { $recent_penjualan[] = $row; }
}

if ($role === 'admin' || $role === 'gudang') {
    $barang = new Barang($db);
    $pembelian = new Pembelian($db);
    $total_barang = (int)$barang->getTotalbarang();
    $stok_minimum = (int)$barang->getStokMinimum();
    $stock_summary = $barang->getStockSummary();
    $attention_items = $barang->getBarangPerluPerhatian(6);
    $total_pembelian_bulan = (float)$pembelian->getTotalPembelianBulan();
    $last_purchase = $pembelian->getTotalPembelianRange($last_month_start, $last_month_end);
    $total_pembelian_bulan_lalu = (float)($last_purchase['total'] ?? 0);
    $purchase_daily = $pembelian->getPembelianHarian(7);
    $top_vendors = $pembelian->getTopVendorBulanIni(5);
    $stmt = $pembelian->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { $recent_pembelian[] = $row; }
}

$sales_trend = trendMeta(pctChange($total_penjualan_hari, $total_penjualan_kemarin));
$trx_trend = trendMeta(pctChange($total_transaksi_hari, $total_transaksi_kemarin));
$month_sales_trend = trendMeta(pctChange($total_penjualan_bulan, $total_penjualan_bulan_lalu));
$month_purchase_trend = trendMeta(pctChange($total_pembelian_bulan, $total_pembelian_bulan_lalu));

$max_sales = 0.0;
foreach ($sales_daily as $d) { $max_sales = max($max_sales, (float)$d['total']); }
$max_sales = $max_sales > 0 ? $max_sales : 1;
$max_compare = 0.0;
foreach ($sales_daily as $i => $d) {
    $max_compare = max($max_compare, (float)$d['total'], (float)($purchase_daily[$i]['total'] ?? 0));
}
$max_compare = $max_compare > 0 ? $max_compare : 1;
$payment_total = 0.0;
foreach ($payment_mix as $p) { $payment_total += (float)$p['total']; }
$payment_colors = ['tunai' => '#27ae60', 'qris' => '#3498db', 'debit' => '#f39c12', 'transfer' => '#8e44ad'];
$payment_labels = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit', 'transfer' => 'Transfer'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .dash-header { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:20px; flex-wrap:wrap; }
        .dash-header h2 { margin:0; color:#2c3e50; font-size:24px; }
        .dash-header p { margin:4px 0 0; color:#7f8c8d; }
        .dash-date { background:#fff; padding:10px 14px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,.06); color:#555; font-size:14px; }
        .stat-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:18px; margin-bottom:24px; }
        .stat-card { background:#fff; border-radius:14px; padding:20px; box-shadow:0 4px 14px rgba(0,0,0,.06); border:1px solid #eef2f6; }
        .stat-top { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; }
        .stat-label { color:#6b7c8d; font-size:13px; font-weight:600; text-transform:uppercase; letter-spacing:.3px; }
        .stat-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px; }
        .stat-icon.blue{background:#eaf4ff;color:#3498db;} .stat-icon.green{background:#eaf8f0;color:#27ae60;} .stat-icon.orange{background:#fff6e6;color:#f39c12;} .stat-icon.red{background:#fdeceb;color:#e74c3c;} .stat-icon.purple{background:#f3efff;color:#8e44ad;}
        .stat-value { margin-top:14px; font-size:28px; font-weight:700; color:#2c3e50; line-height:1.2; }
        .stat-meta { margin-top:10px; font-size:12px; color:#7f8c8d; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .trend { padding:3px 8px; border-radius:999px; font-weight:600; }
        .trend.up { background:#eaf8f0; color:#1f9d55; }
        .trend.down { background:#fdeceb; color:#e74c3c; }
        .trend.flat { background:#f3f5f7; color:#7f8c8d; }
        .panel-grid { display:grid; grid-template-columns:2fr 1fr; gap:20px; margin-bottom:24px; }
        .panel-grid.equal { grid-template-columns:1fr 1fr; }
        .panel { background:#fff; border-radius:14px; box-shadow:0 4px 14px rgba(0,0,0,.06); border:1px solid #eef2f6; overflow:hidden; }
        .panel-head { padding:18px 20px; border-bottom:1px solid #eef2f6; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
        .panel-title { margin:0; font-size:16px; color:#2c3e50; font-weight:700; }
        .panel-sub { margin:4px 0 0; font-size:12px; color:#7f8c8d; }
        .panel-body { padding:20px; }
        .chart-wrap { width:100%; overflow-x:auto; }
        .bar-chart { display:flex; align-items:flex-end; gap:14px; min-height:260px; padding-top:10px; }
        .bar-col { flex:1; min-width:52px; text-align:center; }
        .bar-track { height:200px; background:linear-gradient(180deg,#f8fbff 0%,#f2f6fa 100%); border-radius:10px; display:flex; align-items:flex-end; justify-content:center; padding:6px; position:relative; }
        .bar { width:100%; max-width:44px; min-height:4px; border-radius:8px 8px 4px 4px; background:linear-gradient(180deg,#5fa8f5 0%,#2f80ed 100%); position:relative; transition:height .3s ease; }
        .bar.alt { background:linear-gradient(180deg,#7ed9a4 0%,#27ae60 100%); }
        .bar-val { font-size:11px; color:#5f6f7f; margin-bottom:8px; min-height:16px; white-space:nowrap; }
        .bar-label { margin-top:10px; font-size:12px; color:#5f6f7f; font-weight:600; }
        .bar-sub { font-size:11px; color:#95a5a6; margin-top:2px; }
        .legend { display:flex; gap:14px; flex-wrap:wrap; font-size:12px; color:#5f6f7f; }
        .legend span { display:inline-flex; align-items:center; gap:6px; }
        .dot { width:10px; height:10px; border-radius:3px; display:inline-block; }
        .donut-wrap { display:flex; gap:20px; align-items:center; flex-wrap:wrap; }
        .donut { width:180px; height:180px; border-radius:50%; position:relative; margin:0 auto; flex:0 0 auto; }
        .donut::after { content:''; position:absolute; inset:28px; background:#fff; border-radius:50%; box-shadow:inset 0 0 0 1px #eef2f6; }
        .donut-center { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; flex-direction:column; z-index:1; text-align:center; padding:20px; }
        .donut-center strong { font-size:18px; color:#2c3e50; }
        .donut-center span { font-size:11px; color:#7f8c8d; margin-top:4px; }
        .legend-list { flex:1; min-width:180px; display:flex; flex-direction:column; gap:10px; }
        .legend-row { display:flex; justify-content:space-between; gap:10px; align-items:center; font-size:13px; }
        .legend-row .left { display:flex; align-items:center; gap:8px; color:#4f5f6f; }
        .legend-row .right { color:#2c3e50; font-weight:600; white-space:nowrap; }
        .hbar { margin-bottom:14px; }
        .hbar:last-child { margin-bottom:0; }
        .hbar-top { display:flex; justify-content:space-between; gap:10px; font-size:13px; margin-bottom:6px; }
        .hbar-name { color:#34495e; font-weight:500; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .hbar-val { color:#7f8c8d; white-space:nowrap; }
        .hbar-track { height:10px; background:#edf2f7; border-radius:999px; overflow:hidden; }
        .hbar-fill { height:100%; border-radius:999px; background:linear-gradient(90deg,#667eea,#4e9af1); }
        .hbar-fill.green { background:linear-gradient(90deg,#2ecc71,#27ae60); }
        .empty-state { padding:28px 16px; text-align:center; color:#7f8c8d; background:#fafcfd; border:1px dashed #dbe5ee; border-radius:12px; }
        .empty-state small { display:block; margin-top:6px; color:#95a5a6; }
        .quick-actions { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:12px; }
        .quick-action { display:flex; align-items:center; gap:12px; padding:14px 16px; background:#f8fafc; border:1px solid #e9eef3; border-radius:12px; color:#2c3e50; text-decoration:none; font-weight:600; }
        .quick-action:hover { background:#f0f6ff; border-color:#cfe2ff; transform:translateY(-1px); }
        .qa-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; }
        .table-compact th, .table-compact td { padding:12px 14px; }
        .status-pill { display:inline-block; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:700; }
        .status-pill.danger { background:#fdeceb; color:#d63031; }
        .status-pill.warning { background:#fff6df; color:#c27a00; }
        .status-pill.success { background:#eaf8f0; color:#1f9d55; }
        .compare-bars { display:flex; gap:8px; align-items:flex-end; height:200px; }
        .compare-col { flex:1; min-width:56px; text-align:center; }
        .compare-track { height:180px; display:flex; align-items:flex-end; justify-content:center; gap:6px; background:linear-gradient(180deg,#f8fbff 0%,#f2f6fa 100%); border-radius:10px; padding:6px; }
        .compare-bar { width:18px; min-height:4px; border-radius:6px 6px 3px 3px; }
        .compare-bar.sales { background:linear-gradient(180deg,#5fa8f5,#2f80ed); }
        .compare-bar.purchase { background:linear-gradient(180deg,#f7c56a,#f39c12); }
        @media (max-width: 1100px) { .panel-grid, .panel-grid.equal { grid-template-columns:1fr; } }
        @media (max-width: 700px) { .stat-value { font-size:24px; } .bar-chart { min-height:220px; } .bar-track,.compare-track { height:160px; } .compare-bars { height:180px; } }
    </style>
</head>
<body>
    <div class="main-container">
        <?php require_once 'sidebar.php'; ?>
        <main class="main-content">
            <header class="top-nav">
                <h1>Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?></div>
                    <div class="user-details">
                        <div class="user-name"><?php echo e($_SESSION['nama_lengkap']); ?></div>
                        <div class="user-role"><?php echo e(ucfirst($_SESSION['user_role'])); ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <div class="dash-header">
                    <div>
                        <h2>Selamat datang, <?php echo e($_SESSION['nama_lengkap']); ?> 👋</h2>
                        <p>Ringkasan operasional minimart Anda untuk hari ini.</p>
                    </div>
                    <div class="dash-date">📅 <?php echo date('d/m/Y'); ?> &nbsp;|&nbsp; Periode: <?php echo e($bulan_ini); ?></div>
                </div>
                <!-- Kartu statistik -->
                <div class="stat-grid">
                    <?php if ($role === 'admin' || $role === 'kasir'): ?>
                    <div class="stat-card">
                        <div class="stat-top">
                            <div>
                                <div class="stat-label">Penjualan Hari Ini</div>
                                <div class="stat-value"><?php echo formatCurrency($total_penjualan_hari); ?></div>
                            </div>
                            <div class="stat-icon green">💰</div>
                        </div>
                        <div class="stat-meta">
                            <span class="trend <?php echo $sales_trend['class']; ?>"><?php echo $sales_trend['label']; ?></span>
                            <span>vs kemarin (<?php echo formatCurrency($total_penjualan_kemarin); ?>)</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-top">
                            <div>
                                <div class="stat-label">Transaksi Hari Ini</div>
                                <div class="stat-value"><?php echo number_format($total_transaksi_hari, 0, ',', '.'); ?></div>
                            </div>
                            <div class="stat-icon blue">🧾</div>
                        </div>
                        <div class="stat-meta">
                            <span class="trend <?php echo $trx_trend['class']; ?>"><?php echo $trx_trend['label']; ?></span>
                            <span>vs kemarin (<?php echo (int)$total_transaksi_kemarin; ?> transaksi)</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin'): ?>
                    <div class="stat-card">
                        <div class="stat-top">
                            <div>
                                <div class="stat-label">Penjualan Bulan Ini</div>
                                <div class="stat-value"><?php echo rupiahShort($total_penjualan_bulan); ?></div>
                            </div>
                            <div class="stat-icon purple">📈</div>
                        </div>
                        <div class="stat-meta">
                            <span class="trend <?php echo $month_sales_trend['class']; ?>"><?php echo $month_sales_trend['label']; ?></span>
                            <span>vs bulan lalu</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-top">
                            <div>
                                <div class="stat-label">Pembelian Bulan Ini</div>
                                <div class="stat-value"><?php echo rupiahShort($total_pembelian_bulan); ?></div>
                            </div>
                            <div class="stat-icon orange">📦</div>
                        </div>
                        <div class="stat-meta">
                            <span class="trend <?php echo $month_purchase_trend['class']; ?>"><?php echo $month_purchase_trend['label']; ?></span>
                            <span>vs bulan lalu</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'gudang'): ?>
                    <div class="stat-card">
                        <div class="stat-top">
                            <div>
                                <div class="stat-label">Pembelian Bulan Ini</div>
                                <div class="stat-value"><?php echo rupiahShort($total_pembelian_bulan); ?></div>
                            </div>
                            <div class="stat-icon orange">📦</div>
                        </div>
                        <div class="stat-meta">
                            <span class="trend <?php echo $month_purchase_trend['class']; ?>"><?php echo $month_purchase_trend['label']; ?></span>
                            <span>vs bulan lalu</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin' || $role === 'gudang'): ?>
                    <div class="stat-card">
                        <div class="stat-top">
                            <div>
                                <div class="stat-label">Total Barang</div>
                                <div class="stat-value"><?php echo number_format($total_barang, 0, ',', '.'); ?></div>
                            </div>
                            <div class="stat-icon blue">🛒</div>
                        </div>
                        <div class="stat-meta">
                            <span class="trend <?php echo ((int)$stok_minimum > 0 ? 'down' : 'up'); ?>"><?php echo (int)$stok_minimum; ?> perlu restock</span>
                            <span>stok menipis / habis</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-top">
                            <div>
                                <div class="stat-label">Perlu Perhatian</div>
                                <div class="stat-value"><?php echo (int)($stock_summary['stok_habis'] ?? 0) + (int)($stock_summary['kadaluarsa'] ?? 0); ?></div>
                            </div>
                            <div class="stat-icon red">⚠️</div>
                        </div>
                        <div class="stat-meta">
                            <span class="trend flat"><?php echo (int)($stock_summary['hampir_expired'] ?? 0); ?> hampir expired</span>
                            <span>30 hari ke depan</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <!-- Aksi cepat -->
                <div class="panel" style="margin-bottom:24px;">
                    <div class="panel-head">
                        <div>
                            <h3 class="panel-title">Aksi Cepat</h3>
                            <p class="panel-sub">Pintasan untuk aktivitas yang paling sering dilakukan.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="quick-actions">
                            <?php if ($role === 'admin' || $role === 'kasir'): ?>
                            <a class="quick-action" href="penjualan.php"><span class="qa-icon" style="background:#eaf8f0;color:#27ae60;">🛍️</span> Transaksi Baru</a>
                            <a class="quick-action" href="laporan_penjualan.php"><span class="qa-icon" style="background:#eaf4ff;color:#3498db;">📊</span> Laporan Penjualan</a>
                            <?php endif; ?>
                            <?php if ($role === 'admin' || $role === 'gudang'): ?>
                            <a class="quick-action" href="pembelian.php"><span class="qa-icon" style="background:#fff6e6;color:#f39c12;">📦</span> Pembelian Barang</a>
                            <a class="quick-action" href="stok.php"><span class="qa-icon" style="background:#f3efff;color:#8e44ad;">🔧</span> Sesuaikan Stok</a>
                            <?php endif; ?>
                            <?php if ($role === 'admin'): ?>
                            <a class="quick-action" href="barang.php"><span class="qa-icon" style="background:#eaf4ff;color:#3498db;">🏷️</span> Data Barang</a>
                            <a class="quick-action" href="users.php"><span class="qa-icon" style="background:#fdeceb;color:#e74c3c;">👥</span> Manajemen User</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php if ($role === 'admin' || $role === 'kasir'): ?>
                <div class="panel-grid">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Penjualan 7 Hari Terakhir</h3>
                                <p class="panel-sub">Total omzet per hari (termasuk hari tanpa transaksi).</p>
                            </div>
                            <div class="legend"><span><i class="dot" style="background:#2f80ed;"></i> Omzet</span></div>
                        </div>
                        <div class="panel-body">
                            <?php if (empty($sales_daily)): ?>
                                <div class="empty-state">Belum ada data penjualan.<small>Transaksi pertama Anda akan muncul di sini.</small></div>
                            <?php else: ?>
                            <div class="bar-chart">
                                <?php foreach ($sales_daily as $day): $pct = ((float)$day['total'] / $max_sales) * 100; ?>
                                <div class="bar-col" title="<?php echo e($day['tanggal'] . ' · ' . (int)$day['transaksi'] . ' transaksi'); ?>">
                                    <div class="bar-val"><?php echo ((float)$day['total'] > 0 ? e(rupiahShort($day['total'])) : '-'); ?></div>
                                    <div class="bar-track"><div class="bar" style="height:<?php echo number_format(max($pct, 2), 1, '.', ''); ?>%;"></div></div>
                                    <div class="bar-label"><?php echo e($day['label']); ?></div>
                                    <div class="bar-sub"><?php echo (int)$day['transaksi']; ?> trx</div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Metode Pembayaran</h3>
                                <p class="panel-sub">Komposisi transaksi bulan <?php echo e($bulan_ini); ?>.</p>
                            </div>
                        </div>
                        <div class="panel-body">
                            <?php if ($payment_total <= 0 || empty($payment_mix)): ?>
                                <div class="empty-state">Belum ada transaksi bulan ini.<small>Diagram akan tampil setelah ada penjualan.</small></div>
                            <?php else:
                                $r = 70; $c = 2 * M_PI * $r; $offset = 0.0; $segments = '';
                                foreach ($payment_mix as $p):
                                    $method = (string)$p['metode'];
                                    $share = (float)$p['total'] / $payment_total;
                                    $dash = $share * $c;
                                    $color = $payment_colors[$method] ?? '#95a5a6';
                                    $label = $payment_labels[$method] ?? ucfirst($method);
                                    $segments .= '<circle cx="90" cy="90" r="' . $r . '" fill="none" stroke="' . $color . '" stroke-width="26" stroke-dasharray="' . number_format($dash, 2, '.', '') . ' ' . number_format($c - $dash, 2, '.', '') . '" stroke-dashoffset="' . number_format(-$offset, 2, '.', '') . '" transform="rotate(-90 90 90)"><title>' . e($label . ': ' . formatCurrency($p['total']) . ' (' . number_format($share * 100, 1, ',', '.') . '%)') . '</title></circle>';
                                    $offset += $dash;
                                endforeach;
                            ?>
                            <div class="donut-wrap">
                                <svg class="donut" viewBox="0 0 180 180" role="img" aria-label="Diagram metode pembayaran" style="padding:0;background:transparent;">
                                    <circle cx="90" cy="90" r="70" fill="none" stroke="#edf2f7" stroke-width="26"></circle>
                                    <?php echo $segments; ?>
                                    <text x="90" y="86" text-anchor="middle" font-size="20" font-weight="700" fill="#2c3e50"><?php echo number_format(array_sum(array_column($payment_mix, 'jumlah')), 0, ',', '.'); ?></text>
                                    <text x="90" y="105" text-anchor="middle" font-size="11" fill="#7f8c8d">transaksi</text>
                                </svg>
                                <div class="legend-list">
                                    <?php foreach ($payment_mix as $p):
                                        $method = (string)$p['metode'];
                                        $share = ((float)$p['total'] / $payment_total) * 100;
                                    ?>
                                    <div class="legend-row">
                                        <span class="left"><i class="dot" style="background:<?php echo e($payment_colors[$method] ?? '#95a5a6'); ?>;"></i> <?php echo e($payment_labels[$method] ?? ucfirst($method)); ?></span>
                                        <span class="right"><?php echo number_format($share, 1, ',', '.'); ?>% <small style="color:#95a5a6;font-weight:400;">(<?php echo (int)$p['jumlah']; ?>)</small></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($role === 'admin'): ?>
                <div class="panel-grid equal">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Penjualan vs Pembelian (7 Hari)</h3>
                                <p class="panel-sub">Perbandingan omzet masuk dan pembelian selesai.</p>
                            </div>
                            <div class="legend">
                                <span><i class="dot" style="background:#2f80ed;"></i> Penjualan</span>
                                <span><i class="dot" style="background:#f39c12;"></i> Pembelian</span>
                            </div>
                        </div>
                        <div class="panel-body">
                            <div class="chart-wrap">
                                <div class="compare-bars">
                                    <?php foreach ($sales_daily as $i => $day):
                                        $sales_val = (float)$day['total'];
                                        $purchase_val = (float)($purchase_daily[$i]['total'] ?? 0);
                                        $sales_h = max(($sales_val / $max_compare) * 100, $sales_val > 0 ? 3 : 2);
                                        $purchase_h = max(($purchase_val / $max_compare) * 100, $purchase_val > 0 ? 3 : 2);
                                    ?>
                                    <div class="compare-col" title="<?php echo e($day['full'] . ' · Penjualan ' . formatCurrency($sales_val) . ' · Pembelian ' . formatCurrency($purchase_val)); ?>">
                                        <div class="compare-track">
                                            <div class="compare-bar sales" style="height:<?php echo number_format($sales_h, 1, '.', ''); ?>%;"></div>
                                            <div class="compare-bar purchase" style="height:<?php echo number_format($purchase_h, 1, '.', ''); ?>%;"></div>
                                        </div>
                                        <div class="bar-label"><?php echo e($day['label']); ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Produk Terlaris Bulan Ini</h3>
                                <p class="panel-sub">Berdasarkan jumlah barang terjual.</p>
                            </div>
                        </div>
                        <div class="panel-body">
                            <?php if (empty($top_products)): ?>
                                <div class="empty-state">Belum ada produk terjual bulan ini.</div>
                            <?php else:
                                $max_qty = max(array_map(function($x){ return (int)$x['qty']; }, $top_products));
                                $max_qty = $max_qty > 0 ? $max_qty : 1;
                                foreach ($top_products as $p):
                                    $w = ((int)$p['qty'] / $max_qty) * 100;
                            ?>
                                <div class="hbar">
                                    <div class="hbar-top">
                                        <span class="hbar-name" title="<?php echo e($p['nama_barang']); ?>"><?php echo e($p['nama_barang']); ?></span>
                                        <span class="hbar-val"><?php echo (int)$p['qty']; ?> terjual</span>
                                    </div>
                                    <div class="hbar-track"><div class="hbar-fill" style="width:<?php echo number_format(max($w, 4), 1, '.', ''); ?>%;"></div></div>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($role === 'admin' || $role === 'gudang'): ?>
                <div class="panel-grid equal">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Kondisi Stok</h3>
                                <p class="panel-sub">Sebaran kondisi inventaris saat ini.</p>
                            </div>
                        </div>
                        <div class="panel-body">
                            <?php
                                $s = $stock_summary ?? [];
                                $total_item = max(1, (int)($s['total_item'] ?? 0));
                                $segments = [
                                    ['Aman', (int)($s['stok_aman'] ?? 0), '#27ae60'],
                                    ['Stok menipis', (int)($s['stok_menipis'] ?? 0), '#f39c12'],
                                    ['Stok habis', (int)($s['stok_habis'] ?? 0), '#e74c3c'],
                                ];
                                $offset = 0.0; $circles = ''; $radius = 62; $circ = 2 * M_PI * $radius;
                                foreach ($segments as $seg):
                                    if ($seg[1] <= 0) continue;
                                    $dash = ($seg[1] / $total_item) * $circ;
                                    $circles .= '<circle cx="80" cy="80" r="' . $radius . '" fill="none" stroke="' . $seg[2] . '" stroke-width="22" stroke-dasharray="' . number_format($dash, 2, '.', '') . ' ' . number_format($circ - $dash, 2, '.', '') . '" stroke-dashoffset="' . number_format(-$offset, 2, '.', '') . '" transform="rotate(-90 80 80)"><title>' . e($seg[0] . ': ' . $seg[1] . ' barang') . '</title></circle>';
                                    $offset += $dash;
                                endforeach;
                            ?>
                            <div class="donut-wrap">
                                <svg class="donut" viewBox="0 0 160 160" role="img" aria-label="Diagram kondisi stok" style="width:160px;height:160px;padding:0;background:transparent;">
                                    <circle cx="80" cy="80" r="62" fill="none" stroke="#edf2f7" stroke-width="22"></circle>
                                    <?php echo $circles; ?>
                                    <text x="80" y="76" text-anchor="middle" font-size="20" font-weight="700" fill="#2c3e50"><?php echo (int)($s['total_stok'] ?? 0); ?></text>
                                    <text x="80" y="94" text-anchor="middle" font-size="10" fill="#7f8c8d">unit stok</text>
                                </svg>
                                <div class="legend-list">
                                    <?php foreach ($segments as $seg): ?>
                                    <div class="legend-row">
                                        <span class="left"><i class="dot" style="background:<?php echo $seg[2]; ?>;"></i> <?php echo e($seg[0]); ?></span>
                                        <span class="right"><?php echo $seg[1]; ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                    <div class="legend-row" style="border-top:1px solid #eef2f6;padding-top:8px;">
                                        <span class="left"><i class="dot" style="background:#8e44ad;"></i> Hampir expired</span>
                                        <span class="right"><?php echo (int)($s['hampir_expired'] ?? 0); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Barang Perlu Perhatian</h3>
                                <p class="panel-sub">Stok menipis, habis, atau segera expired.</p>
                            </div>
                            <a href="stok.php" style="font-size:13px;color:#2f80ed;text-decoration:none;">Lihat semua →</a>
                        </div>
                        <div class="panel-body">
                            <?php if (empty($attention_items)): ?>
                                <div class="empty-state">Semua barang dalam kondisi baik.<small>Tidak ada stok menipis atau expired dalam 30 hari.</small></div>
                            <?php else: ?>
                            <table class="table table-compact">
                                <thead><tr><th>Barang</th><th>Stok</th><th>Status</th></tr></thead>
                                <tbody>
                                <?php foreach ($attention_items as $item): ?>
                                    <tr>
                                        <td><strong style="color:#34495e;"><?php echo e($item['nama_barang']); ?></strong><br><small style="color:#95a5a6;"><?php echo e($item['kode_barang']); ?></small></td>
                                        <td><?php echo (int)$item['stok']; ?> / min <?php echo (int)$item['stok_minimum']; ?></td>
                                        <td><span class="status-pill <?php echo e($item['status_tone']); ?>"><?php echo e($item['status_label']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($top_vendors)): ?>
                <div class="panel" style="margin-bottom:24px;">
                    <div class="panel-head">
                        <div>
                            <h3 class="panel-title">Vendor Terbesar Bulan Ini</h3>
                            <p class="panel-sub">Berdasarkan nilai pembelian yang sudah selesai.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <?php
                            $max_vendor = max(array_map(function($x){ return (float)$x['total']; }, $top_vendors));
                            $max_vendor = $max_vendor > 0 ? $max_vendor : 1;
                            foreach ($top_vendors as $v):
                                $w = ((float)$v['total'] / $max_vendor) * 100;
                        ?>
                        <div class="hbar">
                            <div class="hbar-top">
                                <span class="hbar-name" title="<?php echo e($v['nama_vendor']); ?>"><?php echo e($v['nama_vendor']); ?></span>
                                <span class="hbar-val"><?php echo formatCurrency($v['total']); ?> · <?php echo (int)$v['jumlah']; ?> nota</span>
                            </div>
                            <div class="hbar-track"><div class="hbar-fill green" style="width:<?php echo number_format(max($w, 4), 1, '.', ''); ?>%;"></div></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                <!-- Aktivitas terbaru -->
                <div class="panel-grid equal">
                    <?php if ($role === 'admin' || $role === 'kasir'): ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Penjualan Terbaru</h3>
                                <p class="panel-sub">5 transaksi terakhir.</p>
                            </div>
                            <a href="laporan_penjualan.php" style="font-size:13px;color:#2f80ed;text-decoration:none;">Lihat semua →</a>
                        </div>
                        <div class="panel-body">
                            <?php if (empty($recent_penjualan)): ?>
                                <div class="empty-state">Belum ada transaksi penjualan.</div>
                            <?php else: ?>
                            <table class="table table-compact">
                                <thead><tr><th>No. Transaksi</th><th>Total</th><th>Waktu</th></tr></thead>
                                <tbody>
                                <?php foreach ($recent_penjualan as $row): ?>
                                    <tr>
                                        <td><strong style="color:#34495e;"><?php echo e($row['no_transaksi']); ?></strong><br><small style="color:#95a5a6;"><?php echo e($row['kasir'] ?? '-'); ?></small></td>
                                        <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                        <td style="white-space:nowrap;"><?php echo date('d/m H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin' || $role === 'gudang'): ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h3 class="panel-title">Pembelian Terbaru</h3>
                                <p class="panel-sub">5 pembelian terakhir.</p>
                            </div>
                            <a href="laporan_pembelian.php" style="font-size:13px;color:#2f80ed;text-decoration:none;">Lihat semua →</a>
                        </div>
                        <div class="panel-body">
                            <?php if (empty($recent_pembelian)): ?>
                                <div class="empty-state">Belum ada data pembelian.</div>
                            <?php else: ?>
                            <table class="table table-compact">
                                <thead><tr><th>No. Faktur</th><th>Total</th><th>Status</th></tr></thead>
                                <tbody>
                                <?php foreach ($recent_pembelian as $row): ?>
                                    <tr>
                                        <td><strong style="color:#34495e;"><?php echo e($row['no_faktur']); ?></strong><br><small style="color:#95a5a6;"><?php echo e($row['nama_vendor'] ?? '-'); ?></small></td>
                                        <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                        <td><span class="status-pill <?php echo $row['status'] === 'completed' ? 'success' : 'warning'; ?>"><?php echo e(ucfirst($row['status'])); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
