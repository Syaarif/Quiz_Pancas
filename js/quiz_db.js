/* ========================================
   Quiz Pancasila - JavaScript (Database Version)
   Fitur: Fetch soal dari DB, Quiz Interaktif, 
   Hasil, dan Rekap Nilai
   ======================================== */

// ==========================================
// STATE MANAGEMENT
// ==========================================

const quizState = {
    currentLevel: null,
    currentQuestionIndex: 0,
    score: 0,
    correctAnswers: 0,
    wrongAnswers: 0,
    questions: [],
    answered: false,
    selectedAnswer: null,
    isLoading: false,
    history: []
};

// Mapping level ke quiz_id
const quizLevelMap = {
    10: 1,
    11: 2,
    12: 3
};

// ==========================================
// LOCAL STORAGE FUNCTIONS
// ==========================================

function saveScore(score, total, level) {
    const result = {
        date: new Date().toISOString(),
        score: score,
        total: total,
        level: level,
        percentage: Math.round((score / total) * 100)
    };
    
    let history = JSON.parse(localStorage.getItem('quizPancasilaHistory')) || [];
    history.push(result);
    
    if (history.length > 20) {
        history = history.slice(-20);
    }
    
    localStorage.setItem('quizPancasilaHistory', JSON.stringify(history));
    localStorage.setItem('quizPancasilaLastScore', JSON.stringify(result));
}

function getHistory() {
    return JSON.parse(localStorage.getItem('quizPancasilaHistory')) || [];
}

function clearHistory() {
    localStorage.removeItem('quizPancasilaHistory');
    localStorage.removeItem('quizPancasilaLastScore');
}

// ==========================================
// NAVIGATION FUNCTIONS
// ==========================================

function showPage(pageId) {
    document.querySelectorAll('.page').forEach(page => {
        page.classList.remove('active');
    });
    document.getElementById(pageId).classList.add('active');
}

// ==========================================
// FETCH SOAL DARI DATABASE
// ==========================================

