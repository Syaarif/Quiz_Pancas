<?php
/**
 * ======================================
 * Teacher Dashboard: Recap Nilai
 * ======================================
 * 
 * File: quiz/teacher/recap_nilai.php
 * 
 * Fitur:
 * 1. Tampilkan daftar nilai per kelas
 * 2. Filter berdasarkan quiz dan kelas
 * 3. Sorting berdasarkan skor, nama, atau tanggal
 * 4. Tampilkan statistik kelas (rata-rata, min, max)
 * 5. Export ke format lain (opsional)
 */

session_start();

// Cek apakah user adalah guru atau admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || 
    ($_SESSION['role'] !== 'guru' && $_SESSION['role'] !== 'admin')) {
    header('Location: ../masuk/login_guru.php');
    exit();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/NilaiService.php';

$conn = getConnection();
$nilaiService = new NilaiService($conn);

// Get parameters
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : null;
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : null;
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal';
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'detail'; // detail atau rekap

// Ambil daftar kelas
$classes = $conn->query("SELECT k.id, k.tingkat, k.nomor, j.nama as jurusan_nama
                         FROM kelas k
                         JOIN jurusan j ON k.jurusan_id = j.id
                         ORDER BY j.nama ASC, k.tingkat ASC, k.nomor ASC");

// Ambil daftar quiz
$quizzes = $conn->query("SELECT id, judul, mapel, tingkat FROM quiz WHERE status = 'published' ORDER BY tanggal DESC");

// Default: ambil kelas pertama jika tidak ada filter
if (!$kelas_id && $classes->num_rows > 0) {
    $first_class = $classes->fetch_assoc();
    $kelas_id = $first_class['id'];
    $classes->data_seek(0); // Reset pointer
}

// Ambil data nilai dengan JOIN
$options = ['order_by' => $sort_by];
$nilai_data = $nilaiService->getRekapNilaiLengkap($kelas_id, $quiz_id, $options);

// Ambil statistik
$stats = $nilaiService->getStatistik($kelas_id, $quiz_id);

// Ambil informasi kelas
$class_info = null;
if ($kelas_id) {
    $class_stmt = $conn->prepare("SELECT k.tingkat, k.nomor, j.nama as jurusan_nama 
                                  FROM kelas k
                                  JOIN jurusan j ON k.jurusan_id = j.id
                                  WHERE k.id = ?");
    $class_stmt->bind_param("i", $kelas_id);
    $class_stmt->execute();
    $class_info = $class_stmt->get_result()->fetch_assoc();
    $class_stmt->close();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recap Nilai Quiz - Guru</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        header .container {
            padding: 30px 20px;
        }
        
        h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .breadcrumb {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .filter-section {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .filter-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-item {
            display: flex;
            flex-direction: column;
        }
        
        .filter-item label {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 5px;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-item select,
        .filter-item input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .filter-item select:focus,
        .filter-item input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .mode-toggle {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .mode-toggle button {
            padding: 10px 15px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .mode-toggle button.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 13px;
            text-transform: uppercase;
            color: #999;
            margin-bottom: 10px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        thead {
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        
        tbody tr {
            transition: background-color 0.2s;
        }
        
        tbody tr:hover {
            background: #f8f9fa;
        }
        
        .score-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 13px;
        }
        
        .score-high {
            background: #d4edda;
            color: #155724;
        }
        
        .score-medium {
            background: #fff3cd;
            color: #856404;
        }
        
        .score-low {
            background: #f8d7da;
            color: #721c24;
        }
        
        .time-badge {
            display: inline-block;
            background: #e7f3ff;
            color: #0066cc;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .action-links a {
            margin-right: 10px;
            color: #667eea;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }
        
        .action-links a:hover {
            text-decoration: underline;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .button {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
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
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>📊 Recap Nilai Quiz</h1>
            <div class="breadcrumb">Guru Dashboard / Recap Nilai Quiz</div>
        </div>
    </header>
    
    <div class="container">
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" id="filterForm">
                <div class="filter-group">
                    <div class="filter-item">
                        <label>Pilih Kelas</label>
                        <select name="kelas_id" onchange="document.getElementById('filterForm').submit()">
                            <option value="">-- Semua Kelas --</option>
                            <?php 
                            $classes->data_seek(0);
                            while ($class = $classes->fetch_assoc()) {
                                $selected = ($class['id'] == $kelas_id) ? 'selected' : '';
                                echo "<option value='{$class['id']}' $selected>
                                        {$class['jurusan_nama']} - Kelas {$class['tingkat']}.{$class['nomor']}
                                      </option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label>Pilih Quiz</label>
                        <select name="quiz_id" onchange="document.getElementById('filterForm').submit()">
                            <option value="">-- Semua Quiz --</option>
                            <?php 
                            $quizzes->data_seek(0);
                            while ($quiz = $quizzes->fetch_assoc()) {
                                $selected = ($quiz['id'] == $quiz_id) ? 'selected' : '';
                                echo "<option value='{$quiz['id']}' $selected>
                                        {$quiz['judul']} ({$quiz['mapel']})
                                      </option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label>Urutkan Berdasarkan</label>
                        <select name="sort" onchange="document.getElementById('filterForm').submit()">
                            <option value="tanggal" <?php echo ($sort_by == 'tanggal') ? 'selected' : ''; ?>>
                                Tanggal (Terbaru)
                            </option>
                            <option value="skor" <?php echo ($sort_by == 'skor') ? 'selected' : ''; ?>>
                                Skor (Tertinggi)
                            </option>
                            <option value="nama" <?php echo ($sort_by == 'nama') ? 'selected' : ''; ?>>
                                Nama Siswa (A-Z)
                            </option>
                        </select>
                    </div>
                </div>
                
                <div class="mode-toggle">
                    <a href="?kelas_id=<?php echo $kelas_id; ?>&quiz_id=<?php echo $quiz_id; ?>&mode=detail" 
                       class="button <?php echo ($mode == 'detail') ? 'active' : 'secondary'; ?>">
                        📋 Detail
                    </a>
                    <a href="?kelas_id=<?php echo $kelas_id; ?>&quiz_id=<?php echo $quiz_id; ?>&mode=rekap" 
                       class="button <?php echo ($mode == 'rekap') ? 'active' : 'secondary'; ?>">
                        📊 Rekap Siswa
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Statistics -->
        <?php if ($kelas_id && $stats): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Jumlah Nilai</h3>
                <div class="value"><?php echo $stats['count']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Rata-Rata</h3>
                <div class="value"><?php echo number_format($stats['rata_rata'] ?? 0, 2); ?></div>
            </div>
            <div class="stat-card">
                <h3>Tertinggi</h3>
                <div class="value"><?php echo $stats['tertinggi']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Terendah</h3>
                <div class="value"><?php echo $stats['terendah']; ?></div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Data Table -->
        <div class="table-container">
            <?php if (!empty($nilai_data)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Jurusan</th>
                            <th>Kelas</th>
                            <th>Nomor Absen</th>
                            <th>Quiz</th>
                            <th>Skor</th>
                            <th>Benar / Salah</th>
                            <th>Waktu (Menit)</th>
                            <th>Tanggal Selesai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        foreach ($nilai_data as $row):
                            // Tentukan kelas badge berdasarkan skor
                            $score = $row['skor'];
                            if ($score >= 80) {
                                $badge_class = 'score-high';
                            } elseif ($score >= 60) {
                                $badge_class = 'score-medium';
                            } else {
                                $badge_class = 'score-low';
                            }
                            
                            $waktu_menit = round($row['waktu_pengerjaan'] / 60, 2);
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><strong><?php echo htmlspecialchars($row['siswa_nama']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['jurusan_nama']); ?></td>
                            <td><?php echo "Kelas {$row['tingkat']}.{$row['nomor_kelas']}"; ?></td>
                            <td><?php echo htmlspecialchars($row['nomor_absen']); ?></td>
                            <td><?php echo htmlspecialchars($row['quiz_judul']); ?></td>
                            <td>
                                <span class="score-badge <?php echo $badge_class; ?>">
                                    <?php echo $row['skor']; ?>%
                                </span>
                            </td>
                            <td><?php echo $row['jumlah_benar']; ?> / <?php echo $row['jumlah_salah']; ?></td>
                            <td>
                                <span class="time-badge">
                                    ⏱ <?php echo $waktu_menit; ?> menit
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_selesai'])); ?></td>
                            <td class="action-links">
                                <a href="detail_nilai.php?nilai_id=<?php echo $row['nilai_id']; ?>">Detail</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    📊 Tidak ada data nilai. Pilih kelas dan quiz untuk melihat hasil.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>
