<?php
require_once 'config.php';

check_auth();

$path = isset($_GET['path']) ? $_GET['path'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

switch ($method) {
    case 'GET':
        if ($id > 0) {
            // Get single user
            $sql = "SELECT id, username, nama, role, email, telepon, alamat, created_at 
                    FROM users WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                json_response(null, 404, 'User tidak ditemukan');
            }
            
            $user = $result->fetch_assoc();
            json_response($user);
        } else {
            // Get all users with optional filters
            $role = isset($_GET['role']) ? sanitize($conn, $_GET['role']) : '';
            $search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
            
            $sql = "SELECT id, username, nama, role, email, telepon, alamat, created_at 
                    FROM users WHERE 1=1";
            
            $params = [];
            $types = '';
            
            if (!empty($role)) {
                $sql .= " AND role = ?";
                $params[] = $role;
                $types .= 's';
            }
            
            if (!empty($search)) {
                $sql .= " AND (username LIKE ? OR nama LIKE ? OR email LIKE ?)";
                $search_term = "%$search%";
                $params[] = $search_term;
                $params[] = $search_term;
                $params[] = $search_term;
                $types .= 'sss';
            }
            
            $sql .= " ORDER BY nama ASC";
            
            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $users = [];
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            
            json_response($users);
        }
        break;
        
    case 'POST':
        $data = get_input_data();
        
        // Validation
        $required = ['username', 'password', 'nama', 'role'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                json_response(null, 400, "Field $field diperlukan");
            }
        }
        
        // Check if username exists
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $data['username']);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            json_response(null, 400, 'Username sudah digunakan');
        }
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $sql = "INSERT INTO users (username, password, nama, role, email, telepon, alamat) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssss",
            $data['username'],
            $hashed_password,
            $data['nama'],
            $data['role'],
            $data['email'] ?? '',
            $data['telepon'] ?? '',
            $data['alamat'] ?? ''
        );
        
        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            
            // Get created user
            $get_sql = "SELECT id, username, nama, role, email, telepon, alamat, created_at 
                       FROM users WHERE id = ?";
            $get_stmt = $conn->prepare($get_sql);
            $get_stmt->bind_param("i", $user_id);
            $get_stmt->execute();
            $user = $get_stmt->get_result()->fetch_assoc();
            
            json_response($user, 201, 'User berhasil dibuat');
        } else {
            json_response(null, 500, 'Gagal membuat user: ' . $stmt->error);
        }
        break;
        
    case 'PUT':
        if ($id === 0) {
            json_response(null, 400, 'ID user diperlukan');
        }
        
        $data = get_input_data();
        
        // Build update query
        $fields = [];
        $params = [];
        $types = '';
        
        if (isset($data['nama'])) {
            $fields[] = "nama = ?";
            $params[] = $data['nama'];
            $types .= 's';
        }
        
        if (isset($data['email'])) {
            $fields[] = "email = ?";
            $params[] = $data['email'];
            $types .= 's';
        }
        
        if (isset($data['telepon'])) {
            $fields[] = "telepon = ?";
            $params[] = $data['telepon'];
            $types .= 's';
        }
        
        if (isset($data['alamat'])) {
            $fields[] = "alamat = ?";
            $params[] = $data['alamat'];
            $types .= 's';
        }
        
        if (isset($data['role'])) {
            $fields[] = "role = ?";
            $params[] = $data['role'];
            $types .= 's';
        }
        
        if (isset($data['password']) && !empty($data['password'])) {
            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            $fields[] = "password = ?";
            $params[] = $hashed_password;
            $types .= 's';
        }
        
        if (empty($fields)) {
            json_response(null, 400, 'Tidak ada data yang diupdate');
        }
        
        $params[] = $id;
        $types .= 'i';
        
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            json_response(null, 200, 'User berhasil diupdate');
        } else {
            json_response(null, 500, 'Gagal mengupdate user');
        }
        break;
        
    case 'DELETE':
        if ($id === 0) {
            json_response(null, 400, 'ID user diperlukan');
        }
        
        // Check if user exists
        $check_sql = "SELECT id FROM users WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows === 0) {
            json_response(null, 404, 'User tidak ditemukan');
        }
        
        // Delete user
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            json_response(null, 200, 'User berhasil dihapus');
        } else {
            json_response(null, 500, 'Gagal menghapus user');
        }
        break;
        
    default:
        json_response(null, 405, 'Method tidak diizinkan');
        break;
}
?>