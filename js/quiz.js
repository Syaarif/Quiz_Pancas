/* ========================================
   Quiz Pancasila - JavaScript
   Fitur: Pilih Level, Quiz Interaktif, 
   Hasil, dan Rekap Nilai
   ======================================== */

// ==========================================
// KONFIGURASI QUIZ
// ==========================================

// Pertanyaan untuk Kelas 10 (Materi Dasar)
const kelas10Questions = [
    {
        question: "Berapa jumlah sila dalam Pancasila?",
        options: [
            "Kemanusiaan yang adil dan beradab",
            "Ketuhanan Yang Maha Esa",
            "Persatuan Indonesia",
            "Kerakyatan yang dipimpin oleh hikmat kebijaksanaan",
            "Keadilan sosial bagi seluruh rakyat Indonesia"
        ],
        correct: 1
    },
    {
        question: "Sila Ketuhanan Yang Maha Esa memiliki simbol bintang...",
        options: [
            "4 bintang",
            "5 bintang",
            "7 bintang",
            "8 bintang",
            "6 bintang"
        ],
        correct: 1
    },
    {
        question: "Pancasila sebagai dasar negara Indonesia ditetapkan pada tanggal...",
        options: [
            "17 Agustus 1945",
            "18 Agustus 1945",
            "1 Juni 1945",
            "22 Juni 1945",
            "20 Mei 1945"
        ],
        correct: 1
    },
    {
        question: "Siapa yang mengusulkan nama 'Pancasila' pertama kali?",
        options: [
            "Soekarno",
            "Moh. Yamin",
            "Soeharto",
            "Hatta",
            "Sukarno dan Hatta"
        ],
        correct: 1
    },
    {
        question: "Arti dari sila 'Kemanusiaan yang adil dan beradab' adalah...",
        options: [
            "Mempercayai Tuhan Yang Maha Esa",
            "Mencintai sesama manusia tanpa diskriminasi",
            "Bekerja sama dengan pemerintah",
            "Menghormati pemimpin",
            "Menjaga ketertiban masyarakat"
        ],
        correct: 1
    },
    {
        question: "Pancasila berasal dari bahasa Sanskerta, artinya...",
        options: [
            "Lima dasar",
            "Lima peraturan",
            "Lima kebijaksanaan",
            "Lima sila",
            "Lima aturan"
        ],
        correct: 0
    },
    {
        question: "Sila kedua Pancasila dilambangkan dengan...",
        options: [
            "Bintang",
            "Rantai",
            "Pohon Beringin",
            "Sapi",
            "Gajah"
        ],
        correct: 1
    }
];

// Pertanyaan untuk Kelas 11 (Materi Menengah)
const kelas11Questions = [
    {
        question: "Sila ketiga 'Persatuan Indonesia' dilambangkan dengan...",
        options: [
            "Bintang emas",
            "Rantai",
            "Pohon Beringin",
            "Padang pasir",
            "Gajah"
        ],
        correct: 2
    },
    {
        question: "Makna sila 'Kerakyatan yang dipimpin oleh hikmat kebijaksanaan' adalah...",
        options: [
            "Raja memiliki kekuasaan tertinggi",
            "Rakyallah yang berdaulat dengan bijaksana",
            "Pemerintah menentukan segalanya",
            "Hanya rakyat tertentu yang boleh memimpin",
            "Tidak ada pemimpin dalam pemerintahan"
        ],
        correct: 1
    },
    {
        question: "Sila keempat dilambangkan dengan...",
        options: [
            "Bintang",
            "Rantai",
            "Pohon Beringin",
            "Kintang dan kapas",
            "Sapi"
        ],
        correct: 3
    },
    {
        question: "Apa makna dari sila kelima 'Keadilan sosial bagi seluruh rakyat Indonesia'?",
        options: [
            "Hanya sebagian rakyat yang harus sejahtera",
            "Semua rakyat harus mendapat keadilan dan kesejahteraan",
            "Keadilan hanya untuk pemerintah",
            "Tidak ada kesetaraan dalam masyarakat",
            "Keadilan bersifat diskriminatif"
        ],
        correct: 1
    },
    {
        question: "Piagam Jakarta yang menjadi cikal bakal Pancasila disusun pada tanggal...",
        options: [
            "17 Agustus 1945",
            "18 Agustus 1945",
            "1 Juni 1945",
            "22 Juni 1945",
            "20 Mei 1945"
        ],
        correct: 3
    },
    {
        question: "Siapa tokoh yang menyampaikan pidato 'Indonesia Merdeka' pada 17 Agustus 1945?",
        options: [
            "Moh. Hatta",
            "Sukarno",
            "Soeharto",
            "Moh. Yamin",
            "Adam Malik"
        ],
        correct: 1
    },
    {
        question: "BPUPKI singkatan dari...",
        options: [
            "Badan Penyelidik Usaha-Usaha Persiapan Kemerdekaan",
            "Badan Pembantu Usaha Kemerdekaan Indonesia",
            "Badan Penyelidik Urgensi Kemerdekaan",
            "Badan Persatuan Usaha Kemerdekaan",
            "Badan Pembentukan Undang-Undang Kemerdekaan"
        ],
        correct: 0
    }
];

