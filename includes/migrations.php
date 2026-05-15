<?php
/**
 * ======================================
 * Database Migration & Schema
 * ======================================
 * 
 * File: quiz/includes/migrations.php
 * Deskripsi: Script untuk membuat/update struktur tabel database
 * 
 * Cara pakai:
 * 1. Include file ini: include 'includes/migrations.php';
 * 2. Panggil: runMigrations($conn);
 */

/**
 * Jalankan semua migrasi
 * 
 * @param mysqli $conn Database connection
 * @return array Status hasil migrasi
 */
function runMigrations($conn) {
    $results = [];
    
    // Migrasi 1: Pastikan tabel nilai ada dengan struktur lengkap
    $results[] = migrateTabelNilai($conn);
    
    // Migrasi 2: Tambah kolom jika belum ada
    $results[] = addNilaiColumns($conn);
    
    return $results;
}

/**
 * Buat/Update tabel nilai
 * 
 * STRUKTUR TABEL NILAI:
 * - id: ID unik untuk setiap pengerjaan
 * - siswa_id: FK ke tabel siswa
 * - quiz_id: FK ke tabel quiz
 * - skor: Nilai akhir (0-100)
 * - jumlah_benar: Jumlah jawaban benar
 * - jumlah_salah: Jumlah jawaban salah
 * - waktu_pengerjaan: Durasi dalam detik
 * - tanggal_mulai: Kapan siswa mulai quiz
 * - tanggal_selesai: Kapan siswa selesai quiz
 * - created_at: Timestamp pembuatan record
 */
function migrateTabelNilai($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS nilai (
        id INT PRIMARY KEY AUTO_INCREMENT,
        siswa_id INT NOT NULL,
        quiz_id INT NOT NULL,
        skor DECIMAL(5, 2) NOT NULL DEFAULT 0,
        jumlah_benar INT NOT NULL DEFAULT 0,
        jumlah_salah INT NOT NULL DEFAULT 0,
        jumlah_total INT NOT NULL DEFAULT 0,
        waktu_pengerjaan INT NOT NULL DEFAULT 0 COMMENT 'Durasi dalam detik',
        tanggal_mulai DATETIME DEFAULT NULL,
        tanggal_selesai DATETIME DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
        FOREIGN KEY (quiz_id) REFERENCES quiz(id) ON DELETE CASCADE,
        INDEX idx_siswa_quiz (siswa_id, quiz_id),
        INDEX idx_tanggal (tanggal_selesai)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql)) {
        return ['status' => 'success', 'message' => '✅ Tabel nilai berhasil dibuat/diverifikasi'];
    } else {
        return ['status' => 'error', 'message' => '❌ Error tabel nilai: ' . $conn->error];
    }
}

/**
 * Tambah kolom ke tabel nilai jika belum ada
 */
function addNilaiColumns($conn) {
    $columns = [
        'skor' => "ALTER TABLE nilai ADD COLUMN skor DECIMAL(5, 2) NOT NULL DEFAULT 0 AFTER quiz_id",
        'jumlah_benar' => "ALTER TABLE nilai ADD COLUMN jumlah_benar INT NOT NULL DEFAULT 0 AFTER skor",
        'jumlah_salah' => "ALTER TABLE nilai ADD COLUMN jumlah_salah INT NOT NULL DEFAULT 0 AFTER jumlah_benar",
        'jumlah_total' => "ALTER TABLE nilai ADD COLUMN jumlah_total INT NOT NULL DEFAULT 0 AFTER jumlah_salah",
        'waktu_pengerjaan' => "ALTER TABLE nilai ADD COLUMN waktu_pengerjaan INT NOT NULL DEFAULT 0 AFTER jumlah_total",
        'tanggal_mulai' => "ALTER TABLE nilai ADD COLUMN tanggal_mulai DATETIME DEFAULT NULL AFTER waktu_pengerjaan",
        'updated_at' => "ALTER TABLE nilai ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at"
    ];
    
    $results = [];
    foreach ($columns as $name => $query) {
        // Check if column exists
        $check = $conn->query("SHOW COLUMNS FROM nilai LIKE '$name'");
        if ($check && $check->num_rows == 0) {
            if ($conn->query($query)) {
                $results[] = "✅ Kolom '$name' berhasil ditambahkan";
            } else {
                $results[] = "⚠️ Kolom '$name' sudah ada atau error: " . $conn->error;
            }
        }
    }
    
    return ['status' => 'success', 'message' => implode(', ', $results)];
}

/**
 * Buat tabel jawaban siswa (untuk tracking jawaban per soal)
 * Opsional: untuk analisis detail
 */
function migrateTabelJawabanSiswa($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS jawaban_siswa (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nilai_id INT NOT NULL,
        soal_id INT NOT NULL,
        jawaban_index INT,
        is_correct BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        
        FOREIGN KEY (nilai_id) REFERENCES nilai(id) ON DELETE CASCADE,
        FOREIGN KEY (soal_id) REFERENCES soal(id) ON DELETE CASCADE,
        UNIQUE KEY unique_jawaban (nilai_id, soal_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($sql)) {
        return ['status' => 'success', 'message' => '✅ Tabel jawaban_siswa berhasil dibuat'];
    } else {
        return ['status' => 'error', 'message' => '❌ Error tabel jawaban_siswa: ' . $conn->error];
    }
}

?>
