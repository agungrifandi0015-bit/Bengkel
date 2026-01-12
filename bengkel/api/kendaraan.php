<?php
require_once 'config.php';

check_auth();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$pelanggan_id = isset($_GET['pelanggan_id']) ? intval($_GET['pelanggan_id']) : 0;

switch ($method) {
    case 'GET':
        if ($id > 0) {
            // Get single vehicle with owner info
            $sql = "SELECT k.*, u.nama as nama_pelanggan, u.telepon as telp_pelanggan 
                    FROM kendaraan k 
                    LEFT JOIN users u ON k.pelanggan_id = u.id 
                    WHERE k.id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                json_response(null, 404, 'Kendaraan tidak ditemukan');
            }
            
            $kendaraan = $result->fetch_assoc();
            json_response($kendaraan);
        } else if ($pelanggan_id > 0) {
            // Get vehicles by customer
            $sql = "SELECT * FROM kendaraan WHERE pelanggan_id = ? ORDER BY created_at DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $pelanggan_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $kendaraan = [];
            while ($row = $result->fetch_assoc()) {
                $kendaraan[] = $row;
            }
            
            json_response($kendaraan);
        } else {
            // Get all vehicles with pagination
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : 20;
            $offset = ($page - 1) * $limit;
            
            $search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
            
            // Get total count
            $count_sql = "SELECT COUNT(*) as total FROM kendaraan k WHERE 1=1";
            if (!empty($search)) {
                $count_sql .= " AND (k.nomor_plat LIKE '%$search%' OR k.merk LIKE '%$search%' OR k.model LIKE '%$search%')";
            }
            
            $count_result = $conn->query($count_sql);
            $total = $count_result->fetch_assoc()['total'];
            $total_pages = ceil($total / $limit);
            
            // Get data
            $sql = "SELECT k.*, u.nama as nama_pelanggan 
                    FROM kendaraan k 
                    LEFT JOIN users u ON k.pelanggan_id = u.id 
                    WHERE 1=1";
            
            if (!empty($search)) {
                $sql .= " AND (k.nomor_plat LIKE '%$search%' OR k.merk LIKE '%$search%' OR k.model LIKE '%$search%')";
            }
            
            $sql .= " ORDER BY k.created_at DESC LIMIT ? OFFSET ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $kendaraan = [];
            while ($row = $result->fetch_assoc()) {
                $kendaraan[] = $row;
            }
            
            json_response([
                'data' => $kendaraan,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => $total_pages
                ]
            ]);
        }
        break;
        
    case 'POST':
        $data = get_input_data();
        
        // Validation
        $required = ['merk', 'model', 'nomor_plat'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                json_response(null, 400, "Field $field diperlukan");
            }
        }
        
        // Check if plate number exists
        $check_sql = "SELECT id FROM kendaraan WHERE nomor_plat = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $data['nomor_plat']);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            json_response(null, 400, 'Nomor plat sudah terdaftar');
        }
        
        // Insert vehicle
        $sql = "INSERT INTO kendaraan (pelanggan_id, merk, model, tahun, nomor_plat, 
                nomor_rangka, nomor_mesin, warna, jenis_kendaraan, kilometer_terakhir) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ississsssi",
            $data['pelanggan_id'] ?? null,
            $data['merk'],
            $data['model'],
            $data['tahun'] ?? null,
            $data['nomor_plat'],
            $data['nomor_rangka'] ?? '',
            $data['nomor_mesin'] ?? '',
            $data['warna'] ?? '',
            $data['jenis_kendaraan'] ?? 'mobil',
            $data['kilometer_terakhir'] ?? 0
        );
        
        if ($stmt->execute()) {
            $vehicle_id = $stmt->insert_id;
            
            // Get created vehicle
            $get_sql = "SELECT k.*, u.nama as nama_pelanggan 
                       FROM kendaraan k 
                       LEFT JOIN users u ON k.pelanggan_id = u.id 
                       WHERE k.id = ?";
            $get_stmt = $conn->prepare($get_sql);
            $get_stmt->bind_param("i", $vehicle_id);
            $get_stmt->execute();
            $kendaraan = $get_stmt->get_result()->fetch_assoc();
            
            json_response($kendaraan, 201, 'Kendaraan berhasil ditambahkan');
        } else {
            json_response(null, 500, 'Gagal menambahkan kendaraan: ' . $stmt->error);
        }
        break;
        
    case 'PUT':
        if ($id === 0) {
            json_response(null, 400, 'ID kendaraan diperlukan');
        }
        
        $data = get_input_data();
        
        // Check if vehicle exists
        $check_sql = "SELECT id FROM kendaraan WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows === 0) {
            json_response(null, 404, 'Kendaraan tidak ditemukan');
        }
        
        // Check plate number uniqueness if being updated
        if (isset($data['nomor_plat'])) {
            $check_plate_sql = "SELECT id FROM kendaraan WHERE nomor_plat = ? AND id != ?";
            $check_plate_stmt = $conn->prepare($check_plate_sql);
            $check_plate_stmt->bind_param("si", $data['nomor_plat'], $id);
            $check_plate_stmt->execute();
            
            if ($check_plate_stmt->get_result()->num_rows > 0) {
                json_response(null, 400, 'Nomor plat sudah digunakan oleh kendaraan lain');
            }
        }
        
        // Build update query
        $fields = [];
        $params = [];
        $types = '';
        
        $update_fields = [
            'pelanggan_id' => 'i',
            'merk' => 's',
            'model' => 's',
            'tahun' => 'i',
            'nomor_plat' => 's',
            'nomor_rangka' => 's',
            'nomor_mesin' => 's',
            'warna' => 's',
            'jenis_kendaraan' => 's',
            'kilometer_terakhir' => 'i'
        ];
        
        foreach ($update_fields as $field => $type) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
                $types .= $type;
            }
        }
        
        if (empty($fields)) {
            json_response(null, 400, 'Tidak ada data yang diupdate');
        }
        
        $params[] = $id;
        $types .= 'i';
        
        $sql = "UPDATE kendaraan SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            json_response(null, 200, 'Kendaraan berhasil diupdate');
        } else {
            json_response(null, 500, 'Gagal mengupdate kendaraan');
        }
        break;
        
    case 'DELETE':
        if ($id === 0) {
            json_response(null, 400, 'ID kendaraan diperlukan');
        }
        
        // Check if vehicle exists
        $check_sql = "SELECT id FROM kendaraan WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows === 0) {
            json_response(null, 404, 'Kendaraan tidak ditemukan');
        }
        
        // Check if vehicle has transactions
        $check_tx_sql = "SELECT id FROM transaksi WHERE kendaraan_id = ? LIMIT 1";
        $check_tx_stmt = $conn->prepare($check_tx_sql);
        $check_tx_stmt->bind_param("i", $id);
        $check_tx_stmt->execute();
        
        if ($check_tx_stmt->get_result()->num_rows > 0) {
            json_response(null, 400, 'Tidak bisa menghapus kendaraan yang memiliki transaksi');
        }
        
        // Delete vehicle
        $sql = "DELETE FROM kendaraan WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            json_response(null, 200, 'Kendaraan berhasil dihapus');
        } else {
            json_response(null, 500, 'Gagal menghapus kendaraan');
        }
        break;
        
    default:
        json_response(null, 405, 'Method tidak diizinkan');
        break;
}
?>