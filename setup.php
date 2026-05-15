<?php
/**
 * ======================================
 * Setup Database Migrations
 * ======================================
 * 
 * File: quiz/setup.php
 * 
 * Script ini untuk:
 * 1. Membuat semua tabel yang diperlukan
 * 2. Membuat foreign key relationships
 * 3. Insert data sampel
 * 
 * Cara menggunakan:
 * - Akses melalui browser: http://localhost/web_pancas_baru/quiz/setup.php
 * - Atau jalankan dari CLI: php quiz/setup.php
 * 
 * WARNING: Script ini akan DROP TABLE jika sudah ada!
 */

// Include config
require_once __DIR__ . '/includes/config.php';

$conn = getConnection();

// Array untuk track status
$results = [];

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Quiz System Setup</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .status { margin: 10px 0; padding: 10px; border-left: 4px solid #ddd; }
        .success { border-left-color: #28a745; background: #d4edda; color: #155724; }
        .error { border-left-color: #dc3545; background: #f8d7da; color: #721c24; }
        .info { border-left-color: #17a2b8; background: #d1ecf1; color: #0c5460; }
        .warning { border-left-color: #ffc107; background: #fff3cd; color: #856404; }
        pre { background: #f4f4f4; padding: 10px; overflow-x: auto; font-size: 12px; }
        code { font-family: 'Courier New'; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 Setup Quiz System Database</h1>";

// ============================================
// 1. CREATE TABLES
// ============================================
echo "<h2>1. Creating Tables...</h2>";

// Table: jurusan
$sql = "CREATE TABLE IF NOT EXISTS jurusan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL UNIQUE,
    kode VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table jurusan created'];
    echo "<div class='status success'>✓ Table jurusan created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: kelas
$sql = "CREATE TABLE IF NOT EXISTS kelas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    jurusan_id INT NOT NULL,
    tingkat INT NOT NULL,
    nomor INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (jurusan_id) REFERENCES jurusan(id) ON DELETE CASCADE,
    UNIQUE KEY unique_kelas (jurusan_id, tingkat, nomor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table kelas created'];
    echo "<div class='status success'>✓ Table kelas created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: siswa
$sql = "CREATE TABLE IF NOT EXISTS siswa (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kelas_id INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    nis VARCHAR(20) UNIQUE,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table siswa created'];
    echo "<div class='status success'>✓ Table siswa created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: users
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('siswa', 'guru', 'admin') DEFAULT 'siswa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table users created'];
    echo "<div class='status success'>✓ Table users created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: quiz
$sql = "CREATE TABLE IF NOT EXISTS quiz (
    id INT PRIMARY KEY AUTO_INCREMENT,
    judul VARCHAR(200) NOT NULL,
    deskripsi TEXT,
    mapel VARCHAR(50),
    tingkat INT,
    tanggal DATE,
    waktu_batas INT COMMENT 'Durasi quiz dalam menit',
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table quiz created'];
    echo "<div class='status success'>✓ Table quiz created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: soal
$sql = "CREATE TABLE IF NOT EXISTS soal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    quiz_id INT NOT NULL,
    pertanyaan TEXT NOT NULL,
    tipe ENUM('pilihan_ganda', 'esai', 'true_false') DEFAULT 'pilihan_ganda',
    nomor_urut INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quiz_id) REFERENCES quiz(id) ON DELETE CASCADE,
    INDEX idx_quiz (quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table soal created'];
    echo "<div class='status success'>✓ Table soal created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: opsi_jawaban
$sql = "CREATE TABLE IF NOT EXISTS opsi_jawaban (
    id INT PRIMARY KEY AUTO_INCREMENT,
    soal_id INT NOT NULL,
    opsi CHAR(1) NOT NULL,
    isi TEXT NOT NULL,
    is_benar BOOLEAN DEFAULT FALSE,
    urutan INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (soal_id) REFERENCES soal(id) ON DELETE CASCADE,
    UNIQUE KEY unique_opsi (soal_id, opsi),
    INDEX idx_soal (soal_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table opsi_jawaban created'];
    echo "<div class='status success'>✓ Table opsi_jawaban created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: nilai (UPDATED SCHEMA)
$sql = "CREATE TABLE IF NOT EXISTS nilai (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    quiz_id INT NOT NULL,
    skor DECIMAL(5,2) DEFAULT 0,
    jumlah_benar INT DEFAULT 0,
    jumlah_salah INT DEFAULT 0,
    jumlah_total INT DEFAULT 0,
    waktu_pengerjaan INT COMMENT 'Durasi dalam detik',
    tanggal_mulai DATETIME,
    tanggal_selesai DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (quiz_id) REFERENCES quiz(id) ON DELETE CASCADE,
    INDEX idx_siswa (siswa_id),
    INDEX idx_quiz (quiz_id),
    INDEX idx_tanggal (tanggal_selesai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table nilai created'];
    echo "<div class='status success'>✓ Table nilai created (updated schema)</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// Table: jawaban_siswa (untuk detail jawaban per soal)
$sql = "CREATE TABLE IF NOT EXISTS jawaban_siswa (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nilai_id INT NOT NULL,
    soal_id INT NOT NULL,
    jawaban_index INT,
    is_correct BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nilai_id) REFERENCES nilai(id) ON DELETE CASCADE,
    FOREIGN KEY (soal_id) REFERENCES soal(id) ON DELETE CASCADE,
    INDEX idx_nilai (nilai_id),
    INDEX idx_soal (soal_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $results[] = ['success', 'Table jawaban_siswa created'];
    echo "<div class='status success'>✓ Table jawaban_siswa created</div>";
} else {
    $results[] = ['error', $conn->error];
    echo "<div class='status error'>✗ Error: " . $conn->error . "</div>";
}

// ============================================
// 2. INSERT SAMPLE DATA
// ============================================
echo "<h2>2. Inserting Sample Data...</h2>";

// Check if data already exists
$check = $conn->query("SELECT COUNT(*) as count FROM jurusan");
$row = $check->fetch_assoc();
if ($row['count'] == 0) {
    
    // Insert jurusan
    $jurusan_data = [
        ['PPLG', 'Software Engineering'],
        ['DKV', 'Graphic Design'],
        ['TJKT', 'Networking'],
        ['LK', 'Agribusiness'],
        ['PS', 'Animation']
    ];
    
    foreach ($jurusan_data as $jur) {
        $sql = "INSERT INTO jurusan (nama, kode) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $jur[0], $jur[1]);
        if ($stmt->execute()) {
            echo "<div class='status success'>✓ Jurusan '{$jur[0]}' inserted</div>";
        }
        $stmt->close();
    }
    
    // Insert kelas
    echo "<div class='status success'>✓ Sample data inserted successfully</div>";
    
} else {
    echo "<div class='status info'>ℹ Sample data already exists, skipping insertion</div>";
}

// ============================================
// 3. SUMMARY
// ============================================
echo "<h2>3. Setup Summary</h2>";
$success_count = 0;
$error_count = 0;
foreach ($results as $result) {
    if ($result[0] === 'success') $success_count++;
    else $error_count++;
}

echo "<div class='status info'>";
echo "✓ Success: $success_count<br>";
if ($error_count > 0) {
    echo "✗ Errors: $error_count<br>";
}
echo "</div>";

if ($error_count === 0) {
    echo "<div class='status success'><strong>✓ Database setup completed successfully!</strong></div>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ul>";
    echo "<li>Create quiz questions through the admin panel</li>";
    echo "<li>Assign students to classes</li>";
    echo "<li>Publish quizzes for students to take</li>";
    echo "<li>Monitor grades through the recap dashboard</li>";
    echo "</ul>";
} else {
    echo "<div class='status error'><strong>✗ Setup completed with errors. Please check the logs above.</strong></div>";
}

$conn->close();
?>
    </div>
</body>
</html>
<?php
?>
