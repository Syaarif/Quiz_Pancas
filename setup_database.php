<?php
/**
 * SETUP DATABASE UNTUK QUIZ PANCASILA
 * Buka di browser: http://localhost/web_pancas_baru/quiz/setup_database.php
 */

include 'koneksi.php';

echo "<h1>Setup Database Quiz Pancasila</h1>";
echo "<hr>";

// 1. Buat tabel soal
$soal_table = "CREATE TABLE IF NOT EXISTS soal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    quiz_id INT NOT NULL,
    pertanyaan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_soal (id)
)";

if ($conn->query($soal_table)) {
    echo "✅ Tabel 'soal' berhasil dibuat/sudah ada<br>";
} else {
    echo "❌ Gagal membuat tabel 'soal': " . $conn->error . "<br>";
}

// 2. Buat tabel opsi_jawaban
$opsi_table = "CREATE TABLE IF NOT EXISTS opsi_jawaban (
    id INT PRIMARY KEY AUTO_INCREMENT,
    soal_id INT NOT NULL,
    opsi VARCHAR(1) NOT NULL,
    isi TEXT NOT NULL,
    is_benar BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (soal_id) REFERENCES soal(id) ON DELETE CASCADE
)";

if ($conn->query($opsi_table)) {
    echo "✅ Tabel 'opsi_jawaban' berhasil dibuat/sudah ada<br>";
} else {
    echo "❌ Gagal membuat tabel 'opsi_jawaban': " . $conn->error . "<br>";
}

echo "<hr>";
echo "<h2>Cek Status Tabel</h2>";

// Cek soal table
$check_soal = $conn->query("SELECT COUNT(*) as count FROM soal");
if ($check_soal) {
    $row = $check_soal->fetch_assoc();
    echo "Jumlah soal di database: " . $row['count'] . "<br>";
} else {
    echo "⚠️ Tidak bisa query tabel soal<br>";
}

// Cek opsi table
$check_opsi = $conn->query("SELECT COUNT(*) as count FROM opsi_jawaban");
if ($check_opsi) {
    $row = $check_opsi->fetch_assoc();
    echo "Jumlah opsi jawaban di database: " . $row['count'] . "<br>";
} else {
    echo "⚠️ Tidak bisa query tabel opsi_jawaban<br>";
}

echo "<hr>";
echo "<h2>Insert Data Sample (Hanya Jalankan Sekali)</h2>";

// Cek apakah sudah ada data
$check = $conn->query("SELECT COUNT(*) as count FROM soal WHERE quiz_id = 1");
$row = $check->fetch_assoc();

if ($row['count'] == 0) {
    echo "<p>Menambahkan data sample untuk Kelas 10...</p>";
    
    // Soal 1
    $insert_soal_1 = "INSERT INTO soal (quiz_id, pertanyaan) VALUES (1, 'Berapa jumlah sila dalam Pancasila?')";
    if ($conn->query($insert_soal_1)) {
        $soal_id_1 = $conn->insert_id;
        $options_1 = [
            ['A', '3 sila', false],
            ['B', '5 sila', true],
            ['C', '7 sila', false],
            ['D', '10 sila', false],
            ['E', '2 sila', false]
        ];
        
        foreach ($options_1 as $opt) {
            $insert_opsi = "INSERT INTO opsi_jawaban (soal_id, opsi, isi, is_benar) VALUES ($soal_id_1, '{$opt[0]}', '{$opt[1]}', " . ($opt[2] ? 1 : 0) . ")";
            $conn->query($insert_opsi);
        }
        echo "✅ Soal 1 berhasil ditambahkan<br>";
    }
    
    // Soal 2
    $insert_soal_2 = "INSERT INTO soal (quiz_id, pertanyaan) VALUES (1, 'Sila pertama Pancasila adalah...')";
    if ($conn->query($insert_soal_2)) {
        $soal_id_2 = $conn->insert_id;
        $options_2 = [
            ['A', 'Ketuhanan Yang Maha Esa', true],
            ['B', 'Kemanusiaan yang adil dan beradab', false],
            ['C', 'Persatuan Indonesia', false],
            ['D', 'Kerakyatan yang dipimpin oleh hikmat kebijaksanaan', false],
            ['E', 'Keadilan sosial bagi seluruh rakyat Indonesia', false]
        ];
        
        foreach ($options_2 as $opt) {
            $insert_opsi = "INSERT INTO opsi_jawaban (soal_id, opsi, isi, is_benar) VALUES ($soal_id_2, '{$opt[0]}', '{$opt[1]}', " . ($opt[2] ? 1 : 0) . ")";
            $conn->query($insert_opsi);
        }
        echo "✅ Soal 2 berhasil ditambahkan<br>";
    }
    
    echo "<p><strong>Data sample berhasil ditambahkan!</strong></p>";
} else {
    echo "<p>✅ Data sample sudah ada (" . $row['count'] . " soal)</p>";
}

echo "<hr>";
echo "<p><a href='quiz.php'>← Kembali ke Quiz</a></p>";

$conn->close();
?>
