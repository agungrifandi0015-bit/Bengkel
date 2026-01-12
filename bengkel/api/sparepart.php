<?php
require_once 'config.php';

check_auth();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

switch ($method) {
    case 'GET':
        if ($id > 0) {
            // Get single sparepart
            $sql = "SELECT * FROM sparepart WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                json_response(null, 404, 'Sparepart tidak ditemukan');
            }
            
            $sparepart = $result->fetch_assoc();
            json_response($sparepart);
        } else {
            // Get all spareparts with filters
            $active_only = isset($_GET['active_only']) ? $_GET['active_only'] : true;
            $low_stock = isset($_GET['low_stock']) ? $_GET['low_stock'] : false;
            $search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
            $merk = isset($_GET['merk']) ? sanitize($conn, $_GET['merk']) : '';
            
            $sql = "SELECT *, 
                    (stok <= minimal_stok) as is_low_stock,
                    (stok = 0) as is_out_of_stock
                    FROM sparepart WHERE 1=1";
            
            if ($active_only) {
                $sql .= " AND is_active = 1";
            }
            
            if ($low_stock) {
                $sql .= " AND stok <= minimal_stok";
            }
            
            if (!empty($search)) {
                $sql .= " AND (nama_part LIKE '%$search%' OR kode_part LIKE '%$search%' OR merk LIKE '%$search%')";
            }
            
            if (!empty($merk)) {
                $sql .= " AND merk = '$merk'";
            }
            
            $sql .= " ORDER BY nama_part ASC";
            
            $result = $conn->query($sql);
            
            $spareparts = [];
            while ($row = $result->fetch_assoc()) {
                // Add stock status
                if ($row['stok'] == 0) {
                    $row['status_stok'] = 'habis';
                    $row['status_color'] = 'danger';
                } elseif ($row['stok'] <= $row['minimal_stok']) {
                    $row['status_stok'] = 'rendah';
                    $row['status_color'] = 'warning';
                } else {
                    $row['status_stok'] = 'aman';
                    $row['status_color'] = 'success';
                }
                $spareparts[] = $row;
            }
            
            // Get unique brands for filter
            $brand_sql = "SELECT DISTINCT merk FROM sparepart WHERE merk IS NOT NULL AND merk != '' ORDER BY merk";
            $brand_result = $conn->query($brand_sql);
            $brands = [];
            while ($row = $brand_result->fetch_assoc()) {
                $brands[] = $row['merk'];
            }
            
            json_response([
                'data' => $spareparts,
                'brands' => $brands
            ]);
        }
        break;
        
    case 'POST':
        $data = get_input_data();
        
        // Validation
        $required = ['nama_part', 'harga', 'harga_jual'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                json_response(null, 400, "Field $field diperlukan");
            }
        }
        
        // Generate part code if not provided
        if (empty($data['kode_part'])) {
            $data['kode_part'] = generate_kode('SP', $conn, 'sparepart', 'kode_part');
        } else {
            // Check if part code exists
            $check_sql = "SELECT id FROM sparepart WHERE kode_part = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $data['kode_part']);
            $check_stmt->execute();
            
            if ($check_stmt->get_result()->num_rows > 0) {
                json_response(null, 400, 'Kode sparepart sudah digunakan');
            }
        }
        
        // Insert sparepart
        $sql = "INSERT INTO sparepart (kode_part, nama_part, merk, tipe, harga, harga_jual, 
                stok, satuan, minimal_stok, lokasi_rak, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssddiisii",
            $data['kode_part'],
            $data['nama_part'],
            $data['merk'] ?? '',
            $data['tipe'] ?? '',
            $data['harga'],
            $data['harga_jual'],
            $data['stok'] ?? 0,
            $data['satuan'] ?? 'pcs',
            $data['minimal_stok'] ?? 5,
            $data['lokasi_rak'] ?? '',
            $data['is_active'] ?? true
        );
        
        if ($stmt->execute()) {
            $part_id = $stmt->insert_id;
            
            // Add stock history
            if (isset($data['stok']) && $data['stok'] > 0) {
                $history_sql = "INSERT INTO history_stok (sparepart_id, jenis, jumlah, 
                               stok_sebelum, stok_sesudah, keterangan, user_id) 
                               VALUES (?, 'masuk', ?, 0, ?, 'Stok awal', 1)";
                $history_stmt = $conn->prepare($history_sql);
                $history_stmt->bind_param("iii", $part_id, $data['stok'], $data['stok']);
                $history_stmt->execute();
            }
            
            // Get created sparepart
            $get_sql = "SELECT * FROM sparepart WHERE id = ?";
            $get_stmt = $conn->prepare($get_sql);
            $get_stmt->bind_param("i", $part_id);
            $get_stmt->execute();
            $sparepart = $get_stmt->get_result()->fetch_assoc();
            
            json_response($sparepart, 201, 'Sparepart berhasil ditambahkan');
        } else {
            json_response(null, 500, 'Gagal menambahkan sparepart: ' . $stmt->error);
        }
        break;
        
    case 'PUT':
        if ($id === 0) {
            json_response(null, 400, 'ID sparepart diperlukan');
        }
        
        $data = get_input_data();
        
        // Check if sparepart exists
        $check_sql = "SELECT * FROM sparepart WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $current = $check_stmt->get_result()->fetch_assoc();
        
        if (!$current) {
            json_response(null, 404, 'Sparepart tidak ditemukan');
        }
        
        // Check part code uniqueness if being updated
        if (isset($data['kode_part'])) {
            $check_code_sql = "SELECT id FROM sparepart WHERE kode_part = ? AND id != ?";
            $check_code_stmt = $conn->prepare($check_code_sql);
            $check_code_stmt->bind_param("si", $data['kode_part'], $id);
            $check_code_stmt->execute();
            
            if ($check_code_stmt->get_result()->num_rows > 0) {
                json_response(null, 400, 'Kode sparepart sudah digunakan');
            }
        }
        
        // Handle stock adjustment
        if (isset($data['adjust_stok']) && isset($data['adjust_jumlah']) && isset($data['adjust_keterangan'])) {
            $new_stok = $current['stok'] + $data['adjust_jumlah'];
            
            if ($new_stok < 0) {
                json_response(null, 400, 'Stok tidak boleh negatif');
            }
            
            // Update stock
            $update_stok_sql = "UPDATE sparepart SET stok = ? WHERE id = ?";
            $update_stok_stmt = $conn->prepare($update_stok_sql);
            $update_stok_stmt->bind_param("ii", $new_stok, $id);
            
            if (!$update_stok_stmt->execute()) {
                json_response(null, 500, 'Gagal mengupdate stok');
            }
            
            // Add stock history
            $history_sql = "INSERT INTO history_stok (sparepart_id, jenis, jumlah, 
                           stok_sebelum, stok_sesudah, keterangan, user_id) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
            $history_stmt = $conn->prepare($history_sql);
            $jenis = $data['adjust_jumlah'] > 0 ? 'masuk' : 'keluar';
            $user_id = 1; // In production, get from auth
            $history_stmt->bind_param(
                "isiiisi",
                $id,
                $jenis,
                abs($data['adjust_jumlah']),
                $current['stok'],
                $new_stok,
                $data['adjust_keterangan'],
                $user_id
            );
            $history_stmt->execute();
            
            json_response(['new_stok' => $new_stok], 200, 'Stok berhasil diadjust');
        }
        
        // Build update query for other fields
        $fields = [];
        $params = [];
        $types = '';
        
        $update_fields = [
            'kode_part' => 's',
            'nama_part' => 's',
            'merk' => 's',
            'tipe' => 's',
            'harga' => 'd',
            'harga_jual' => 'd',
            'satuan' => 's',
            'minimal_stok' => 'i',
            'lokasi_rak' => 's',
            'is_active' => 'i'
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
        
        $sql = "UPDATE sparepart SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            json_response(null, 200, 'Sparepart berhasil diupdate');
        } else {
            json_response(null, 500, 'Gagal mengupdate sparepart');
        }
        break;
        
    case 'DELETE':
        if ($id === 0) {
            json_response(null, 400, 'ID sparepart diperlukan');
        }
        
        // Check if sparepart exists
        $check_sql = "SELECT id FROM sparepart WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows === 0) {
            json_response(null, 404, 'Sparepart tidak ditemukan');
        }
        
        // Soft delete (set inactive)
        $sql = "UPDATE sparepart SET is_active = 0 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            json_response(null, 200, 'Sparepart berhasil dinonaktifkan');
        } else {
            json_response(null, 500, 'Gagal menonaktifkan sparepart');
        }
        break;
        
    default:
        json_response(null, 405, 'Method tidak diizinkan');
        break;
}
?>