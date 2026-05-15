<?php
/**
 * ======================================
 * Database Configuration & Helper
 * ======================================
 * 
 * File: quiz/includes/config.php
 * Deskripsi: Konfigurasi database dan fungsi-fungsi helper
 * Keamanan: Menggunakan MySQLi dengan prepared statements
 */

// ==========================================
// DATABASE CONFIGURATION
// ==========================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_pancas');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Koneksi database gagal: ' . $conn->connect_error
    ]));
}

// Set charset
$conn->set_charset("utf8mb4");

// ==========================================
// HELPER FUNCTIONS
// ==========================================

/**
 * Execute query dengan prepared statement
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL query
 * @param array $params Parameter values
 * @param string $types Parameter types (s=string, i=integer, d=double, b=blob)
 * @return mysqli_stmt|bool Statement object atau false jika error
 * 
 * Contoh:
 * $stmt = executeQuery($conn, "SELECT * FROM siswa WHERE id = ?", [5], "i");
 */
function executeQuery($conn, $query, $params = [], $types = "") {
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        return false;
    }
    
    if (!empty($params) && !empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        return false;
    }
    
    return $stmt;
}

/**
 * Ambil hasil query sebagai array
 * 
 * @param mysqli_stmt $stmt Statement object
 * @return array Array hasil query
 * 
 * Contoh:
 * $data = getResultArray($stmt);
 */
function getResultArray($stmt) {
    $result = $stmt->get_result();
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    $stmt->close();
    return $data;
}

/**
 * Ambil satu baris hasil query
 * 
 * @param mysqli_stmt $stmt Statement object
 * @return array|null Satu baris data atau null
 * 
 * Contoh:
 * $siswa = getSingleRow($stmt);
 */
function getSingleRow($stmt) {
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}

/**
 * Get user info dari session
 * 
 * @return array User data
 */
function getUserInfo() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'nama' => $_SESSION['nama'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'kelas_id' => $_SESSION['kelas_id'] ?? null
    ];
}

/**
 * Check if user is logged in
 * 
 * @param string $required_role Role yang dibutuhkan (siswa, guru, admin)
 * @return bool true jika valid, false jika tidak
 */
function isLoggedIn($required_role = null) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    if ($required_role && $_SESSION['role'] !== $required_role) {
        return false;
    }
    
    return true;
}

/**
 * Hitung skor dari jawaban
 * 
 * @param array $answers Array jawaban siswa [soal_id => jawaban_index]
 * @param array $quiz_data Data quiz dari database
 * @return array ['skor' => int, 'benar' => int, 'salah' => int, 'total' => int]
 * 
 * Contoh:
 * $result = calculateScore($answers, $quiz_data);
 * echo "Skor: {$result['skor']}, Benar: {$result['benar']}, Salah: {$result['salah']}";
 */
function calculateScore($answers, $quiz_data) {
    $benar = 0;
    $salah = 0;
    $total = count($quiz_data);
    
    // Iterasi setiap soal
    foreach ($quiz_data as $soal) {
        $soal_id = $soal['id'];
        $jawaban_siswa = $answers[$soal_id] ?? null;
        
        // Cari index jawaban yang benar
        $correct_index = null;
        foreach ($soal['opsi'] as $idx => $opsi) {
            if ($opsi['is_benar']) {
                $correct_index = $idx;
                break;
            }
        }
        
        // Bandingkan dengan jawaban siswa
        if ($jawaban_siswa === $correct_index) {
            $benar++;
        } else {
            $salah++;
        }
    }
    
    // Hitung skor (misal: benar/total * 100)
    $skor = ($benar / $total) * 100;
    
    return [
        'skor' => round($skor, 2),
        'benar' => $benar,
        'salah' => $salah,
        'total' => $total
    ];
}

/**
 * Format tanggal ke format Indonesia
 * 
 * @param string $date Tanggal (format: YYYY-MM-DD atau YYYY-MM-DD HH:MM:SS)
 * @param string $format Format output (full, date, time)
 * @return string Tanggal terformat
 * 
 * Contoh:
 * echo formatDate('2024-01-15', 'full'); // 15 Januari 2024 10:30
 */
function formatDate($date, $format = 'full') {
    if (!$date) return '-';
    
    $bulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($date);
    $day = date('d', $timestamp);
    $month_idx = (int)date('m', $timestamp) - 1;
    $year = date('Y', $timestamp);
    $time = date('H:i', $timestamp);
    
    switch ($format) {
        case 'full':
            return "$day {$bulan[$month_idx]} $year $time";
        case 'date':
            return "$day {$bulan[$month_idx]} $year";
        case 'time':
            return $time;
        default:
            return $date;
    }
}

/**
 * Convert detik ke format mm:ss
 * 
 * @param int $seconds Jumlah detik
 * @return string Format mm:ss
 * 
 * Contoh:
 * echo secondsToTime(125); // 02:05
 */
function secondsToTime($seconds) {
    $mins = floor($seconds / 60);
    $secs = $seconds % 60;
    return sprintf("%02d:%02d", $mins, $secs);
}

/**
 * Sanitize input
 * 
 * @param string $input Input dari user
 * @return string Input yang sudah di-sanitize
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect dengan pesan
 * 
 * @param string $url URL tujuan
 * @param array $data Data untuk di-set ke session
 * @return void
 */
function redirect($url, $data = []) {
    foreach ($data as $key => $value) {
        $_SESSION[$key] = $value;
    }
    header("Location: $url");
    exit;
}

/**
 * Kirim JSON response
 * 
 * @param array $data Response data
 * @param int $http_code HTTP status code
 * @return void
 */
function sendJSON($data, $http_code = 200) {
    http_response_code($http_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

?>
