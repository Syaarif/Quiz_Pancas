<?php
/**
 * ======================================
 * Detail Nilai Siswa untuk Satu Quiz Attempt
 * ======================================
 * 
 * File: quiz/teacher/detail_nilai.php
 * 
 * Akses: http://localhost/web_pancas_baru/quiz/teacher/detail_nilai.php?nilai_id=15
 * 
 * Menampilkan:
 * - Info siswa & quiz
 * - Statistik nilai
 * - Detail jawaban per soal
 * - Feedback/analisis
 */

session_start();

// Cek guru/admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || 
    ($_SESSION['role'] !== 'guru' && $_SESSION['role'] !== 'admin')) {
    header('Location: ../masuk/login_guru.php');
    exit();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/NilaiService.php';
require_once __DIR__ . '/../includes/queries.php';

$conn = getConnection();
$queries = new QuizQueries($conn);

// Get nilai_id
$nilai_id = isset($_GET['nilai_id']) ? (int)$_GET['nilai_id'] : 0;

if (!$nilai_id) {
    die("Nilai ID tidak ditemukan");
}

// Ambil data nilai lengkap
$query = "SELECT 
            n.id,
            n.siswa_id,
            n.quiz_id,
            n.skor,
            n.jumlah_benar,
            n.jumlah_salah,
            n.jumlah_total,
            n.waktu_pengerjaan,
            n.tanggal_mulai,
            n.tanggal_selesai,
            s.nama as siswa_nama,
            s.nis as nomor_absen,
            k.tingkat,
            k.nomor as nomor_kelas,
            j.nama as jurusan_nama,
            q.judul as quiz_judul,
            q.mapel
          FROM nilai n
          JOIN siswa s ON n.siswa_id = s.id
          JOIN kelas k ON s.kelas_id = k.id
          JOIN jurusan j ON k.jurusan_id = j.id
          JOIN quiz q ON n.quiz_id = q.id
          WHERE n.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $nilai_id);
$stmt->execute();
$nilai_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$nilai_data) {
    die("Data nilai tidak ditemukan");
}

// Ambil detail jawaban per soal
$detail_jawaban = $queries->getDetailJawabanSiswa($nilai_id);