function fetchSoal(quizId) {
    quizState.isLoading = true;
    console.log('[DEBUG] Fetch soal dari get_soal.php?quiz_id=' + quizId);
    
    return fetch('get_soal.php?quiz_id=' + quizId)
        .then(response => {
            console.log('[DEBUG] Response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('[DEBUG] Data soal diterima:', data);
            
            if (data.status === 'error') {
                throw new Error(data.message || 'Gagal mengambil soal');
            }
            
            if (!data.data || data.data.length === 0) {
                throw new Error('Soal tidak ditemukan untuk quiz_id: ' + quizId);
            }
            
            quizState.isLoading = false;
            return data.data;
        })
        .catch(error => {
            console.error('[ERROR] Fetch soal:', error);
            quizState.isLoading = false;
            alert('Gagal memuat soal: ' + error.message);
            showPage('level-page');
            return null;
        });
}

// ==========================================
// QUIZ FUNCTIONS
// ==========================================

function selectLevel(level) {
    // Reset state
    quizState.currentLevel = level;
    quizState.currentQuestionIndex = 0;
    quizState.score = 0;
    quizState.correctAnswers = 0;
    quizState.wrongAnswers = 0;
    quizState.answered = false;
    quizState.selectedAnswer = null;
    
    // Update UI - show loading
    document.getElementById('current-level').textContent = `Kelas ${level}`;
    document.getElementById('total-questions').textContent = 'Loading...';
    document.getElementById('current-score').textContent = '0';
    showPage('quiz-page');
    
    // Fetch soal dari database
    const quizId = quizLevelMap[level];
    console.log('[DEBUG] selectLevel:', { level, quizId });
    
    fetchSoal(quizId).then(soal => {
        if (soal) {
            quizState.questions = soal;
            document.getElementById('total-questions').textContent = quizState.questions.length;
            displayQuestion();
        }
    });
}

function displayQuestion() {
    if (!quizState.questions || quizState.questions.length === 0) {
        console.error('[ERROR] Tidak ada soal untuk ditampilkan');
        return;
    }
    
    const soal = quizState.questions[quizState.currentQuestionIndex];
    
    // Update progress
    const progress = ((quizState.currentQuestionIndex + 1) / quizState.questions.length) * 100;
    document.getElementById('progress-fill').style.width = `${progress}%`;
    document.getElementById('progress-text').textContent = 
        `${quizState.currentQuestionIndex + 1}/${quizState.questions.length}`;
    
    // Tampilkan pertanyaan
    document.getElementById('question-text').textContent = soal.pertanyaan;
    
    // Render opsi jawaban dari database
    const optionsContainer = document.getElementById('options-container');
    optionsContainer.innerHTML = '';
    
    soal.opsi.forEach((opsi, index) => {
        const btn = document.createElement('button');
        btn.className = 'option-btn';
        btn.dataset.index = index;
        btn.innerHTML = `
            <span class="option-letter">${opsi.opsi}</span>
            <span class="option-text">${opsi.isi}</span>
        `;
        btn.addEventListener('click', function() {
            selectAnswer(index);
        });
        optionsContainer.appendChild(btn);
    });
    
    // Sembunyikan feedback
    document.getElementById('feedback-container').classList.remove('show');
    
    // Reset state
    quizState.answered = false;
    quizState.selectedAnswer = null;
    
    console.log('[DEBUG] Displaying soal', quizState.currentQuestionIndex + 1, 'dengan', soal.opsi.length, 'opsi');
}

function selectAnswer(selectedIndex) {
    if (quizState.answered) return;
    
    quizState.answered = true;
    quizState.selectedAnswer = selectedIndex;
    
    const soal = quizState.questions[quizState.currentQuestionIndex];
    const correctIndex = soal.correct;
    
    // Nonaktifkan semua button
    const optionBtns = document.querySelectorAll('.option-btn');
    optionBtns.forEach(btn => btn.disabled = true);
    
    // Tandai jawaban
    if (selectedIndex === correctIndex) {
        optionBtns[selectedIndex].classList.add('correct');
        quizState.score += 10;
        quizState.correctAnswers++;
        document.getElementById('current-score').textContent = quizState.score;
        console.log('[DEBUG] Jawaban BENAR! Score:', quizState.score);
        showFeedback(true);
    } else {
        optionBtns[selectedIndex].classList.add('wrong');
        optionBtns[correctIndex].classList.add('correct');
        quizState.wrongAnswers++;
        console.log('[DEBUG] Jawaban SALAH! Jawaban benar: index', correctIndex);
        showFeedback(false);
    }
}

function showFeedback(isCorrect) {
    const feedbackContainer = document.getElementById('feedback-container');
    const feedback = document.getElementById('feedback');
    const feedbackIcon = feedback.querySelector('.feedback-icon');
    const feedbackText = feedback.querySelector('.feedback-text');
    
    if (isCorrect) {
        feedback.className = 'feedback correct';
        feedbackIcon.textContent = '✅';
        feedbackText.textContent = 'Benar!';
    } else {
        feedback.className = 'feedback wrong';
        feedbackIcon.textContent = '❌';
        feedbackText.textContent = 'Salah!';
    }
    
    feedbackContainer.classList.add('show');
}

function nextQuestion() {
    quizState.currentQuestionIndex++;
    
    if (quizState.currentQuestionIndex < quizState.questions.length) {
        displayQuestion();
    } else {
        showResult();
    }
}

function showResult() {
    // Simpan ke localStorage
    saveScore(quizState.score, quizState.questions.length * 10, quizState.currentLevel);
    
    // Kirim ke database
    const quizId = quizLevelMap[quizState.currentLevel] || 0;
    
    console.log('[DEBUG] Menyimpan hasil quiz ke database:', { quizId, score: quizState.score });
    
    if (quizId > 0) {
        fetch('simpan_nilai.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `quiz_id=${quizId}&nilai=${quizState.score}`
        })
        .then(response => response.json())
        .then(data => {
            console.log('[DEBUG] Response dari database:', data);
            if (data.status === 'success') {
                console.log('[SUCCESS] Nilai berhasil disimpan ke database!');
            } else {
                console.error('[ERROR] Gagal simpan:', data.message);
            }
        })
        .catch(error => {
            console.error('[ERROR] Fetch simpan_nilai.php:', error);
        });
    }
    
    // Update UI hasil
    document.getElementById('final-score').textContent = quizState.score;
    document.getElementById('correct-count').textContent = quizState.correctAnswers;
    document.getElementById('wrong-count').textContent = quizState.wrongAnswers;
    
    const accuracy = Math.round((quizState.correctAnswers / quizState.questions.length) * 100);
    document.getElementById('accuracy').textContent = `${accuracy}%`;
    
    const resultMessage = document.getElementById('result-message');
    const resultIcon = document.getElementById('result-icon');
    
    if (accuracy >= 80) {
        resultMessage.innerHTML = '<p>🌟 Luar Biasa! Kamu sangat memahami Pancasila!</p>';
        resultIcon.textContent = '🏆';
    } else if (accuracy >= 60) {
        resultMessage.innerHTML = '<p>👍 Bagus! Terus belajar ya!</p>';
        resultIcon.textContent = '🎉';
    } else if (accuracy >= 40) {
        resultMessage.innerHTML = '<p>📚 Cukup baik! Jangan menyerah, coba lagi!</p>';
        resultIcon.textContent = '💪';
    } else {
        resultMessage.innerHTML = '<p>📖 Tetap semangat! Belajar lagi ya!</p>';
        resultIcon.textContent = '📚';
    }
    
    showPage('result-page');
}

