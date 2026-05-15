/**
 * ======================================
 * UPDATE UNTUK quiz_db.js
 * ======================================
 * 
 * File: quiz/js/quiz_db_update.js
 * 
 * Fitur baru:
 * 1. Track semua jawaban siswa
 * 2. Track waktu mulai dan selesai
 * 3. Kirim ke API baru: /quiz/api/process_submit_quiz.php
 * 4. Hitung skor berdasarkan persentase (bukan fixed 10 per soal)
 */

// ==========================================
// TAMBAHAN STATE UNTUK TRACKING JAWABAN
// ==========================================

const quizTracker = {
    waktuMulai: null,
    waktuSelesai: null,
    jawaban: {}, // soal_id => jawaban_index
    siswaId: null
};

// ==========================================
// FUNCTION: Initialize Quiz dengan Tracking
// ==========================================

function initializeQuizTracking(siswaId) {
    quizTracker.siswaId = siswaId;
    quizTracker.waktuMulai = Math.floor(Date.now() / 1000); // Unix timestamp
    quizTracker.jawaban = {};
    console.log('[TRACKING] Quiz dimulai pada:', new Date(quizTracker.waktuMulai * 1000).toLocaleString());
}

// ==========================================
// FUNCTION: Track Jawaban Siswa (OVERRIDE selectAnswer)
// ==========================================

// GANTI fungsi selectAnswer yang lama dengan ini:
function selectAnswer(selectedIndex) {
    if (quizState.answered) return;
    
    quizState.answered = true;
    quizState.selectedAnswer = selectedIndex;
    
    const soal = quizState.questions[quizState.currentQuestionIndex];
    const correctIndex = soal.correct;
    const soalId = soal.id;
    
    // TRACK JAWABAN
    quizTracker.jawaban[soalId] = selectedIndex;
    console.log('[TRACKING] Jawaban disimpan untuk soal', soalId, ':', selectedIndex);
    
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

// ==========================================
// FUNCTION: Submit Quiz ke API Baru
// ==========================================

function submitQuizToAPI() {
    quizTracker.waktuSelesai = Math.floor(Date.now() / 1000);
    
    const quizId = quizLevelMap[quizState.currentLevel] || 0;
    
    // Payload untuk API
    const payload = {
        quiz_id: quizId,
        answers: quizTracker.jawaban,
        waktu_mulai: quizTracker.waktuMulai,
        waktu_selesai: quizTracker.waktuSelesai
    };
    
    console.log('[API] Mengirim ke process_submit_quiz.php:', payload);
    console.log('[TRACKING] Durasi quiz:', quizTracker.waktuSelesai - quizTracker.waktuMulai, 'detik');
    console.log('[TRACKING] Total jawaban:', Object.keys(quizTracker.jawaban).length);
    
    if (quizId > 0 && quizTracker.siswaId) {
        fetch('/web_pancas_baru/quiz/api/process_submit_quiz.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(response => response.json())
        .then(data => {
            console.log('[API RESPONSE]:', data);
            
            if (data.status === 'success') {
                console.log('[SUCCESS] Nilai berhasil disimpan!');
                console.log('  - Skor:', data.score_detail.skor + '%');
                console.log('  - Benar:', data.score_detail.benar);
                console.log('  - Salah:', data.score_detail.salah);
                console.log('  - Total:', data.score_detail.total);
                
                // Update UI dengan skor yang sebenarnya dari server
                updateResultsWithServerScore(data.score_detail);
                
                // Simpan ke localStorage juga
                saveScore(data.score_detail.benar, data.score_detail.total, quizState.currentLevel);
                
            } else {
                console.error('[ERROR] Gagal simpan:', data.message);
                alert('Gagal menyimpan nilai: ' + data.message);
            }
        })
        .catch(error => {
            console.error('[ERROR] API Request Error:', error);
            alert('Error mengirim ke server: ' + error.message);
        });
    } else {
        console.warn('[WARNING] Missing quiz_id atau siswa_id');
    }
}

// ==========================================
// FUNCTION: Update UI dengan Server Score
// ==========================================

function updateResultsWithServerScore(scoreDetail) {
    // scoreDetail = {skor, benar, salah, total}
    const persentase = scoreDetail.skor;
    
    document.getElementById('final-score').textContent = Math.round(persentase);
    document.getElementById('correct-count').textContent = scoreDetail.benar;
    document.getElementById('wrong-count').textContent = scoreDetail.salah;
    document.getElementById('accuracy').textContent = scoreDetail.skor + '%';
    
    console.log('[UI] Hasil diupdate dengan data dari server');
}

// ==========================================
// FUNCTION: Modified showResult
// ==========================================

// GANTI fungsi showResult yang lama dengan ini:
function showResult() {
    // Kirim ke API baru
    submitQuizToAPI();
    
    // Simpan ke localStorage (sebagai backup)
    saveScore(quizState.correctAnswers, quizState.questions.length, quizState.currentLevel);
    
    // Update UI (nilai akhir akan diupdate oleh submitQuizToAPI)
    const resultMessage = document.getElementById('result-message');
    const score = Math.round((quizState.correctAnswers / quizState.questions.length) * 100);
    
    if (score >= 80) {
        resultMessage.textContent = '🎉 Luar Biasa! Nilai Anda sangat bagus!';
        resultMessage.style.color = '#28a745';
    } else if (score >= 60) {
        resultMessage.textContent = '👍 Bagus! Nilai Anda cukup baik.';
        resultMessage.style.color = '#ffc107';
    } else {
        resultMessage.textContent = '💪 Anda perlu belajar lebih giat lagi.';
        resultMessage.style.color = '#dc3545';
    }
    
    // Tampilkan hasil section
    document.getElementById('quiz-container').classList.add('hidden');
    document.getElementById('results-container').classList.remove('hidden');
    console.log('[UI] Hasil quiz ditampilkan');
}

// ==========================================
// FUNCTION: Retry Quiz
// ==========================================

function retryQuiz() {
    quizState.currentQuestionIndex = 0;
    quizState.score = 0;
    quizState.correctAnswers = 0;
    quizState.wrongAnswers = 0;
    quizState.answered = false;
    quizState.selectedAnswer = null;
    
    // Reset tracking
    quizTracker.jawaban = {};
    quizTracker.waktuMulai = Math.floor(Date.now() / 1000);
    quizTracker.waktuSelesai = null;
    
    document.getElementById('results-container').classList.add('hidden');
    document.getElementById('quiz-container').classList.remove('hidden');
    document.getElementById('level-selector').classList.remove('hidden');
    
    console.log('[DEBUG] Quiz di-retry');
}

// ==========================================
// INTEGRASI: Panggil saat quiz dimulai
// ==========================================

// Di dalam fungsi selectLevel(), tambahkan:
// initializeQuizTracking(siswaId);

