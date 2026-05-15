<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'koneksi.php';

// ========================================
// VALIDASI SESSION
// ========================================

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "message" => "Sesi tidak valid atau belum login"
    ]);
    exit;
}

// ========================================
// VALIDASI METHOD & DATA
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Metode request harus POST"
    ]);
    exit;
}

if (!isset($_POST['quiz_id']) || !isset($_POST['nilai'])) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Parameter quiz_id dan nilai harus diisi"
    ]);
    exit;
}

// ========================================
// SANITASI & VALIDASI DATA
// ========================================

$user_id = intval($_SESSION['user_id']);
$quiz_id = intval($_POST['quiz_id']);
$nilai = intval($_POST['nilai']);

if ($quiz_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "quiz_id harus berupa angka positif"
    ]);
    exit;
}

if ($nilai < 0 || $nilai > 100) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Nilai harus antara 0-100"
    ]);
    exit;
}

// ========================================
// SIMPAN KE DATABASE
// ========================================

$stmt = $conn->prepare("INSERT INTO nilai (user_id, quiz_id, nilai, tanggal) VALUES (?, ?, ?, NOW())");

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Error persiapan query: " . $conn->error
    ]);
    exit;
}

$stmt->bind_param("iii", $user_id, $quiz_id, $nilai);

if ($stmt->execute()) {
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "message" => "Nilai berhasil disimpan",
        "data" => [
            "user_id" => $user_id,
            "quiz_id" => $quiz_id,
            "nilai" => $nilai
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Error saat menyimpan: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>