// Hitung waktu pengerjaan dalam menit
$waktu_menit = round($nilai_data['waktu_pengerjaan'] / 60, 2);
$waktu_rata_per_soal = round($nilai_data['waktu_pengerjaan'] / $nilai_data['jumlah_total'], 2);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Nilai - <?php echo htmlspecialchars($nilai_data['siswa_nama']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
        }
        
        header .container {
            padding: 30px 20px;
        }
        
        h1 {
            font-size: 26px;
            margin-bottom: 10px;
        }
        
        .breadcrumb {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .breadcrumb a {
            color: white;
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            padding: 20px;
        }
        
        .card h2 {
            font-size: 18px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            border-left: 4px solid #667eea;
            padding-left: 15px;
        }
        
        .info-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            margin-bottom: 5px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }
        
        .score-display {
            font-size: 28px;
            color: #667eea;
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-box .label {
            font-size: 12px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-box .value {
            font-size: 24px;
            font-weight: bold;
            margin-top: 10px;
        }
        
        .answer-item {
            border: 1px solid #e9ecef;
            border-radius: 6px;
            margin-bottom: 15px;
            overflow: hidden;
        }
        
        .answer-header {
            padding: 15px;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .answer-num {
            font-weight: 600;
            color: #667eea;
        }
        
        .answer-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .answer-status.correct {
            background: #d4edda;
            color: #155724;
        }
        
        .answer-status.wrong {
            background: #f8d7da;
            color: #721c24;
        }
        
        .answer-content {
            padding: 15px;
        }
        
        .question {
            font-weight: 600;
            margin-bottom: 15px;
            line-height: 1.5;
            color: #333;
        }
        
        .answer-options {
            margin-bottom: 10px;
        }
        
        .option-item {
            padding: 10px;
            margin: 5px 0;
            border-radius: 4px;
            border-left: 3px solid #ddd;
            font-size: 14px;
        }
        
        .option-item.selected {
            background: #e7f3ff;
            border-left-color: #0066cc;
        }
        
        .option-item.correct {
            background: #d4edda;
            border-left-color: #28a745;
        }
        
        .option-item.wrong {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        
        .button {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .button:hover {
            background: #5568d3;
        }
        
        .button.secondary {
            background: #6c757d;
        }
        
        .button.secondary:hover {
            background: #5a6268;
        }
        
        .no-data {
            text-align: center;
            padding: 20px;
            color: #999;
        }
        
        @media print {
            header, .button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>📋 Detail Nilai Quiz</h1>
            <div class="breadcrumb">
                <a href="recap_nilai.php">← Kembali ke Recap Nilai</a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <!-- Info Siswa & Quiz -->
        <div class="card">
            <h2>📌 Informasi Siswa & Quiz</h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Nama Siswa</div>
                    <div class="info-value"><?php echo htmlspecialchars($nilai_data['siswa_nama']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Nomor Absen</div>
                    <div class="info-value"><?php echo htmlspecialchars($nilai_data['nomor_absen']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Jurusan</div>
                    <div class="info-value"><?php echo htmlspecialchars($nilai_data['jurusan_nama']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Kelas</div>
                    <div class="info-value">Kelas <?php echo $nilai_data['tingkat']; ?>.<?php echo $nilai_data['nomor_kelas']; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Quiz</div>
                    <div class="info-value"><?php echo htmlspecialchars($nilai_data['quiz_judul']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Mapel</div>
                    <div class="info-value"><?php echo htmlspecialchars($nilai_data['mapel']); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Statistik Nilai -->
        <div class="card">
            <h2>📊 Statistik Nilai</h2>
            <div class="stats-summary">
                <div class="stat-box">
                    <div class="label">Skor</div>
                    <div class="value"><?php echo $nilai_data['skor']; ?>%</div>
                </div>
                <div class="stat-box" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="label">Benar</div>
                    <div class="value"><?php echo $nilai_data['jumlah_benar']; ?>/<?php echo $nilai_data['jumlah_total']; ?></div>
                </div>
                <div class="stat-box" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <div class="label">Salah</div>
                    <div class="value"><?php echo $nilai_data['jumlah_salah']; ?></div>
                </div>
                <div class="stat-box" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <div class="label">Waktu</div>
                    <div class="value"><?php echo $waktu_menit; ?> min</div>
                </div>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Waktu Mulai</div>
                    <div class="info-value"><?php echo date('d/m/Y H:i:s', strtotime($nilai_data['tanggal_mulai'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Waktu Selesai</div>
                    <div class="info-value"><?php echo date('d/m/Y H:i:s', strtotime($nilai_data['tanggal_selesai'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Rata-Rata per Soal</div>
                    <div class="info-value"><?php echo $waktu_rata_per_soal; ?> detik</div>
                </div>
            </div>
        </div>
        
        <!-- Detail Jawaban per Soal -->
        <div class="card">
            <h2>📝 Detail Jawaban per Soal</h2>
            
            <?php if (!empty($detail_jawaban)): ?>
                <?php foreach ($detail_jawaban as $idx => $jawaban): ?>
                    <div class="answer-item">
                        <div class="answer-header">
                            <div>
                                <span class="answer-num">Soal <?php echo ($idx + 1); ?></span>
                                <?php if (isset($jawaban['nomor_urut'])): ?>
                                    <small> (Nomor <?php echo $jawaban['nomor_urut']; ?>)</small>
                                <?php endif; ?>
                            </div>
                            <div class="answer-status <?php echo $jawaban['is_correct'] ? 'correct' : 'wrong'; ?>">
                                <?php echo $jawaban['is_correct'] ? '✓ BENAR' : '✗ SALAH'; ?>
                            </div>
                        </div>
                        
                        <div class="answer-content">
                            <div class="question">
                                <?php echo htmlspecialchars($jawaban['pertanyaan']); ?>
                            </div>
                            
                            <div class="answer-options">
                                <div style="margin-bottom: 10px; color: #666; font-size: 13px;">
                                    <strong>Jawaban Siswa:</strong>
                                </div>
                                <div class="option-item selected">
                                    <strong>
                                        <?php 
                                        $opsi_letter = chr(65 + $jawaban['jawaban_index']);
                                        echo $opsi_letter . ". ";
                                        echo htmlspecialchars($jawaban['jawaban_terpilih'] ?? '(Tidak dijawab)');
                                        ?>
                                    </strong>
                                </div>
                            </div>
                            
                            <?php if (!$jawaban['is_correct']): ?>
                                <div class="answer-options">
                                    <div style="margin-bottom: 10px; color: #666; font-size: 13px;">
                                        <strong>Jawaban Benar:</strong>
                                    </div>
                                    <div class="option-item correct">
                                        <strong>
                                            <?php 
                                            echo $jawaban['opsi_benar'] . ". ";
                                            echo htmlspecialchars($jawaban['jawaban_benar']);
                                            ?>
                                        </strong>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data">
                    ℹ Tidak ada detail jawaban tersimpan untuk nilai ini.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Tombol Aksi -->
        <div class="card">
            <button class="button" onclick="window.print()">🖨 Cetak</button>
            <a href="recap_nilai.php" class="button secondary">← Kembali</a>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>