// Pertanyaan untuk Kelas 12 (Materi Lanjutan)
const kelas12Questions = [
    {
        question: "Dalam konteks globalisasi, nilai-nilai Pancasila dapat berfungsi sebagai...",
        options: [
            "Penghalang kemajuan teknologi",
            "Penjaga identitas dan jati diri bangsa",
            "Pemisah dari negara lain",
            "Pelopor isolasionisme",
            "Pembatas hubungan internasional"
        ],
        correct: 1
    },
    {
        question: "Penerapan sila pertama dalam kehidupan sehari-hari adalah...",
        options: [
            "Tidak pernah beribadah",
            "Memperlakukan semua manusia dengan adil dan hormat",
            "Menghindari berinteraksi dengan orang lain",
            "Hanya bergaul dengan kelompok sendiri",
            "Mengutamakan kepentingan diri sendiri"
        ],
        correct: 1
    },
    {
        question: "Sila ketiga 'Persatuan Indonesia' mengajarkan kita untuk...",
        options: [
            "Memisahkan diri dari kelompok lain",
            "Mementingkan kepentingan kelompok sendiri",
            "Menjaga kesatuan dan kesatuan dalam keberagaman",
            "Tidak pernah bersatu dengan orang lain",
            "Hanya bersatu dengan teman dekat"
        ],
        correct: 2
    },
    {
        question: "Bagaimana penerapan sila keempat dalam sistem pemerintahan Indonesia?",
        options: [
            "Tidak ada musyawarah dalam pengambilan keputusan",
            "Musyawarah untuk mufakat dalam pengambilan keputusan",
            "Keputusan diambil oleh satu orang saja",
            "Tidak perlu melibatkan rakyat",
            "Musyawarah hanya untuk formalitas"
        ],
        correct: 1
    },
    {
        question: "Pancasila sebagai ideologi terbuka berarti...",
        options: [
            "Dapat diubah sesuai keinginan siapa saja",
            "Dapat dikembangkan sesuai perkembangan zaman namun tetap mempertahankan nilai-nilai dasar",
            "Tidak memiliki nilai-nilai yang tetap",
            "Bisa ditinggalkan kapan saja",
            "Hanya berlaku untuk generasi tertentu"
        ],
        correct: 1
    },
    {
        question: "Perwujudan sila kelima 'Keadilan sosial' dalam pembangunan adalah...",
        options: [
            "Hanya membangun di kota besar",
            "Pemberian kesempatan yang sama dalam pembangunan",
            "Mementingkan kelompok tertentu saja",
            "Tidak ada program pemberdayaan masyarakat",
            "Pembangunan hanya untuk orang kaya"
        ],
        correct: 1
    },
    {
        question: "Tantangan terbesar penerapan nilai-nilai Pancasila di era digital adalah...",
        options: [
            "Terlalu banyak aturan",
            "Penyebaran hoaks dan intoleransi",
            "Tidak ada tantangan",
            "Semua orang sudah memahami Pancasila",
            "Pancasila sudah tidak relevan"
        ],
        correct: 1
    }
];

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

// Simpan skor ke localStorage
function saveScore(score, total, level) {
    const result = {
        date: new Date().toISOString(),
        score: score,
        total: total,
        level: level,
        percentage: Math.round((score / total) * 100)
    };
    
    // Ambil riwayat yang ada
    let history = JSON.parse(localStorage.getItem('quizPancasilaHistory')) || [];
    
    // Tambah hasil baru
    history.push(result);
    
    // Simpan ke localStorage (maksimal 20 riwayat)
    if (history.length > 20) {
        history = history.slice(-20);
    }
    
    localStorage.setItem('quizPancasilaHistory', JSON.stringify(history));
    localStorage.setItem('quizPancasilaLastScore', JSON.stringify(result));
}

