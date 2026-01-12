<?php
require_once 'config.php';

check_auth();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$transaksi_id = isset($_GET['transaksi_id']) ? intval($_GET['transaksi_id']) : 0;

switch ($method) {
    case 'GET':
        if ($transaksi_id > 0) {
            // Get all details for a transaction
            $sql = "SELECT td.*, 
                   l.nama_layanan, l.kode_layanan,
                   s.nama_part, s.kode_part
                   FROM transaksi_detail td
                   LEFT JOIN layanan l ON td.layanan_id = l.id
                   LEFT JOIN sparepart s ON td.sparepart_id = s.id
                   WHERE td.transaksi_id = ?
                   ORDER BY td.jenis DESC, td.id ASC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $transaksi_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            
            json_response($details);
        } elseif ($id > 0) {
            // Get single detail
            $sql = "SELECT td.*, 
                   l.nama_layanan, l.kode_layanan,
                   s.nama_part, s.kode_part
                   FROM transaksi_detail td
                   LEFT JOIN layanan l ON td.layanan_id = l.id
                   LEFT JOIN sparepart s ON td.sparepart_id = s.id
                   WHERE td.id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                json_response(null, 404, 'Detail tidak ditemukan');
            }
            
            $detail = $result->fetch_assoc();
            json_response($detail);
        }
        break;
        
    case 'DELETE':
        if ($id === 0) {
            json_response(null, 400, 'ID detail diperlukan');
        }
        
        // Get detail info before deleting
        $get_sql = "SELECT * FROM transaksi_detail WHERE id = ?";
        $get_stmt = $conn->prepare($get_sql);
        $get_stmt->bind_param("i", $id);
        $get_stmt->execute();
        $detail = $get_stmt->get_result()->fetch_assoc();
        
        if (!$detail) {
            json_response(null, 404, 'Detail tidak ditemukan');
        }
        
        // Delete detail
        $sql = "DELETE FROM transaksi_detail WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Update sparepart stock if it was a sparepart
            if ($detail['jenis'] === 'sparepart' && $detail['sparepart_id']) {
                $update_stok_sql = "UPDATE sparepart SET stok = stok + ? WHERE id = ?";
                $update_stok_stmt = $conn->prepare($update_stok_sql);
                $update_stok_stmt->bind_param("ii", $detail['jumlah'], $detail['sparepart_id']);
                $update_stok_stmt->execute();
            }
            
            // Recalculate transaction total
            calculate_total($conn, $detail['transaksi_id']);
            
            json_response(null, 200, 'Detail berhasil dihapus');
        } else {
            json_response(null, 500, 'Gagal menghapus detail');
        }
        break;
        
    default:
        json_response(null, 405, 'Method tidak diizinkan');
        break;
}

// Reuse calculate_total function from transaksi.php
function calculate_total($conn, $transaksi_id) {
    $sum_sql = "SELECT SUM(subtotal) as subtotal FROM transaksi_detail WHERE transaksi_id = ?";
    $sum_stmt = $conn->prepare($sum_sql);
    $sum_stmt->bind_param("i", $transaksi_id);
    $sum_stmt->execute();
    $sum_result = $sum_stmt->get_result();
    $sum = $sum_result->fetch_assoc();
    $subtotal = $sum['subtotal'] ?? 0;
    
    $info_sql = "SELECT diskon, pajak FROM transaksi WHERE id = ?";
    $info_stmt = $conn->prepare($info_sql);
    $info_stmt->bind_param("i", $transaksi_id);
    $info_stmt->execute();
    $info_result = $info_stmt->get_result();
    $info = $info_result->fetch_assoc();
    
    $diskon = $info['diskon'] ?? 0;
    $pajak = $info['pajak'] ?? 0;
    
    $total_biaya = $subtotal;
    $total_bayar = $subtotal - $diskon + $pajak;
    
    $update_sql = "UPDATE transaksi SET total_biaya = ?, total_bayar = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ddi", $total_biaya, $total_bayar, $transaksi_id);
    $update_stmt->execute();
}
?>