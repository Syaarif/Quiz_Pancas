<?php
/**
 * ======================================
 * Nilai Service Class
 * ======================================
 * 
 * File: quiz/includes/NilaiService.php
 * Deskripsi: Class untuk handle semua operasi terkait nilai
 * 
 * Fitur:
 * - Hitung skor dari jawaban
 * - Simpan nilai ke database
 * - Ambil nilai siswa
 * - Update nilai
 * - Query JOIN untuk rekap
 */

class NilaiService {
    private $conn;
    
    /**
     * Constructor
     * 
     * @param mysqli $conn Database connection
     */
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * Hitung skor dari jawaban siswa
     * 
     * Cara kerja:
     * 1. Bandingkan jawaban siswa dengan jawaban yang benar
     * 2. Hitung jumlah benar dan salah
     * 3. Hitung skor (jumlah_benar / total_soal * 100)
     * 
     * @param array $answers Jawaban siswa [soal_id => jawaban_index]
     * @param int $quiz_id ID quiz
     * @return array Hasil perhitungan ['skor' => float, 'benar' => int, 'salah' => int, 'total' => int]
     */
    public function calculateScore($answers, $quiz_id) {
        // Ambil semua soal untuk quiz ini
        $query = "SELECT s.id, o.opsi, o.is_benar, o.id as opsi_id
                  FROM soal s
                  LEFT JOIN opsi_jawaban o ON s.id = o.soal_id
                  WHERE s.quiz_id = ?
                  ORDER BY s.id ASC, o.opsi ASC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return ['error' => 'Prepare failed: ' . $this->conn->error];
        }
        
        $stmt->bind_param("i", $quiz_id);
        if (!$stmt->execute()) {
            return ['error' => 'Execute failed: ' . $stmt->error];
        }
        
        $result = $stmt->get_result();
        $soal_list = [];
        
        // Group soal dengan opsi-opsinya
        while ($row = $result->fetch_assoc()) {
            $soal_id = $row['id'];
            if (!isset($soal_list[$soal_id])) {
                $soal_list[$soal_id] = ['opsi' => []];
            }
            $soal_list[$soal_id]['opsi'][] = [
                'is_benar' => (bool)$row['is_benar'],
                'opsi' => $row['opsi']
            ];
        }
        
        $stmt->close();
        
        // Hitung skor
        $benar = 0;
        $salah = 0;
        $total = count($soal_list);
        
        foreach ($soal_list as $soal_id => $soal) {
            $jawaban_siswa_idx = $answers[$soal_id] ?? -1;
            
            // Cari index jawaban yang benar
            $correct_idx = 0;
            foreach ($soal['opsi'] as $idx => $opsi) {
                if ($opsi['is_benar']) {
                    $correct_idx = $idx;
                    break;
                }
            }
            
            // Bandingkan
            if ($jawaban_siswa_idx === $correct_idx) {
                $benar++;
            } else {
                $salah++;
            }
        }
        
        // Hitung persentase
        $skor = $total > 0 ? ($benar / $total) * 100 : 0;
        
