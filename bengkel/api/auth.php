<?php
require_once 'config.php';

// Allow OPTIONS request for CORS
if ($method === 'OPTIONS') {
    json_response(null, 200, 'OK');
}

switch ($method) {
    case 'POST':
        $data = get_input_data();
        
        if (!isset($data['username']) || !isset($data['password'])) {
            json_response(null, 400, 'Username dan password diperlukan');
        }
        
        $username = sanitize($conn, $data['username']);
        $password = $data['password'];
        
        // Get user from database
        $sql = "SELECT id, username, password, nama, role, email, telepon FROM users WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            json_response(null, 401, 'Username atau password salah');
        }
        
        $user = $result->fetch_assoc();
        
        // Verify password (using password_verify for bcrypt)
        if (password_verify($password, $user['password'])) {
            // Remove password from response
            unset($user['password']);
            
            // Generate simple token (in production use JWT)
            $token = base64_encode(json_encode([
                'user_id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'exp' => time() + (24 * 60 * 60) // 24 hours
            ]));
            
            json_response([
                'token' => $token,
                'user' => $user
            ], 200, 'Login berhasil');
        } else {
            json_response(null, 401, 'Username atau password salah');
        }
        break;
        
    default:
        json_response(null, 405, 'Method tidak diizinkan');
        break;
}
?>