<?php
/**
 * ======================================
 * Quiz Queries Helper
 * ======================================
 * 
 * File: quiz/includes/queries.php
 * 
 * Deskripsi: Collection semua query yang sering digunakan
 * untuk report dan rekap nilai
 */

class QuizQueries {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * Get daftar kelas yang tersedia
     * 
     * @return array Daftar kelas dengan jurusan
     */
    public function getKelasList() {
        $query = "SELECT k.id, k.tingkat, k.nomor, j.nama as jurusan_nama
                  FROM kelas k
                  JOIN jurusan j ON k.jurusan_id = j.id
                  ORDER BY j.nama ASC, k.tingkat ASC, k.nomor ASC";
        
        $result = $this->conn->query($query);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }
    
    /**
     * Get daftar siswa dalam satu kelas
     * 
     * @param int $kelas_id ID kelas
     * @return array Daftar siswa
     */
    public function getSiswaByKelas($kelas_id) {
        $query = "SELECT s.id, s.nama, s.nis, k.tingkat, k.nomor, j.nama as jurusan_nama
                  FROM siswa s
                  JOIN kelas k ON s.kelas_id = k.id
                  JOIN jurusan j ON k.jurusan_id = j.id
                  WHERE s.kelas_id = ?
                  ORDER BY s.nama ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $kelas_id);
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
     * Get daftar quiz yang published
     * 
     * @param int $tingkat Tingkat kelas (opsional)
     * @return array Daftar quiz
     */
    public function getQuizList($tingkat = null) {
        $query = "SELECT id, judul, mapel, tingkat, tanggal, waktu_batas
                  FROM quiz
                  WHERE status = 'published'";
        
        if ($tingkat) {
            $query .= " AND tingkat = " . (int)$tingkat;
        }
        
        $query .= " ORDER BY tanggal DESC";
        
        $result = $this->conn->query($query);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }
    
