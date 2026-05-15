<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'koneksi.php';

// ========================================
// VALIDASI SESSION (Optional - untuk testing)
// ========================================

// Jika belum ada session, set session dummy untuk testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 0; // User tidak perlu login untuk testing
    $_SESSION['test_mode'] = true;
}

// ========================================
// VALIDASI PARAMETER
// ========================================

if (!isset($_GET['quiz_id'])) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Parameter quiz_id harus diisi"
    ]);
    exit;
}

$quiz_id = intval($_GET['quiz_id']);

if ($quiz_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "quiz_id harus berupa angka positif"
    ]);
    exit;
}

// ========================================
// CEK KONEKSI DATABASE
// ========================================

if (!$conn) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Koneksi database gagal",
        "details" => [
            "error" => $conn ? $conn->connect_error : "Connection object not initialized",
            "database_name" => "db_pancas",
            "host" => "localhost"
        ]
    ]);
    exit;
}

// Test if tables exist
$test_soal = $conn->query("SHOW TABLES LIKE 'soal'");
$test_opsi = $conn->query("SHOW TABLES LIKE 'opsi_jawaban'");

if (!$test_soal || $test_soal->num_rows === 0 || !$test_opsi || $test_opsi->num_rows === 0) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Tabel database tidak ditemukan. Silakan buat tabel terlebih dahulu.",
        "details" => [
            "soal_exists" => $test_soal && $test_soal->num_rows > 0 ? "Yes" : "No",
            "opsi_jawaban_exists" => $test_opsi && $test_opsi->num_rows > 0 ? "Yes" : "No"
        ]
    ]);
    exit;
}

// ========================================
// AMBIL SOAL DARI DATABASE
// ========================================

$query = "SELECT s.id, s.pertanyaan 
          FROM soal s 
          WHERE s.quiz_id = ? 
          ORDER BY s.id ASC";

$stmt = $conn->prepare($query);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Error persiapan query: " . $conn->error,
        "debug" => "Query: " . $query
    ]);
    exit;
}

$stmt->bind_param("i", $quiz_id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Error eksekusi query: " . $stmt->error
    ]);
    exit;
}

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "status" => "error",
        "message" => "Soal tidak ditemukan untuk quiz_id: " . $quiz_id,
        "debug" => "Pastikan tabel 'soal' sudah ada dan ada data dengan quiz_id=" . $quiz_id
    ]);
    exit;
}

// ========================================
// FORMAT HASIL DENGAN OPSI JAWABAN
// ========================================

$soal_list = [];

while ($soal = $result->fetch_assoc()) {
    $soal_id = $soal['id'];
    
    // Ambil opsi jawaban untuk soal ini
    $opsi_query = "SELECT opsi, isi, is_benar 
                   FROM opsi_jawaban 
                   WHERE soal_id = ? 
                   ORDER BY FIELD(opsi, 'A', 'B', 'C', 'D', 'E')";
    
    $opsi_stmt = $conn->prepare($opsi_query);
    
    if (!$opsi_stmt) {
        http_response_code(500);
        echo json_encode([
            "status" => "error",
            "message" => "Error persiapan query opsi: " . $conn->error
        ]);
        exit;
    }
    
    $opsi_stmt->bind_param("i", $soal_id);
    
    if (!$opsi_stmt->execute()) {
        http_response_code(500);
        echo json_encode([
            "status" => "error",
            "message" => "Error eksekusi query opsi: " . $opsi_stmt->error
        ]);
        exit;
    }
    
    $opsi_result = $opsi_stmt->get_result();
    
    if ($opsi_result->num_rows === 0) {
        // Jika tidak ada opsi, lewati soal ini
        $opsi_stmt->close();
        continue;
    }
    
    $opsi_list = [];
    $correct_index = 0;
    $option_index = 0;
    
    while ($opsi = $opsi_result->fetch_assoc()) {
        $opsi_list[] = [
            "opsi" => $opsi['opsi'],
            "isi" => $opsi['isi'],
            "is_benar" => (bool)$opsi['is_benar']
        ];
        
        if ($opsi['is_benar']) {
            $correct_index = $option_index;
        }
        
        $option_index++;
    }
    
    $opsi_stmt->close();
    
    $soal_list[] = [
        "id" => intval($soal_id),
        "pertanyaan" => $soal['pertanyaan'],
        "opsi" => $opsi_list,
        "correct" => $correct_index
    ];
}

// ========================================
// CEK HASIL
// ========================================

if (empty($soal_list)) {
    http_response_code(404);
    echo json_encode([
        "status" => "error",
        "message" => "Tidak ada soal dengan opsi yang valid untuk quiz_id: " . $quiz_id,
        "debug" => "Pastikan tabel 'opsi_jawaban' memiliki data untuk soal-soal ini"
    ]);
    exit;
}

// ========================================
// RETURN JSON
// ========================================

http_response_code(200);
echo json_encode([
    "status" => "success",
    "data" => $soal_list,
    "count" => count($soal_list)
]);

$stmt->close();
$conn->close();
?>