// ==========================================
// RECAP FUNCTIONS
// ==========================================

function showRecap() {
    const history = getHistory();
    
    const totalQuiz = history.length;
    const bestScore = totalQuiz > 0 ? Math.max(...history.map(h => h.score)) : 0;
    const avgScore = totalQuiz > 0 
        ? Math.round(history.reduce((sum, h) => sum + h.percentage, 0) / totalQuiz) 
        : 0;
    
    document.getElementById('recap-total-quiz').textContent = totalQuiz;
    document.getElementById('recap-best-score').textContent = bestScore;
    document.getElementById('recap-avg-score').textContent = `${avgScore}%`;
    
    const historyList = document.getElementById('history-list');
    
    if (history.length === 0) {
        historyList.innerHTML = '<div class="empty-history">Belum ada riwayat quiz. Mulai quiz sekarang!</div>';
    } else {
        const sortedHistory = [...history].reverse();
        
        historyList.innerHTML = sortedHistory.map(item => {
            const date = new Date(item.date);
            const dateStr = date.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            let scoreClass = 'low';
            if (item.percentage >= 80) scoreClass = 'high';
            else if (item.percentage >= 60) scoreClass = 'medium';
            
            return `
                <div class="history-item">
                    <div class="history-info">
                        <span class="history-date">${dateStr}</span>
                        <span class="history-level">Kelas ${item.level}</span>
                    </div>
                    <span class="history-score ${scoreClass}">${item.score}/${item.total}</span>
                </div>
            `;
        }).join('');
    }
    
    showPage('recap-page');
}

// ==========================================
// EVENT LISTENERS
// ==========================================

document.addEventListener('DOMContentLoaded', function() {
    console.log('[DEBUG] DOM Loaded - Inisialisasi event listeners');
    
    // Tombol Mulai
    const btnStart = document.getElementById('btn-start');
    if (btnStart) {
        btnStart.addEventListener('click', function() {
            showPage('level-page');
        });
    }
    
    // Pilih Level
    document.querySelectorAll('.level-card').forEach(card => {
        card.addEventListener('click', function() {
            const level = parseInt(this.dataset.level);
            console.log('[DEBUG] Level dipilih:', level);
            selectLevel(level);
        });
    });
    
    // Pilih Jawaban (initial) - akan di-recreate saat soal ditampilkan
    document.querySelectorAll('.option-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const index = parseInt(this.dataset.index);
            selectAnswer(index);
        });
    });
    
    // Next Question
    const btnNext = document.getElementById('btn-next');
    if (btnNext) {
        btnNext.addEventListener('click', nextQuestion);
    }
    
    // Ulangi Quiz
    const btnRetry = document.getElementById('btn-retry');
    if (btnRetry) {
        btnRetry.addEventListener('click', function() {
            if (quizState.currentLevel) {
                selectLevel(quizState.currentLevel);
            } else {
                showPage('level-page');
            }
        });
    }
    
    // Lihat Rekap
    const btnRecap = document.getElementById('btn-recap');
    if (btnRecap) {
        btnRecap.addEventListener('click', showRecap);
    }
    
    // Kembali ke Hasil
    const btnBackResult = document.getElementById('btn-back-to-result');
    if (btnBackResult) {
        btnBackResult.addEventListener('click', function() {
            showPage('result-page');
        });
    }
    
    // Hapus Riwayat
    const btnClearHistory = document.getElementById('btn-clear-history');
    if (btnClearHistory) {
        btnClearHistory.addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin menghapus semua riwayat quiz?')) {
                clearHistory();
                showRecap();
            }
        });
    }
    
    console.log('[SUCCESS] Event listeners siap!');
});