// Ambil riwayat dari localStorage
function getHistory() {
    return JSON.parse(localStorage.getItem('quizPancasilaHistory')) || [];
}

// Ambil skor terakhir
function getLastScore() {
    return JSON.parse(localStorage.getItem('quizPancasilaLastScore')) || null;
}

// Hapus riwayat
function clearHistory() {
    localStorage.removeItem('quizPancasilaHistory');
    localStorage.removeItem('quizPancasilaLastScore');
}

// ==========================================
// NAVIGATION FUNCTIONS
// ==========================================

// Tampilkan halaman tertentu
function showPage(pageId) {
    // Sembunyikan semua halaman
    document.querySelectorAll('.page').forEach(page => {
        page.classList.remove('active');
    });
    
    // Tampilkan halaman yang dipilih
    document.getElementById(pageId).classList.add('active');
}

// ==========================================
// QUIZ FUNCTIONS
// ==========================================

// Pilih level dan mulai quiz
function selectLevel(level) {
    quizState.currentLevel = level;
    quizState.currentQuestionIndex = 0;
    quizState.score = 0;
    quizState.correctAnswers = 0;
    quizState.wrongAnswers = 0;
    quizState.answered = false;
    quizState.selectedAnswer = null;
    
    // Pilih soal berdasarkan level
    switch(level) {
        case 10:
            quizState.questions = [...kelas10Questions];
            break;
        case 11:
            quizState.questions = [...kelas11Questions];
            break;
        case 12:
            quizState.questions = [...kelas12Questions];
            break;
    }
    
    // Acak soal dan ambil 5 soal
    shuffleArray(quizState.questions);
    quizState.questions = quizState.questions.slice(0, 5);
    
    // Update UI
    document.getElementById('current-level').textContent = `Kelas ${level}`;
    document.getElementById('total-questions').textContent = quizState.questions.length;
    document.getElementById('current-score').textContent = '0';
    
    // Tampilkan halaman quiz
    showPage('quiz-page');
    
    // Tampilkan soal pertama
    displayQuestion();
}

// Acak array (Fisher-Yates shuffle)
function shuffleArray(array) {
    for (let i = array.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [array[i], array[j]] = [array[j], array[i]];
    }
    return array;
}

// Tampilkan soal
function displayQuestion() {
    const question = quizState.questions[quizState.currentQuestionIndex];
    
    // Update progress
    const progress = ((quizState.currentQuestionIndex + 1) / quizState.questions.length) * 100;
    document.getElementById('progress-fill').style.width = `${progress}%`;
    document.getElementById('progress-text').textContent = 
        `${quizState.currentQuestionIndex + 1}/${quizState.questions.length}`;
    
    // Tampilkan pertanyaan
    document.getElementById('question-text').textContent = question.question;
    
    // Tampilkan opsi jawaban
    const optionsContainer = document.getElementById('options-container');
    const optionButtons = optionsContainer.querySelectorAll('.option-btn');
    
    question.options.forEach((option, index) => {
        const btn = optionButtons[index];
        btn.querySelector('.option-text').textContent = option;
        btn.classList.remove('correct', 'wrong');
        btn.disabled = false;
    });
    
    // Sembunyikan feedback
    document.getElementById('feedback-container').classList.remove('show');
    
    // Reset state
    quizState.answered = false;
    quizState.selectedAnswer = null;
}

// Pilih jawaban
function selectAnswer(selectedIndex) {
    if (quizState.answered) return;
    
    quizState.answered = true;
    quizState.selectedAnswer = selectedIndex;
    
    const question = quizState.questions[quizState.currentQuestionIndex];
    const optionsContainer = document.getElementById('options-container');
    const optionButtons = optionsContainer.querySelectorAll('.option-btn');
    
    // Nonaktifkan semua tombol
    optionButtons.forEach(btn => btn.disabled = true);
    
    // Tandai jawaban benar dan salah
    if (selectedIndex === question.correct) {
        optionButtons[selectedIndex].classList.add('correct');
        quizState.score += 10;
        quizState.correctAnswers++;
        document.getElementById('current-score').textContent = quizState.score;
        
        // Tampilkan feedback benar
        showFeedback(true);
    } else {
        optionButtons[selectedIndex].classList.add('wrong');
        optionButtons[question.correct].classList.add('correct');
        quizState.wrongAnswers++;
        
        // Tampilkan feedback salah
        showFeedback(false);
    }
}

// Tampilkan feedback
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