    /**
     * Get detail jawaban siswa untuk satu quiz
     * 
     * @param int $nilai_id ID nilai (record quiz attempt)
     * @return array Detail jawaban per soal
     */
    public function getDetailJawabanSiswa($nilai_id) {
        $query = "SELECT 
                    js.id,
                    js.soal_id,
                    s.pertanyaan,
                    s.nomor_urut,
                    js.jawaban_index,
                    js.is_correct,
                    oj.isi as jawaban_terpilih,
                    oj_correct.isi as jawaban_benar,
                    oj_correct.opsi as opsi_benar
                  FROM jawaban_siswa js
                  JOIN soal s ON js.soal_id = s.id
                  LEFT JOIN opsi_jawaban oj ON s.id = oj.soal_id AND oj.opsi = CHAR(65 + js.jawaban_index)
                  LEFT JOIN opsi_jawaban oj_correct ON s.id = oj_correct.soal_id AND oj_correct.is_benar = TRUE
                  WHERE js.nilai_id = ?
                  ORDER BY s.nomor_urut ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $nilai_id);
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
     * Get semua nilai untuk satu siswa di satu quiz
     * (untuk history attempt)
     * 
     * @param int $siswa_id ID siswa
     * @param int $quiz_id ID quiz
     * @return array Riwayat attempt dengan sorting by tanggal DESC
     */
    public function getNilaiSiswaPerQuiz($siswa_id, $quiz_id) {
        $query = "SELECT n.*, q.judul as quiz_judul
                  FROM nilai n
                  JOIN quiz q ON n.quiz_id = q.id
                  WHERE n.siswa_id = ? AND n.quiz_id = ?
                  ORDER BY n.tanggal_selesai DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $siswa_id, $quiz_id);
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
     * Get ranking siswa dalam kelas untuk satu quiz
     * 
     * @param int $kelas_id ID kelas
     * @param int $quiz_id ID quiz
     * @return array Ranking dengan nama, skor, ranking
     */
    public function getRankingKelasByQuiz($kelas_id, $quiz_id) {
        $query = "SELECT 
                    ROW_NUMBER() OVER (ORDER BY n.skor DESC) as ranking,
                    s.id as siswa_id,
                    s.nama,
                    s.nis,
                    n.skor,
                    n.jumlah_benar,
                    n.jumlah_salah,
                    n.tanggal_selesai
                  FROM nilai n
                  JOIN siswa s ON n.siswa_id = s.id
                  WHERE s.kelas_id = ? AND n.quiz_id = ?
                  ORDER BY n.skor DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $kelas_id, $quiz_id);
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
     * Get rerata skor siswa per mapel
     * 
     * @param int $siswa_id ID siswa
     * @return array Rata-rata skor per mapel
     */
    public function getRerataSiswaPerMapel($siswa_id) {
        $query = "SELECT 
                    q.mapel,
                    COUNT(DISTINCT n.id) as jumlah_attempt,
                    AVG(n.skor) as rerata_skor,
                    MAX(n.skor) as skor_tertinggi,
                    MIN(n.skor) as skor_terendah
                  FROM nilai n
                  JOIN quiz q ON n.quiz_id = q.id
                  WHERE n.siswa_id = ?
                  GROUP BY q.mapel
                  ORDER BY rerata_skor DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $siswa_id);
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
     * Get soal yang paling banyak dijawab salah di satu quiz
     * 
     * @param int $quiz_id ID quiz
     * @param int $limit Berapa soal paling top
     * @return array Soal dengan persentase kesalahan
     */
    public function getSoalTerbanyakSalah($quiz_id, $limit = 5) {
        $query = "SELECT 
                    s.id,
                    s.pertanyaan,
                    COUNT(js.id) as total_jawaban,
                    SUM(CASE WHEN js.is_correct = 0 THEN 1 ELSE 0 END) as jumlah_salah,
                    ROUND(SUM(CASE WHEN js.is_correct = 0 THEN 1 ELSE 0 END) / COUNT(js.id) * 100, 2) as persentase_salah
                  FROM soal s
                  LEFT JOIN jawaban_siswa js ON s.id = js.soal_id
                  LEFT JOIN nilai n ON js.nilai_id = n.id
                  WHERE s.quiz_id = ?
                  GROUP BY s.id
                  HAVING total_jawaban > 0
                  ORDER BY persentase_salah DESC
                  LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $quiz_id, $limit);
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
     * Get analisis distribusi skor untuk satu quiz
     * 
     * @param int $quiz_id ID quiz
     * @return array Distribusi skor: 0-20, 21-40, 41-60, 61-80, 81-100
     */
    public function getDistribusiSkor($quiz_id) {
        $ranges = [
            ['label' => '0-20%', 'min' => 0, 'max' => 20],
            ['label' => '21-40%', 'min' => 21, 'max' => 40],
            ['label' => '41-60%', 'min' => 41, 'max' => 60],
            ['label' => '61-80%', 'min' => 61, 'max' => 80],
            ['label' => '81-100%', 'min' => 81, 'max' => 100]
        ];
        
        $data = [];
        foreach ($ranges as $range) {
            $query = "SELECT COUNT(*) as count FROM nilai 
                      WHERE quiz_id = ? AND skor >= ? AND skor <= ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iii", $quiz_id, $range['min'], $range['max']);
            $stmt->execute();
            
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            $data[] = [
                'label' => $range['label'],
                'count' => $row['count']
            ];
            
            $stmt->close();
        }
        
        return $data;
    }
    
    /**
     * Get total waktu pengerjaan quiz per siswa
     * (untuk analisis kecepatan kerja)
     * 
     * @param int $quiz_id ID quiz
     * @return array Daftar siswa dengan waktu pengerjaan
     */
    public function getWaktuPengerjaan($quiz_id) {
        $query = "SELECT 
                    s.nama,
                    n.waktu_pengerjaan,
                    ROUND(n.waktu_pengerjaan / 60, 2) as waktu_menit,
                    n.skor,
                    n.tanggal_selesai
                  FROM nilai n
                  JOIN siswa s ON n.siswa_id = s.id
                  WHERE n.quiz_id = ?
                  ORDER BY n.waktu_pengerjaan ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $quiz_id);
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

?>
