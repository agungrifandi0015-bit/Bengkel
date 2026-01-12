<?php
require_once 'config.php';

check_auth();

// Ambil method request
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

switch ($method) {
    case 'GET':
        if ($id > 0) {
            // Ambil data transaksi tunggal dengan detail
            $sql = "SELECT t.*, k.nomor_plat, k.merk as merk_kendaraan, k.model as model_kendaraan,
                    p.nama as nama_pelanggan, p.telepon as telp_pelanggan,
                    m.nama as nama_mekanik
                    FROM transaksi t
                    LEFT JOIN kendaraan k ON t.kendaraan_id = k.id
                    LEFT JOIN users p ON t.pelanggan_id = p.id
                    LEFT JOIN users m ON t.mekanik_id = m.id
                    WHERE t.id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                json_response(null, 404, 'Transaksi tidak ditemukan');
            }
            
            $transaksi = $result->fetch_assoc();
            
            // Ambil detail item (layanan & sparepart)
            $details_sql = "SELECT td.*, 
                           l.nama_layanan, l.kode_layanan,
                           s.nama_part, s.kode_part
                           FROM transaksi_detail td
                           LEFT JOIN layanan l ON td.layanan_id = l.id
                           LEFT JOIN sparepart s ON td.sparepart_id = s.id
                           WHERE td.transaksi_id = ?";
            $details_stmt = $conn->prepare($details_sql);
            $details_stmt->bind_param("i", $id);
            $details_stmt->execute();
            $details_result = $details_stmt->get_result();
            
            $details = [];
            while ($row = $details_result->fetch_assoc()) {
                $details[] = $row;
            }
            
            $transaksi['details'] = $details;
            json_response($transaksi);
        } else {
            // Ambil semua transaksi dengan Filter & Pagination
            $status = isset($_GET['status']) ? sanitize($conn, $_GET['status']) : '';
            $start_date = isset($_GET['start_date']) ? sanitize($conn, $_GET['start_date']) : '';
            $search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 12;
            $offset = ($page - 1) * $limit;
            
            $where = "WHERE 1=1";
            if (!empty($status)) $where .= " AND t.status = '$status'";
            if (!empty($start_date)) $where .= " AND t.tanggal_masuk >= '$start_date'";
            if (!empty($search)) $where .= " AND (t.kode_transaksi LIKE '%$search%' OR k.nomor_plat LIKE '%$search%' OR p.nama LIKE '%$search%')";
            
            // Hitung total untuk pagination
            $total_sql = "SELECT COUNT(*) as total FROM transaksi t 
                         LEFT JOIN kendaraan k ON t.kendaraan_id = k.id 
                         LEFT JOIN users p ON t.pelanggan_id = p.id $where";
            $total_result = $conn->query($total_sql);
            $total_items = $total_result->fetch_assoc()['total'];
            $total_pages = ceil($total_items / $limit);

            $sql = "SELECT t.*, k.nomor_plat, k.merk as merk_kendaraan,
                    p.nama as nama_pelanggan, m.nama as nama_mekanik
                    FROM transaksi t
                    LEFT JOIN kendaraan k ON t.kendaraan_id = k.id
                    LEFT JOIN users p ON t.pelanggan_id = p.id
                    LEFT JOIN users m ON t.mekanik_id = m.id
                    $where
                    ORDER BY t.created_at DESC
                    LIMIT $offset, $limit";
            
            $result = $conn->query($sql);
            $transaksi = [];
            while ($row = $result->fetch_assoc()) {
                $transaksi[] = $row;
            }
            
            // Statistik
            $stats_sql = "SELECT 
                         COUNT(*) as total,
                         SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                         SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as diproses,
                         SUM(total_bayar) as total_pendapatan
                         FROM transaksi";
            $stats_result = $conn->query($stats_sql);
            $stats = $stats_result->fetch_assoc();
            
            json_response([
                'data' => $transaksi,
                'pagination' => [
                    'page' => $page,
                    'total_pages' => $total_pages,
                    'total_items' => $total_items
                ],
                'stats' => $stats
            ]);
        }
        break;
        
    case 'PUT':
        if ($id === 0) json_response(null, 400, 'ID transaksi diperlukan');
        $data = get_input_data();
        
        // Update Status
        if (isset($data['status'])) {
            $sql = "UPDATE transaksi SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $data['status'], $id);
            if ($stmt->execute()) {
                if ($data['status'] === 'selesai') {
                    $conn->query("UPDATE transaksi SET tanggal_selesai = NOW() WHERE id = $id");
                }
                json_response(null, 200, 'Status berhasil diupdate');
            }
        }
        
        // Update Pembayaran
        if (isset($data['pembayaran'])) {
            $p = $data['pembayaran'];
            $kembalian = max(0, $p['dibayar'] - $p['total']);
            $sql = "UPDATE transaksi SET sudah_bayar = ?, kembalian = ?, metode_bayar = ?, 
                    status = 'sudah_bayar', tanggal_keluar = NOW() WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ddsi", $p['dibayar'], $kembalian, $p['metode'], $id);
            if ($stmt->execute()) {
                json_response(['kembalian' => $kembalian], 200, 'Pembayaran berhasil');
            }
        }
        break;

    case 'DELETE':
        // Cek status sebelum hapus
        $check = $conn->query("SELECT status FROM transaksi WHERE id = $id")->fetch_assoc();
        if ($check && $check['status'] === 'selesai') {
            json_response(null, 400, 'Transaksi selesai tidak bisa dihapus');
        }
        $conn->query("DELETE FROM transaksi WHERE id = $id");
        json_response(null, 200, 'Transaksi dihapus');
        break;
}

function calculate_total($conn, $transaksi_id) {
    $res = $conn->query("SELECT SUM(subtotal) as sub FROM transaksi_detail WHERE transaksi_id = $transaksi_id");
    $subtotal = $res->fetch_assoc()['sub'] ?? 0;
    $info = $conn->query("SELECT diskon, pajak FROM transaksi WHERE id = $transaksi_id")->fetch_assoc();
    $total = $subtotal - ($info['diskon'] ?? 0) + ($info['pajak'] ?? 0);
    $conn->query("UPDATE transaksi SET total_biaya = $subtotal, total_bayar = $total WHERE id = $transaksi_id");
}
?>