// Next question
function nextQuestion() {
    quizState.currentQuestionIndex++;
    
    if (quizState.currentQuestionIndex < quizState.questions.length) {
        displayQuestion();
    } else {
        showResult();
    }
}

// Tampilkan hasil
function showResult() {
    // Simpan skor ke localStorage
    saveScore(quizState.score, quizState.questions.length * 10, quizState.currentLevel);
    
    // Kirim nilai ke database melalui server
    const quizIdMap = { 10: 1, 11: 2, 12: 3 };
    const quizId = quizIdMap[quizState.currentLevel] || 0;
    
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
            console.log('Response dari server:', data);
        })
        .catch(error => {
            console.error('Error menyimpan nilai:', error);
        });
    }
    
    // Update UI hasil
    document.getElementById('final-score').textContent = quizState.score;
    document.getElementById('correct-count').textContent = quizState.correctAnswers;
    document.getElementById('wrong-count').textContent = quizState.wrongAnswers;
    
    const accuracy = Math.round((quizState.correctAnswers / quizState.questions.length) * 100);
    document.getElementById('accuracy').textContent = `${accuracy}%`;
    
    // Tampilkan pesan berdasarkan skor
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
    
    // Tampilkan halaman hasil
    showPage('result-page');
}

// ==========================================
// RECAP FUNCTIONS
// ==========================================

// Tampilkan halaman rekap
function showRecap() {
    const history = getHistory();
    
    // Hitung statistik
    const totalQuiz = history.length;
    const bestScore = totalQuiz > 0 ? Math.max(...history.map(h => h.score)) : 0;
    const avgScore = totalQuiz > 0 
        ? Math.round(history.reduce((sum, h) => sum + h.percentage, 0) / totalQuiz) 
        : 0;
    
    // Update UI
    document.getElementById('recap-total-quiz').textContent = totalQuiz;
    document.getElementById('recap-best-score').textContent = bestScore;
    document.getElementById('recap-avg-score').textContent = `${avgScore}%`;
    
    // Tampilkan riwayat
    const historyList = document.getElementById('history-list');
    
    if (history.length === 0) {
        historyList.innerHTML = '<div class="empty-history">Belum ada riwayat quiz. Mulai quiz sekarang!</div>';
    } else {
        // Urutkan dari yang terbaru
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
                    <span class="history-score ${scoreClass}">${item.score}/${item.total * 10}</span>
                </div>
            `;
        }).join('');
    }
    
    // Tampilkan halaman recap
    showPage('recap-page');
}

// ==========================================
// EVENT LISTENERS
// ==========================================

document.addEventListener('DOMContentLoaded', function() {
    // Tombol Mulai
    document.getElementById('btn-start').addEventListener('click', function() {
        showPage('level-page');
    });
    
    // Pilih Level
    document.querySelectorAll('.level-card').forEach(card => {
        card.addEventListener('click', function() {
            const level = parseInt(this.dataset.level);
            selectLevel(level);
        });
    });
    
    // Pilih Jawaban
    document.querySelectorAll('.option-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const index = parseInt(this.dataset.index);
            selectAnswer(index);
        });
    });
    
    // Next Question
    document.getElementById('btn-next').addEventListener('click', nextQuestion);
    
    // Ulangi Quiz
    document.getElementById('btn-retry').addEventListener('click', function() {
        if (quizState.currentLevel) {
            selectLevel(quizState.currentLevel);
        } else {
            showPage('level-page');
        }
    });
    
    // Lihat Rekap
    document.getElementById('btn-recap').addEventListener('click', showRecap);
    
    // Kembali ke Hasil
    document.getElementById('btn-back-to-result').addEventListener('click', function() {
        showPage('result-page');
    });
    
    // Hapus Riwayat
    document.getElementById('btn-clear-history').addEventListener('click', function() {
        if (confirm('Apakah Anda yakin ingin menghapus semua riwayat quiz?')) {
            clearHistory();
            showRecap(); // Refresh halaman recap
        }
    });
});

// ==========================================
// FUNGSI UTILITAS
// ==========================================

// Format tanggal
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
}

// Dapatkan pesan motivasi berdasarkan skor
function getMotivationalMessage(percentage) {
    if (percentage >= 80) {
        return '🌟 Luar Biasa! Kamu sangat memahami Pancasila!';
    } else if (percentage >= 60) {
        return '👍 Bagus! Terus belajar ya!';
    } else if (percentage >= 40) {
        return '📚 Cukup baik! Jangan menyerah, coba lagi!';
    } else {
        return '📖 Tetap semangat! Belajar lagi ya!';
    }
}