        return [
            'skor' => round($skor, 2),
            'benar' => $benar,
            'salah' => $salah,
            'total' => $total
        ];
    }
    
    /**
     * Simpan nilai ke database
     * 
     * Proses:
     * 1. Hitung skor dari jawaban
     * 2. Hitung durasi pengerjaan
     * 3. Insert ke tabel nilai
     * 4. Simpan detail jawaban (opsional)
     * 
     * @param int $siswa_id ID siswa
     * @param int $quiz_id ID quiz
     * @param array $answers Jawaban siswa [soal_id => jawaban_index]
     * @param int $waktu_mulai Timestamp saat mulai (dalam detik)
     * @param int $waktu_selesai Timestamp saat selesai (dalam detik)
     * @return array ['status' => 'success'|'error', 'nilai_id' => int, 'message' => string]
     */
    public function saveNilai($siswa_id, $quiz_id, $answers, $waktu_mulai, $waktu_selesai) {
        // Hitung skor
        $score_result = $this->calculateScore($answers, $quiz_id);
        
        if (isset($score_result['error'])) {
            return ['status' => 'error', 'message' => $score_result['error']];
        }
        
        $skor = $score_result['skor'];
        $benar = $score_result['benar'];
        $salah = $score_result['salah'];
        $total = $score_result['total'];
        
        // Hitung durasi pengerjaan (dalam detik)
        $durasi = max(0, $waktu_selesai - $waktu_mulai);
        
        // Format tanggal
        $tanggal_mulai = date('Y-m-d H:i:s', $waktu_mulai);
        $tanggal_selesai = date('Y-m-d H:i:s', $waktu_selesai);
        
        // Insert ke tabel nilai
        $query = "INSERT INTO nilai 
                  (siswa_id, quiz_id, skor, jumlah_benar, jumlah_salah, jumlah_total, 
                   waktu_pengerjaan, tanggal_mulai, tanggal_selesai, created_at)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return ['status' => 'error', 'message' => 'Prepare failed: ' . $this->conn->error];
        }
        
        $stmt->bind_param("iidiiiss", 
            $siswa_id, $quiz_id, $skor, $benar, $salah, $total, 
            $durasi, $tanggal_mulai, $tanggal_selesai
        );
        
        if (!$stmt->execute()) {
            return ['status' => 'error', 'message' => 'Execute failed: ' . $stmt->error];
        }
        
        $nilai_id = $this->conn->insert_id;
        $stmt->close();
        
        // Simpan detail jawaban (opsional)
        $this->saveDetailJawaban($nilai_id, $answers, $quiz_id);
        
        return [
            'status' => 'success',
            'nilai_id' => $nilai_id,
            'message' => 'Nilai berhasil disimpan',
            'score_detail' => $score_result
        ];
    }
    
    /**
     * Simpan detail jawaban per soal (untuk analisis)
     * 
     * @param int $nilai_id ID nilai
     * @param array $answers Jawaban siswa
     * @param int $quiz_id ID quiz
     * @return bool true jika berhasil
     */
    private function saveDetailJawaban($nilai_id, $answers, $quiz_id) {
        // Check if jawaban_siswa table exists
        $check = $this->conn->query("SHOW TABLES LIKE 'jawaban_siswa'");
        if (!$check || $check->num_rows === 0) {
            return false; // Table tidak ada, skip
        }
        
        // Ambil soal untuk cek jawaban benar
        $query = "SELECT s.id, o.is_benar, o.id as opsi_id
                  FROM soal s
                  LEFT JOIN opsi_jawaban o ON s.id = o.soal_id
                  WHERE s.quiz_id = ?
                  ORDER BY s.id ASC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return false;
        
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $soal_id = $row['id'];
            $jawaban_idx = $answers[$soal_id] ?? -1;
            $is_correct = (int)$row['is_benar'];
            
            $insert_query = "INSERT INTO jawaban_siswa 
                           (nilai_id, soal_id, jawaban_index, is_correct)
                           VALUES (?, ?, ?, ?)";
            
            $insert_stmt = $this->conn->prepare($insert_query);
            if ($insert_stmt) {
                $insert_stmt->bind_param("iiii", $nilai_id, $soal_id, $jawaban_idx, $is_correct);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
        }
        
        $stmt->close();
        return true;
    }
    
    /**
     * Ambil nilai siswa untuk satu quiz
     * 
     * @param int $siswa_id ID siswa
     * @param int $quiz_id ID quiz
     * @return array Data nilai atau null
     */
    public function getNilaiSiswa($siswa_id, $quiz_id) {
        $query = "SELECT * FROM nilai 
                  WHERE siswa_id = ? AND quiz_id = ?
                  ORDER BY created_at DESC LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return null;
        
        $stmt->bind_param("ii", $siswa_id, $quiz_id);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        return $row;
    }
    
    /**
     * Ambil riwayat nilai siswa
     * 
     * @param int $siswa_id ID siswa
     * @param int $limit Jumlah record
     * @return array Array data nilai
     */
    public function getHistoriNilai($siswa_id, $limit = 10) {
        $query = "SELECT n.*, q.judul as quiz_judul, q.mapel
                  FROM nilai n
                  JOIN quiz q ON n.quiz_id = q.id
                  WHERE n.siswa_id = ?
                  ORDER BY n.tanggal_selesai DESC
                  LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return [];
        
        $stmt->bind_param("ii", $siswa_id, $limit);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        
        return $data;
    }
    
    /**
     * Ambil data lengkap untuk rekap nilai (query JOIN kompleks)
     * 
     * Menggabungkan:
     * - Siswa (nama, nomor absen, kelas_id)
     * - Kelas (tingkat, nomor)
     * - Jurusan (nama)
     * - Quiz (judul, mapel)
     * - Nilai (skor, benar, salah, waktu, tanggal)
     * 
     * @param int $kelas_id ID kelas (opsional untuk filter)
     * @param int $quiz_id ID quiz (opsional untuk filter)
     * @param array $options Opsi query ['order_by' => 'tanggal|skor|nama', 'limit' => int]
     * @return array Data lengkap siswa + quiz + nilai
     */
    public function getRekapNilaiLengkap($kelas_id = null, $quiz_id = null, $options = []) {
        $query = "SELECT 
                    s.id as siswa_id,
                    s.nama as siswa_nama,
                    s.nis as nomor_absen,
                    k.tingkat,
                    k.nomor as nomor_kelas,
                    j.nama as jurusan_nama,
                    q.id as quiz_id,
                    q.judul as quiz_judul,
                    q.mapel,
                    q.tanggal as tanggal_quiz,
                    n.id as nilai_id,
                    n.skor,
                    n.jumlah_benar,
                    n.jumlah_salah,
                    n.jumlah_total,
                    n.waktu_pengerjaan,
                    n.tanggal_mulai,
                    n.tanggal_selesai,
                    n.created_at
                  FROM siswa s
                  JOIN kelas k ON s.kelas_id = k.id
                  JOIN jurusan j ON k.jurusan_id = j.id
                  JOIN nilai n ON s.id = n.siswa_id
                  JOIN quiz q ON n.quiz_id = q.id
                  WHERE 1=1";
        
        $params = [];
        $types = "";
        
        // Filter kelas jika ada
        if ($kelas_id) {
            $query .= " AND s.kelas_id = ?";
            $params[] = $kelas_id;
            $types .= "i";
        }
        
        // Filter quiz jika ada
        if ($quiz_id) {
            $query .= " AND n.quiz_id = ?";
            $params[] = $quiz_id;
            $types .= "i";
        }
        
        // Sorting
        $order_by = $options['order_by'] ?? 'tanggal';
        switch ($order_by) {
            case 'skor':
                $query .= " ORDER BY n.skor DESC";
                break;
            case 'nama':
                $query .= " ORDER BY s.nama ASC";
                break;
            case 'tanggal':
            default:
                $query .= " ORDER BY n.tanggal_selesai DESC";
                break;
        }
        
        // Limit
        if (isset($options['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $options['limit'];
            $types .= "i";
        }
        
        // Execute query
        if (empty($params)) {
            $result = $this->conn->query($query);
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            return $data;
        } else {
            $stmt = $this->conn->prepare($query);
            if (!$stmt) return [];
            
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            
            return $data;
        }
    }
    
    /**
     * Ambil statistik nilai untuk satu kelas
     * 
     * @param int $kelas_id ID kelas
     * @param int $quiz_id ID quiz (opsional)
     * @return array ['rata_rata' => float, 'tertinggi' => int, 'terendah' => int, 'count' => int]
     */
    public function getStatistik($kelas_id, $quiz_id = null) {
        $query = "SELECT 
                    COUNT(DISTINCT n.id) as count,
                    AVG(n.skor) as rata_rata,
                    MAX(n.skor) as tertinggi,
                    MIN(n.skor) as terendah
                  FROM nilai n
                  JOIN siswa s ON n.siswa_id = s.id
                  WHERE s.kelas_id = ?";
        
        $params = [$kelas_id];
        $types = "i";
        
        if ($quiz_id) {
            $query .= " AND n.quiz_id = ?";
            $params[] = $quiz_id;
            $types .= "i";
        }
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return null;
        
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $stats = $result->fetch_assoc();
        $stmt->close();
        
        return $stats;
    }
}

?>
