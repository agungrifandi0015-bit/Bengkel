<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "bengkel_db";

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed: " . $conn->connect_error]);
    exit;
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Helper function for JSON response
function json_response($data = null, $status = 200, $message = null) {
    http_response_code($status);
    
    $response = [
        "success" => $status >= 200 && $status < 300,
        "message" => $message,
        "data" => $data,
        "timestamp" => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Get input data
function get_input_data() {
    $input = file_get_contents('php://input');
    
    if (!empty($input)) {
        $data = json_decode($input, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $data;
        }
    }
    
    return $_POST;
}

// Sanitize input
function sanitize($conn, $data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitize($conn, $value);
        }
        return $data;
    }
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}

// Authentication check (simplified for now)
function check_auth() {
    $headers = getallheaders();
    
    if (isset($headers['Authorization'])) {
        $token = str_replace('Bearer ', '', $headers['Authorization']);
        // In production, validate JWT token here
        return $token;
    }
    
    // For development, allow without auth
    return true;
}

// Generate unique code
function generate_kode($prefix, $conn, $table, $column) {
    $date = date('Ymd');
    $sql = "SELECT MAX($column) as max_code FROM $table WHERE $column LIKE '$prefix-$date-%'";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($row['max_code']) {
            $last_num = intval(substr($row['max_code'], -3));
            $new_num = str_pad($last_num + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $new_num = '001';
        }
    } else {
        $new_num = '001';
    }
    
    return "$prefix-$date-$new_num";
}
?>