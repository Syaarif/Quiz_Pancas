<?php
/**
 * TEST API - Cek apakah get_soal.php berfungsi dengan baik
 * Buka di browser: http://localhost/web_pancas_baru/quiz/test_api.php
 */

header('Content-Type: text/html; charset=utf-8');

echo "<h1>🧪 Test API get_soal.php</h1>";
echo "<hr>";

// Set session untuk test
session_start();
$_SESSION['user_id'] = 1;

echo "<h2>Cek Status Session</h2>";
echo "Session user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : "Tidak ada") . "<br><br>";

// Test setiap quiz_id
$quiz_ids = [1, 2, 3];
foreach ($quiz_ids as $quiz_id) {
    echo "<h2>Test Quiz ID: $quiz_id (Kelas " . (9 + $quiz_id) . ")</h2>";
    
    // Simulate fetch from get_soal.php
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost/web_pancas_baru/quiz/get_soal.php?quiz_id=' . $quiz_id);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . session_id());
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "HTTP Status: $http_code<br>";
    echo "<pre>";
    $data = json_decode($response, true);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    echo "</pre>";
    
    if ($data['status'] === 'success') {
        echo "✅ Soal berhasil diambil (" . count($data['data']) . " soal)<br>";
    } else {
        echo "❌ Error: " . $data['message'] . "<br>";
    }
    echo "<br>";
}

echo "<hr>";
echo "<p><a href='quiz.php'>← Kembali ke Quiz</a> | <a href='setup_database.php'>Setup Database →</a></p>";
?>
