<?php
/**
 * ======================================
 * API Endpoint: Submit Quiz
 * ======================================
 * 
 * File: quiz/api/process_submit_quiz.php
 * Method: POST
 * 
 * Input JSON:
 * {
 *   "quiz_id": 1,
 *   "answers": {
 *     "1": 0,      // soal_id => jawaban_index
 *     "2": 2,
 *     "3": 1
 *   },
 *   "waktu_mulai": 1704067200,     // Unix timestamp
 *   "waktu_selesai": 1704067800
 * }
 * 
 * Output JSON:
 * {
 *   "status": "success",
 *   "message": "Nilai berhasil disimpan",
 *   "nilai_id": 15,
 *   "score_detail": {
 *     "skor": 85.5,
 *     "benar": 6,
 *     "salah": 1,
 *     "total": 7
 *   }
 * }
 */

// Set header JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Hanya terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit();
}

// Include config dan service
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/NilaiService.php';

try {
    // Ambil input JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validasi input
    if (!isset($data['quiz_id']) || !isset($data['answers']) || 
        !isset($data['waktu_mulai']) || !isset($data['waktu_selesai'])) {
        throw new Exception('Missing required parameters: quiz_id, answers, waktu_mulai, waktu_selesai');
    }
    
    $quiz_id = (int)$data['quiz_id'];
    $answers = (array)$data['answers'];
    $waktu_mulai = (int)$data['waktu_mulai'];
    $waktu_selesai = (int)$data['waktu_selesai'];
    
    // Validasi waktu
    if ($waktu_mulai > $waktu_selesai) {
        throw new Exception('Invalid time range: waktu_mulai harus lebih kecil dari waktu_selesai');
    }
    
    if ($waktu_selesai - $waktu_mulai > 3600 * 24) { // Max 24 jam
        throw new Exception('Quiz duration too long (max 24 hours)');
    }
    
    // Get siswa_id dari session
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        throw new Exception('Unauthorized: Please login first');
    }
    
    $siswa_id = (int)$_SESSION['user_id'];
    
    // Validasi quiz ada
    $conn = getConnection();
    $check_quiz = $conn->prepare("SELECT id FROM quiz WHERE id = ?");
    $check_quiz->bind_param("i", $quiz_id);
    $check_quiz->execute();
    if ($check_quiz->get_result()->num_rows === 0) {
        http_response_code(400);
        throw new Exception("Quiz not found: quiz_id = $quiz_id");
    }
    $check_quiz->close();
    
    // Validasi siswa ada
    $check_siswa = $conn->prepare("SELECT id FROM siswa WHERE id = ?");
    $check_siswa->bind_param("i", $siswa_id);
    $check_siswa->execute();
    if ($check_siswa->get_result()->num_rows === 0) {
        http_response_code(400);
        throw new Exception("Student not found: siswa_id = $siswa_id");
    }
    $check_siswa->close();
    
    // Process submit quiz
    $nilaiService = new NilaiService($conn);
    $result = $nilaiService->saveNilai($siswa_id, $quiz_id, $answers, $waktu_mulai, $waktu_selesai);
    
    // Return response
    if ($result['status'] === 'success') {
        http_response_code(200);
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
