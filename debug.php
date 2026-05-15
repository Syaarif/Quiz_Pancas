<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    "status" => "debug",
    "session" => [
        "user_id" => $_SESSION['user_id'] ?? "NOT SET",
        "role" => $_SESSION['role'] ?? "NOT SET"
    ],
    "files" => [
        "get_soal.php" => file_exists('get_soal.php') ? "EXISTS" : "NOT FOUND",
        "simpan_nilai.php" => file_exists('simpan_nilai.php') ? "EXISTS" : "NOT FOUND",
        "koneksi.php" => file_exists('koneksi.php') ? "EXISTS" : "NOT FOUND"
    ]
], JSON_PRETTY_PRINT);
?>
