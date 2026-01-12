<?php
require_once 'config.php';

check_auth();

if ($method !== 'GET') {
    json_response(null, 405, 'Method tidak diizinkan');
}

// Get today's date
$today = date('Y-m-d');
$month_start = date('Y-m-01');
$year_start = date('Y-01-01');

// Get statistics
$stats_sql = "
    SELECT 
        (SELECT COUNT(*) FROM transaksi WHERE DATE(tanggal_masuk) = '$today') as transaksi_hari_ini,
        (SELECT COUNT(*) FROM transaksi WHERE status = 'diproses') as transaksi_diproses,
        (SELECT COUNT(*) FROM transaksi WHERE status = 'menunggu') as transaksi_menunggu,
        (SELECT COUNT(*) FROM transaksi WHERE status = 'selesai' AND DATE(tanggal_selesai) = '$today') as transaksi_selesai_hari_ini,
        (SELECT COUNT(*) FROM kendaraan) as total_kendaraan,
        (SELECT COUNT(*) FROM users WHERE role = 'pelanggan') as total_pelanggan,
        (SELECT COUNT(*) FROM sparepart WHERE stok <= minimal_stok AND is_active = 1) as sparepart_stok_rendah,
        (SELECT COUNT(*) FROM sparepart WHERE stok = 0 AND is_active = 1) as sparepart_stok_habis,
        (SELECT SUM(total_bayar) FROM transaksi WHERE DATE(tanggal_masuk) = '$today') as pendapatan_hari_ini,
        (SELECT SUM(total_bayar) FROM transaksi WHERE MONTH(tanggal_masuk) = MONTH('$today') AND YEAR(tanggal_masuk) = YEAR('$today')) as pendapatan_bulan_ini,
        (SELECT SUM(total_bayar) FROM transaksi WHERE YEAR(tanggal_masuk) = YEAR('$today')) as pendapatan_tahun_ini
";

$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get recent transactions
$recent_sql = "
    SELECT t.kode_transaksi, t.status, t.tanggal_masuk, t.total_bayar,
           k.nomor_plat, k.merk, k.model,
           u.nama as nama_pelanggan
    FROM transaksi t
    LEFT JOIN kendaraan k ON t.kendaraan_id = k.id
    LEFT JOIN users u ON t.pelanggan_id = u.id
    ORDER BY t.created_at DESC
    LIMIT 10
";

$recent_result = $conn->query($recent_sql);
$recent_transactions = [];
while ($row = $recent_result->fetch_assoc()) {
    $recent_transactions[] = $row;
}

// Get low stock items
$low_stock_sql = "
    SELECT * FROM sparepart 
    WHERE stok <= minimal_stok 
    AND is_active = 1
    ORDER BY stok ASC
    LIMIT 10
";

$low_stock_result = $conn->query($low_stock_sql);
$low_stock_items = [];
while ($row = $low_stock_result->fetch_assoc()) {
    $row['status'] = $row['stok'] == 0 ? 'Habis' : 'Rendah';
    $low_stock_items[] = $row;
}

// Get monthly income for chart (last 6 months)
$monthly_sql = "
    SELECT 
        DATE_FORMAT(tanggal_masuk, '%Y-%m') as bulan,
        SUM(total_bayar) as pendapatan,
        COUNT(*) as jumlah_transaksi
    FROM transaksi
    WHERE tanggal_masuk >= DATE_SUB('$today', INTERVAL 6 MONTH)
    AND status = 'selesai'
    GROUP BY DATE_FORMAT(tanggal_masuk, '%Y-%m')
    ORDER BY bulan
";

$monthly_result = $conn->query($monthly_sql);
$monthly_data = [];
while ($row = $monthly_result->fetch_assoc()) {
    $monthly_data[] = $row;
}

json_response([
    'stats' => $stats,
    'recent_transactions' => $recent_transactions,
    'low_stock_items' => $low_stock_items,
    'monthly_data' => $monthly_data
]);
?>