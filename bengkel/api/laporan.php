<?php
require_once 'config.php';
check_auth();

$method = $_SERVER['REQUEST_METHOD'];
$type = isset($_GET['type']) ? $_GET['type'] : 'ringkasan';
$start_date = isset($_GET['start_date']) ? sanitize($conn, $_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? sanitize($conn, $_GET['end_date']) : date('Y-m-t');

switch ($method) {
    case 'GET':
        if ($type === 'ringkasan') {
            // Ringkasan Statistik Utama
            $sql = "SELECT 
                        COUNT(*) as total_transaksi,
                        SUM(total_bayar) as total_pendapatan,
                        SUM(CASE WHEN status = 'sudah_bayar' THEN total_bayar ELSE 0 END) as pendapatan_bersih,
                        COUNT(DISTINCT pelanggan_id) as total_pelanggan
                    FROM transaksi 
                    WHERE tanggal_masuk BETWEEN '$start_date' AND '$end_date'";
            $res = $conn->query($sql)->fetch_assoc();

            // Data Grafik (Pendapatan per Hari)
            $chart_sql = "SELECT DATE(tanggal_masuk) as tgl, SUM(total_bayar) as total 
                         FROM transaksi 
                         WHERE tanggal_masuk BETWEEN '$start_date' AND '$end_date'
                         GROUP BY DATE(tanggal_masuk) ORDER BY tgl ASC";
            $chart_res = $conn->query($chart_sql);
            $chart_data = [];
            while($row = $chart_res->fetch_assoc()) { $chart_data[] = $row; }

            json_response([
                'stats' => $res,
                'chart' => $chart_data
            ]);
        } 
        elseif ($type === 'detail') {
            // Tabel Detail Laporan
            $sql = "SELECT t.*, p.nama as nama_pelanggan, k.nomor_plat 
                    FROM transaksi t
                    LEFT JOIN users p ON t.pelanggan_id = p.id
                    LEFT JOIN kendaraan k ON t.kendaraan_id = k.id
                    WHERE t.tanggal_masuk BETWEEN '$start_date' AND '$end_date'
                    ORDER BY t.tanggal_masuk DESC";
            $result = $conn->query($sql);
            $data = [];
            while($row = $result->fetch_assoc()) { $data[] = $row; }
            json_response($data);
        }
        break;

    default:
        json_response(null, 405, 'Method not allowed');
        break;
}