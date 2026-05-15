<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Pancasila - Edukasi Fun</title>
    <link rel="stylesheet" href="css/quiz.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Halaman 1: Landing Page -->
        <section id="landing-page" class="page active">
            <div class="landing-content">
                <div class="logo-container">
                    <div class="logo">📘</div>
                </div>
                <h1 class="title">Quiz Pancasila</h1>
                <p class="subtitle">Belajar Pancasila dengan Cara yang Fun!</p>
                <button id="btn-start" class="btn-primary">Mulai Quiz</button>
            </div>
            <div class="decoration decoration-1"></div>
            <div class="decoration decoration-2"></div>
        </section>

        <!-- Halaman 2: Pilih Level -->
        <section id="level-page" class="page">
            <div class="level-header">
                <h2>Pilih Level Kamu</h2>
                <p>Pilih kelas yang sesuai denganmu</p>
            </div>
            <div class="level-cards">
                <div class="level-card" data-level="10">
                    <div class="card-icon">📚</div>
                    <h3>Kelas 10</h3>
                    <p>Materi Dasar Pancasila</p>
                    <span class="difficulty easy">Mudah</span>
                </div>
                <div class="level-card" data-level="11">
                    <div class="card-icon">📖</div>
                    <h3>Kelas 11</h3>
                    <p>Materi Menengah</p>
                    <span class="difficulty medium">Sedang</span>
                </div>
                <div class="level-card" data-level="12">
                    <div class="card-icon">🎓</div>
                    <h3>Kelas 12</h3>
                    <p>Materi Lanjutan</p>
                    <span class="difficulty hard">Sulit</span>
                </div>
            </div>
        </section>

        <!-- Halaman 3: Quiz -->
        <section id="quiz-page" class="page">
            <div class="quiz-header">
                <div class="level-badge" id="current-level">Kelas 10</div>
                <div class="progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                    <span class="progress-text" id="progress-text">1/10</span>
                </div>
                <div class="score-display">
                    <span class="score-label">Skor:</span>
                    <span class="score-value" id="current-score">0</span>
                </div>
            </div>
            
            <div class="quiz-content">
                <div class="question-container">
                    <h2 class="question-text" id="question-text">Pertanyaan akan muncul di sini</h2>
                </div>
                
                <div class="options-container" id="options-container">
                    <button class="option-btn" data-index="0">
                        <span class="option-letter">A</span>
                        <span class="option-text">Pilihan pertama</span>
                    </button>
                    <button class="option-btn" data-index="1">
                        <span class="option-letter">B</span>
                        <span class="option-text">Pilihan kedua</span>
                    </button>
                    <button class="option-btn" data-index="2">
                        <span class="option-letter">C</span>
                        <span class="option-text">Pilihan ketiga</span>
                    </button>
                    <button class="option-btn" data-index="3">
                        <span class="option-letter">D</span>
                        <span class="option-text">Pilihan keempat</span>
                    </button>
                    <button class="option-btn" data-index="4">
                        <span class="option-letter">E</span>
                        <span class="option-text">Pilihan kelima</span>
                    </button>
                </div>

                <div class="feedback-container" id="feedback-container">
                    <div class="feedback" id="feedback">
                        <span class="feedback-icon"></span>
                        <span class="feedback-text"></span>
                    </div>
                    <button class="btn-next" id="btn-next">Next Question →</button>
                </div>
            </div>
        </section>

        <!-- Halaman 4: Hasil -->
        <section id="result-page" class="page">
            <div class="result-container">
                <div class="result-icon" id="result-icon">🏆</div>
                <h2 class="result-title">Quiz Selesai!</h2>
                
                <div class="score-card">
                    <div class="final-score">
                        <span class="score-number" id="final-score">0</span>
                        <span class="score-total">/ <span id="total-questions">10</span></span>
                    </div>
                    <p class="score-label-text">Skor Akhir</p>
                </div>

                <div class="result-message" id="result-message">
                    <p>Kerja bagus!</p>
                </div>

                <div class="result-stats">
                    <div class="stat-item">
                        <span class="stat-value" id="correct-count">0</span>
                        <span class="stat-label">Benar</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="wrong-count">0</span>
                        <span class="stat-label">Salah</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="accuracy">0%</span>
                        <span class="stat-label">Akurasi</span>
                    </div>
                </div>

                <div class="result-actions">
                    <button class="btn-primary" id="btn-retry">🔄 Ulangi Quiz</button>
                    <button class="btn-secondary" id="btn-recap">📊 Lihat Rekap</button>
                </div>
            </div>
        </section>

        <!-- Halaman 5: Rekap Nilai -->
        <section id="recap-page" class="page">
            <div class="recap-container">
                <div class="recap-header">
                    <h2>📊 Rekap Nilai Quiz</h2>
                    <p>Riwayat skor quiz kamu</p>
                </div>
                
                <div class="recap-stats">
                    <div class="recap-stat-card">
                        <div class="recap-stat-icon">🎯</div>
                        <div class="recap-stat-value" id="recap-best-score">0</div>
                        <div class="recap-stat-label">Skor Tertinggi</div>
                    </div>
                    <div class="recap-stat-card">
                        <div class="recap-stat-icon">📝</div>
                        <div class="recap-stat-value" id="recap-total-quiz">0</div>
                        <div class="recap-stat-label">Total Quiz</div>
                    </div>
                    <div class="recap-stat-card">
                        <div class="recap-stat-icon">📈</div>
                        <div class="recap-stat-value" id="recap-avg-score">0%</div>
                        <div class="recap-stat-label">Rata-rata</div>
                    </div>
                </div>

                <div class="recap-history">
                    <h3>Riwayat Quiz</h3>
                    <div class="history-list" id="history-list">
                        <!-- History items will be populated by JS -->
                    </div>
                </div>

                <div class="recap-actions">
                    <button class="btn-primary" id="btn-back-to-result">← Kembali</button>
                    <button class="btn-secondary" id="btn-clear-history">🗑️ Hapus Riwayat</button>
                </div>
            </div>
        </section>
    </div>

    <script src="js/quiz_db.js"></script>
</body>
</html>