<?php
require_once 'config.php';
check_auth();

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

switch ($method) {
    case 'GET':
        if ($id > 0) {
            $stmt = $conn->prepare("SELECT * FROM layanan WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows === 0) json_response(null, 404, 'Layanan tidak ditemukan');
            json_response($result->fetch_assoc());
        } else {
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 12;
            $offset = ($page - 1) * $limit;
            
            $kategori = isset($_GET['kategori']) ? sanitize($conn, $_GET['kategori']) : '';
            $search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
            $status = isset($_GET['status']) ? sanitize($conn, $_GET['status']) : '';

            $where = "WHERE 1=1";
            if (!empty($kategori)) $where .= " AND kategori = '$kategori'";
            if (!empty($search)) $where .= " AND (nama_layanan LIKE '%$search%' OR kode_layanan LIKE '%$search%')";
            if ($status === 'active') $where .= " AND is_active = 1";
            if ($status === 'inactive') $where .= " AND is_active = 0";

            $total_items = $conn->query("SELECT COUNT(*) as total FROM layanan $where")->fetch_assoc()['total'];
            $total_pages = ceil($total_items / $limit);

            $sql = "SELECT * FROM layanan $where ORDER BY nama_layanan ASC LIMIT $offset, $limit";
            $result = $conn->query($sql);
            $layanan = [];
            while ($row = $result->fetch_assoc()) {
                $layanan[] = $row;
            }

            json_response([
                'data' => $layanan,
                'pagination' => [
                    'page' => $page,
                    'total_pages' => $total_pages,
                    'total_items' => $total_items
                ]
            ]);
        }
        break;
        
    case 'POST':
        $data = get_input_data();
        if (empty($data['nama_layanan']) || empty($data['harga'])) json_response(null, 400, "Data tidak lengkap");
        
        $kode = generate_kode('SV', $conn, 'layanan', 'kode_layanan');
        $stmt = $conn->prepare("INSERT INTO layanan (kode_layanan, nama_layanan, deskripsi, harga, kategori, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("sssds", $kode, $data['nama_layanan'], $data['deskripsi'], $data['harga'], $data['kategori']);
        
        if ($stmt->execute()) json_response(null, 201, 'Layanan ditambahkan');
        else json_response(null, 500, 'Gagal menyimpan');
        break;
        
    case 'PUT':
        if ($id === 0) json_response(null, 400, 'ID diperlukan');
        $data = get_input_data();
        $stmt = $conn->prepare("UPDATE layanan SET nama_layanan=?, deskripsi=?, harga=?, kategori=? WHERE id=?");
        $stmt->bind_param("ssdsi", $data['nama_layanan'], $data['deskripsi'], $data['harga'], $data['kategori'], $id);
        if ($stmt->execute()) json_response(null, 200, 'Layanan diupdate');
        break;
        
    case 'DELETE':
        $stmt = $conn->prepare("UPDATE layanan SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) json_response(null, 200, 'Layanan dinonaktifkan');
        break;
}