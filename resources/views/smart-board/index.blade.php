<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SUNDARA — Smart Board Kiosk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Sundanese:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-sundanese {
            font-family: 'Noto Sans Sundanese', 'Plus Jakarta Sans', sans-serif;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }
        .animate-shake {
            animation: shake 0.35s ease-in-out;
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col selection:bg-sky-500 selection:text-slate-950">

    {{-- Top Bar Minimalis Kiosk --}}
    <header class="border-b border-slate-800/80 bg-slate-900/80 backdrop-blur px-6 py-3.5 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-sky-400 to-indigo-500 flex items-center justify-center font-extrabold text-slate-950 text-lg shadow-lg shadow-sky-500/20">
                ᮞ
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-extrabold tracking-wide text-white text-base">SUNDARA</span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700 font-medium">
                        Smart Board Kiosk
                    </span>
                </div>
                <p id="kiosk-subtitle" class="text-xs text-slate-400">Menunggu koneksi sesi dari Portal Guru...</p>
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <span id="kiosk-mode-pill"
                  class="hidden px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">
                MODE BELAJAR
            </span>

            <span id="kiosk-progress-pill"
                  class="hidden px-3 py-1 rounded-full text-xs font-semibold bg-slate-800 border border-slate-700 text-slate-200">
                Soal 1 / 1
            </span>

            <a href="{{ url('/sesi-pembelajaran') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition">
                <span>&larr;</span>
                <span>Portal Guru</span>
            </a>

            {{-- Tombol Koneksi Hardware ESP32 via USB (Web Serial) --}}
            <button type="button"
                    id="btn-connect-usb-rfid"
                    onclick="connectUsbRfidReader()"
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/40 text-xs font-semibold text-emerald-300 transition">
                <span id="usb-rfid-dot" class="h-2 w-2 rounded-full bg-slate-500"></span>
                <span id="usb-rfid-label">Hubungkan RFID</span>
            </button>

            <button type="button"
                    onclick="toggleSimulatorDrawer()"
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-sky-300 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
                Simulasi RFID
            </button>
        </div>
    </header>

    {{-- Main Stage --}}
    <main class="flex-1 flex flex-col items-center justify-center p-6 max-w-6xl w-full mx-auto">

        {{-- STATE 1: STANDBY --}}
        <section id="kiosk-standby" class="text-center max-w-lg mx-auto space-y-5">
            <div class="mx-auto w-24 h-24 rounded-3xl bg-slate-900 border border-slate-800 flex items-center justify-center shadow-2xl relative">
                <span class="absolute -top-1 -right-1 flex h-4 w-4">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-4 w-4 bg-sky-500"></span>
                </span>
                <span class="font-sundanese text-5xl text-sky-400 font-bold">ᮞᮥᮔ᮪ᮓᮛ</span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                Papan Pintar Siap Digunakan
            </h1>
            <p class="text-sm text-slate-400 leading-relaxed">
                Silakan minta guru memilih soal dan menekan <strong class="text-slate-200">Mulai Sesi Pembelajaran</strong> di Portal Guru.
                Anda juga dapat menghubungkan alat melalui tombol <em>Hubungkan RFID</em> atau mengetes via <em>Simulasi RFID</em> di kanan atas.
            </p>

            <div id="standby-card-preview"
                 class="hidden rounded-2xl border border-sky-500/30 bg-sky-500/10 p-4 text-center transition">
                <div class="text-xs text-sky-300 font-semibold uppercase tracking-wider">Kartu Terbaca (Mode Bebas)</div>
                <div id="standby-card-label" class="font-sundanese text-4xl font-bold text-white mt-1">-</div>
                <div id="standby-card-latin" class="text-xs text-slate-300 mt-1">-</div>
            </div>
        </section>

        {{-- STATE 2: SESI AKTIF --}}
        <section id="kiosk-active" class="hidden w-full space-y-6">
            <div id="kiosk-instruction-banner"
                 class="hidden rounded-2xl border border-indigo-500/30 bg-indigo-500/10 px-5 py-3 text-center text-sm text-indigo-200">
            </div>

            {{-- Area Soal Utama --}}
            <div class="rounded-3xl border border-slate-800 bg-slate-900/90 p-6 sm:p-8 shadow-2xl text-center space-y-4">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span id="kiosk-question-type-badge"
                          class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-800 text-sky-300 border border-slate-700">
                        Susun Kata
                    </span>

                    <button type="button"
                            id="btn-play-audio"
                            onclick="playCompletedWordPronunciation(currentSessionData)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 border border-sky-500/30 transition">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.383 3.076A1 1 0 0110 4v12a1 1 0 01-1.707.707L4.586 13H2a1 1 0 01-1-1V8a1 1 0 011-1h2.586l3.707-3.707a1 1 0 011.09-.217zM14.657 2.929a1 1 0 011.414 0A9.972 9.972 0 0119 10a9.972 9.972 0 01-2.929 7.071 1 1 0 01-1.414-1.414A7.971 7.971 0 0017 10c0-2.21-.894-4.208-2.343-5.657a1 1 0 010-1.414zm-2.829 2.828a1 1 0 011.415 0A5.983 5.983 0 0115 10a5.984 5.984 0 01-1.757 4.243 1 1 0 01-1.415-1.415A3.984 3.984 0 0013 10a3.983 3.983 0 00-1.172-2.828 1 1 0 010-1.415z"/>
                        </svg>
                        Dengarkan Contoh
                    </button>
                </div>

                <h2 id="kiosk-prompt-text" class="text-xl sm:text-3xl font-extrabold text-white tracking-tight">
                    Memuat soal...
                </h2>

                <div id="kiosk-latin-display" class="text-base sm:text-lg font-semibold text-amber-300">
                    -
                </div>

                <p id="kiosk-hint-text" class="hidden text-xs sm:text-sm text-slate-400 max-w-xl mx-auto">
                    -
                </p>
            </div>

            {{-- Feedback Banner (Khusus Mode Latihan) --}}
            <div id="kiosk-feedback-banner"
                 class="hidden rounded-2xl border px-5 py-3.5 text-center text-sm sm:text-base font-bold transition">
            </div>

            {{-- Visualisasi Gabungan Penulisan Kata Aksara Sunda yang Benar (Khusus Mode Latihan) --}}
            <div id="kiosk-completed-word-showcase"
                 class="hidden rounded-3xl border-2 border-emerald-400/60 bg-gradient-to-b from-emerald-500/15 to-slate-900/95 p-6 sm:p-8 text-center shadow-2xl space-y-3">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-xs font-bold uppercase tracking-wider">
                    <span>&#10003; Penulisan Kata Aksara Sunda yang Benar</span>
                </div>
                <div id="showcase-sundanese-word"
                     class="font-sundanese text-6xl sm:text-7xl font-bold text-white tracking-wider py-2">
                    -
                </div>
                <div class="flex items-center justify-center gap-2.5">
                    <span id="showcase-latin-word" class="text-base sm:text-lg font-bold text-emerald-300">-</span>
                    <button type="button"
                            onclick="playCompletedWordPronunciation(currentSessionData)"
                            title="Ulangi Pengucapan Kata"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-xs font-bold text-emerald-200 transition cursor-pointer">
                        🔊 Dengar Cara Baca
                    </button>
                </div>
                <div id="showcase-auto-next-hint" class="text-xs text-slate-400 pt-1">
                    Otomatis melanjutkan ke soal berikutnya...
                </div>
            </div>

            {{-- Area Papan Slot Kartu --}}
            <div id="kiosk-board-stage" class="py-2"></div>

            {{-- Navigasi & Aksi Kiosk --}}
            <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                <button type="button"
                        onclick="resetBoardFromKiosk()"
                        class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs sm:text-sm font-semibold text-slate-300 transition">
                    ↺ Ulangi Susunan Soal Ini
                </button>

                <div class="flex items-center gap-3">
                    <button type="button"
                            id="btn-kiosk-prev"
                            onclick="navigateFromKiosk('prev')"
                            class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 disabled:opacity-40 border border-slate-700 text-xs sm:text-sm font-semibold text-white transition">
                        ← Sebelumnya
                    </button>

                    <button type="button"
                            id="btn-kiosk-next"
                            onclick="handleNextOrFinishClick()"
                            class="px-6 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-xs sm:text-sm font-extrabold text-slate-950 shadow-lg shadow-sky-500/25 transition">
                        Soal Berikutnya →
                    </button>
                </div>
            </div>
        </section>

        {{-- STATE 3: SESI SELESAI --}}
        <section id="kiosk-finished" class="hidden text-center max-w-xl mx-auto w-full">
            <div class="rounded-3xl border border-emerald-500/30 bg-slate-900/95 p-8 sm:p-10 shadow-2xl space-y-6">
                <div class="mx-auto w-20 h-20 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 text-4xl">
                    ✓
                </div>

                <div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                        Sesi Selesai
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white mt-3">
                        Hatur Nuhun! Sesi Selesai
                    </h2>
                    <p id="fin-subtitle" class="text-sm text-slate-400 mt-1">
                        Semua hasil susunan aksara telah tersimpan ke sistem.
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-3 pt-2">
                    <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">
                        <div class="text-xs text-slate-400">Akurasi</div>
                        <div id="fin-accuracy" class="text-2xl font-extrabold text-sky-400 mt-1">0%</div>
                    </div>
                    <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">
                        <div class="text-xs text-slate-400">Tepat</div>
                        <div id="fin-benar" class="text-2xl font-extrabold text-emerald-400 mt-1">0</div>
                    </div>
                    <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">
                        <div class="text-xs text-slate-400">Percobaan</div>
                        <div id="fin-percobaan" class="text-2xl font-extrabold text-slate-200 mt-1">0</div>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    <button type="button"
                            onclick="returnToStandby()"
                            class="px-5 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-sm font-semibold text-white transition">
                        Layar Siaga
                    </button>

                    <a href="{{ url('/sesi-pembelajaran') }}"
                       class="px-5 py-3 rounded-xl bg-sky-500 hover:bg-sky-400 text-sm font-extrabold text-slate-950 shadow-lg shadow-sky-500/20 transition">
                        &larr; Kembali ke Portal Guru
                    </a>
                </div>
            </div>
        </section>
    </main>

    {{-- MODAL KONFIRMASI SELESAIKAN UJIAN --}}
    <div id="exam-confirm-modal"
         class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="max-w-md w-full rounded-3xl border border-amber-500/30 bg-slate-900 p-6 sm:p-7 shadow-2xl space-y-5">
            <div class="flex items-center gap-3">
                <div class="h-11 w-11 rounded-2xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-amber-300 text-xl font-bold">
                    !
                </div>
                <div>
                    <h3 class="text-lg font-extrabold text-white">Selesaikan Ujian?</h3>
                    <p class="text-xs text-slate-400">Pastikan seluruh jawaban pada papan sudah sesuai.</p>
                </div>
            </div>

            <p class="text-sm text-slate-300 leading-relaxed">
                Setelah ujian diselesaikan, jawaban akan dikunci dan dikirim ke Portal Guru untuk penilaian akhir.
            </p>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button"
                        onclick="closeExamConfirmModal()"
                        class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs sm:text-sm font-semibold text-slate-300 transition">
                    Periksa Kembali
                </button>
                <button type="button"
                        onclick="confirmFinishExam()"
                        class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-xs sm:text-sm font-extrabold text-slate-950 transition">
                    Ya, Selesaikan Ujian
                </button>
            </div>
        </div>
    </div>

    {{-- DRAWER SIMULATOR TAP KARTU RFID --}}
    <aside id="rfid-simulator-drawer"
           class="hidden fixed bottom-4 right-4 z-40 w-[92vw] max-w-md rounded-2xl border border-slate-700 bg-slate-900/95 backdrop-blur-xl shadow-2xl overflow-hidden">
        <div class="px-4 py-3 bg-slate-800/90 border-b border-slate-700 flex items-center justify-between">
            <div>
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-sky-300">Simulator Tap Kartu RFID</h4>
                <p class="text-[11px] text-slate-400">Klik kartu di bawah untuk simulasi scan ESP32</p>
            </div>
            <button type="button"
                    onclick="toggleSimulatorDrawer()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-700">
                ✕
            </button>
        </div>

        <div class="p-4 space-y-3">
            <form onsubmit="submitManualCardCode(event)" class="flex gap-2">
                <input type="text"
                       id="manual-card-code"
                       placeholder="Ketik kode kartu (misal: UID_KA)"
                       class="flex-1 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs font-mono text-white placeholder-slate-500 focus:border-sky-400 focus:outline-none">
                <button type="submit"
                        class="px-3.5 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 font-bold text-xs transition">
                    Tap
                </button>
            </form>

            <div class="grid grid-cols-3 gap-2 max-h-56 overflow-y-auto pr-1">
                @forelse($cards ?? [] as $card)
                    <button type="button"
                            onclick="simulateCardTap('{{ $card->uid }}')"
                            class="p-2.5 rounded-xl border border-slate-800 bg-slate-950/80 hover:border-sky-400 hover:bg-sky-500/10 text-center transition group">
                        <div class="font-sundanese text-xl font-bold text-white group-hover:text-sky-300">
                            {{ $card->char_sundanese ?: $card->name }}
                        </div>
                        <div class="text-[11px] font-semibold text-slate-300 truncate">{{ $card->name }}</div>
                        <div class="text-[10px] font-mono text-slate-500 truncate">{{ $card->uid }}</div>
                    </button>
                @empty
                    <div class="col-span-3 text-center text-xs text-slate-500 py-4">
                        Belum ada data kartu RFID di database.
                    </div>
                @endforelse
            </div>
        </div>
    </aside>

    <audio id="kiosk-audio-player" class="hidden"></audio>

    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        function getActiveAuthToken() {
            const keys = ['auth_token', 'token', 'sso_token'];
            for (const k of keys) {
                const val = localStorage.getItem(k);
                if (val && String(val).trim() !== '') {
                    return String(val).trim();
                }
            }
            return '';
        }

        function syncTokenStorage(token) {
            if (!token) return;
            localStorage.setItem('auth_token', token);
            localStorage.setItem('token', token);
            localStorage.setItem('sso_token', token);
        }

        const initialToken = getActiveAuthToken();
        if (initialToken) {
            syncTokenStorage(initialToken);
        }

        function buildApiHeaders() {
            const token = getActiveAuthToken();
            return {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
            };
        }

        let currentSessionData = null;
        let lastCompletedId = null;
        let isFinishedScreenOpen = false;
        let errorSlotIndex = null;
        let errorSlotTimer = null;
        let autoAdvanceTimer = null;
        const autoAdvancedQuestions = new Set();

        document.addEventListener('DOMContentLoaded', () => {
            syncKioskState();
            setInterval(syncKioskState, 2000);
        });

        window.addEventListener('storage', (event) => {
            if (['auth_token', 'token', 'sso_token'].includes(event.key)) {
                syncKioskState();
            }
        });

        function toggleSimulatorDrawer() {
            document.getElementById('rfid-simulator-drawer').classList.toggle('hidden');
        }

        async function apiCall(url, method = 'GET', payload = null) {
            const opts = {
                method,
                headers: buildApiHeaders(),
            };
            if (payload) opts.body = JSON.stringify(payload);
            const res = await fetch(url, opts);
            let data = {};
            try {
                data = await res.json();
            } catch (_) {
                data = {};
            }
            if (!res.ok) {
                throw new Error(data.message || `Gagal berkomunikasi dengan server (HTTP ${res.status}).`);
            }
            return data;
        }

        async function syncKioskState() {
            try {
                const data = await apiCall('/api/session/current');
                applySessionState(data);
            } catch (err) {
                console.error('Polling kiosk gagal:', err);
            }
        }

        function applySessionState(data) {
            const standbyEl = document.getElementById('kiosk-standby');
            const activeEl = document.getElementById('kiosk-active');
            const finishedEl = document.getElementById('kiosk-finished');
            const modePill = document.getElementById('kiosk-mode-pill');
            const progressPill = document.getElementById('kiosk-progress-pill');
            const subtitleEl = document.getElementById('kiosk-subtitle');

            if (data.has_active_session && data.session) {
                isFinishedScreenOpen = false;
                currentSessionData = data.session;

                standbyEl.classList.add('hidden');
                finishedEl.classList.add('hidden');
                activeEl.classList.remove('hidden');

                const isExam = data.session.mode === 'ujian';
                modePill.classList.remove('hidden');
                modePill.textContent = isExam ? 'MODE UJIAN' : 'MODE BELAJAR';
                modePill.className = isExam
                    ? 'px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-500/30'
                    : 'px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-sky-500/20 text-sky-300 border border-sky-500/30';

                const qNum = (data.session.current_question_index ?? 0) + 1;
                const qTotal = sessionTotalQuestions(data.session);
                progressPill.classList.remove('hidden');
                progressPill.textContent = `Soal ${qNum} / ${qTotal}`;

                subtitleEl.textContent = `${data.session.class_name || 'Kelas'}${data.session.student_name ? ' • ' + data.session.student_name : ''}`;

                renderActiveQuestion(data.session);
            } else {
                clearTimeout(autoAdvanceTimer);
                currentSessionData = null;
                modePill.classList.add('hidden');
                progressPill.classList.add('hidden');

                if (data.recently_completed && String(data.recently_completed.id) !== String(lastCompletedId)) {
                    lastCompletedId = data.recently_completed.id;
                    isFinishedScreenOpen = true;
                    showFinishedScreen(data.recently_completed);
                    return;
                }

                if (!isFinishedScreenOpen) {
                    activeEl.classList.add('hidden');
                    finishedEl.classList.add('hidden');
                    standbyEl.classList.remove('hidden');
                    subtitleEl.textContent = 'Siaga — Menunggu sesi dimulai oleh guru';
                }
            }
        }

        function sessionTotalQuestions(session) {
            return session.total_questions ?? 1;
        }

        function renderActiveQuestion(session) {
            const q = session.current_question || {};
            const isExam = session.mode === 'ujian';
            const isSingle = q.question_type === 'single';

            const instBanner = document.getElementById('kiosk-instruction-banner');
            if (session.instruction) {
                instBanner.textContent = session.instruction;
                instBanner.classList.remove('hidden');
            } else {
                instBanner.classList.add('hidden');
            }

            if (isExam) {
                document.getElementById('kiosk-question-type-badge').textContent = 'Asesmen Menulis Aksara Sunda';
            } else {
                document.getElementById('kiosk-question-type-badge').textContent = isSingle
                    ? 'Pengenalan Aksara Tunggal'
                    : `Susun Kata (${q.slot_count || 0} Suku Kata)`;
            }

            const btnPlayAudio = document.getElementById('btn-play-audio');
            if (isExam) {
                btnPlayAudio.classList.add('hidden');
            } else {
                btnPlayAudio.classList.remove('hidden');
            }

            document.getElementById('kiosk-prompt-text').textContent = q.prompt_text || q.title || 'Tempelkan Kartu Aksara';
            document.getElementById('kiosk-latin-display').textContent = q.latin_text ? `“${q.latin_text}”` : '';

            const hintEl = document.getElementById('kiosk-hint-text');
            if (!isExam && q.hint_text) {
                hintEl.textContent = `Petunjuk: ${q.hint_text}`;
                hintEl.classList.remove('hidden');
            } else {
                hintEl.classList.add('hidden');
            }

            const banner = document.getElementById('kiosk-feedback-banner');
            if (isExam) {
                banner.classList.add('hidden');
            } else if (session.needs_rarangken_active && errorSlotIndex === null) {
                const activeNo = (session.current_slot_index ?? 0) + 1;
                banner.className = 'rounded-2xl border px-5 py-3.5 text-center text-sm sm:text-base font-bold transition border-amber-400/50 bg-amber-500/15 text-amber-200';
                banner.textContent = `Silakan masukkan rarangkén pada Slot ${activeNo} sebelum lanjut ke huruf berikutnya.`;
                banner.classList.remove('hidden');
            }

            document.getElementById('btn-kiosk-prev').disabled = (session.current_question_index ?? 0) <= 0;
            const nextBtn = document.getElementById('btn-kiosk-next');
            if (session.is_last_question) {
                nextBtn.textContent = isExam ? 'Selesaikan Ujian ✓' : 'Selesai Latihan ✓';
                nextBtn.className = isExam
                    ? 'px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-xs sm:text-sm font-extrabold text-slate-950 shadow-lg shadow-amber-500/25 transition'
                    : 'px-6 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-xs sm:text-sm font-extrabold text-slate-950 shadow-lg shadow-emerald-500/25 transition';
            } else {
                nextBtn.textContent = 'Soal Berikutnya →';
                nextBtn.className = 'px-6 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-xs sm:text-sm font-extrabold text-slate-950 shadow-lg shadow-sky-500/25 transition';
            }

            const showcaseEl = document.getElementById('kiosk-completed-word-showcase');
            const questionKey = `${session.id}_${session.current_question_index}`;

            if (!isExam && session.is_question_completed) {
                document.getElementById('showcase-sundanese-word').textContent =
                    session.full_sundanese_word || q.sundanese_text || '-';
                document.getElementById('showcase-latin-word').textContent =
                    q.latin_text || q.title || '';

                const alreadyAutoAdvanced = autoAdvancedQuestions.has(questionKey);
                document.getElementById('showcase-auto-next-hint').textContent = alreadyAutoAdvanced
                    ? 'Soal ini sudah dijawab. Gunakan tombol navigasi di bawah untuk berpindah soal.'
                    : (session.is_last_question
                        ? 'Semua soal selesai! Menyimpan hasil sesi dalam 3.5 detik...'
                        : 'Bagus! Otomatis lanjut ke soal berikutnya dalam 3.5 detik...');
                showcaseEl.classList.remove('hidden');

                if (!alreadyAutoAdvanced) {
                    autoAdvancedQuestions.add(questionKey);

                    setTimeout(() => {
                        playCompletedWordPronunciation(session);
                    }, 750);

                    clearTimeout(autoAdvanceTimer);
                    autoAdvanceTimer = setTimeout(() => {
                        if (session.is_last_question) {
                            confirmFinishExam();
                        } else {
                            navigateFromKiosk('next');
                        }
                    }, 3600);
                }
            } else {
                showcaseEl.classList.add('hidden');
            }

            const boardStage = document.getElementById('kiosk-board-stage');
            const slots = session.slots_status || [];

            if (isExam) {
                const singleCanvas = slots[0] || { is_filled: false, placed: null };
                const filled = singleCanvas.is_filled && singleCanvas.placed;

                boardStage.innerHTML = `
                    <div class="max-w-2xl mx-auto rounded-3xl border-2 ${filled ? 'border-slate-600 bg-slate-900/95' : 'border-slate-800 bg-slate-900/75'} p-8 sm:p-10 text-center shadow-2xl transition">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">
                            Papan Susunan Aksara Sunda
                        </div>
                        <div class="font-sundanese text-6xl sm:text-7xl font-bold ${filled ? 'text-white tracking-wider' : 'text-slate-700'} my-6 min-h-[5.5rem] flex items-center justify-center break-all">
                            ${filled ? escapeHtml(singleCanvas.placed.label) : '—'}
                        </div>
                        <div class="text-xs text-slate-500">
                            ${filled ? 'Tempelkan kartu berikutnya untuk melanjutkan kata, atau klik tombol lanjut di bawah.' : 'Tempelkan kartu aksara Sunda satu per satu sesuai urutan penulisan.'}
                        </div>
                    </div>
                `;
                return;
            }

            if (isSingle) {
                const slot = slots[0] || { state: 'empty', is_filled: false, is_active: true };
                const isError = errorSlotIndex === 0;
                const isRarangken = slot.state === 'needs_rarangken';
                const isComplete = slot.state === 'complete';
                const filled = slot.is_filled && slot.placed;

                let borderStyle = 'border-sky-400 bg-slate-900/90 ring-4 ring-sky-500/15';
                let charColor = filled ? 'text-white' : 'text-slate-700';
                let statusLabel = 'Tempelkan 1 Kartu Aksara';

                if (isError) {
                    borderStyle = 'border-rose-500 bg-rose-500/15 ring-4 ring-rose-500/20';
                    charColor = 'text-rose-200';
                    statusLabel = 'Kartu Belum Tepat!';
                } else if (isRarangken) {
                    borderStyle = 'border-amber-400 bg-amber-500/15 ring-4 ring-amber-400/20';
                    charColor = 'text-amber-300';
                    statusLabel = 'Masukkan Rarangkén!';
                } else if (isComplete) {
                    borderStyle = 'border-emerald-400 bg-emerald-500/15 ring-4 ring-emerald-400/15';
                    charColor = 'text-emerald-200';
                    statusLabel = 'Lengkap & Benar!';
                }

                boardStage.innerHTML = `
                    <div class="max-w-xs mx-auto rounded-3xl border-2 ${borderStyle} p-8 text-center shadow-2xl transition">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-300 mb-3">
                            ${statusLabel}
                        </div>
                        <div class="font-sundanese text-7xl sm:text-8xl font-bold ${charColor} my-4">
                            ${filled ? escapeHtml(slot.placed.label) : '?'}
                        </div>
                        <div class="text-sm font-semibold ${isRarangken ? 'text-amber-200' : (filled ? 'text-emerald-300' : 'text-slate-500')}">
                            ${filled ? escapeHtml(slot.placed.latin || slot.placed.code) : 'Menunggu scan kartu RFID...'}
                        </div>
                    </div>
                `;
            } else {
                const cols = Math.min(Math.max(slots.length, 2), 6);
                boardStage.innerHTML = `
                    <div class="grid grid-cols-2 sm:grid-cols-${cols} gap-4">
                        ${slots.map((slot, idx) => {
                            const filled = slot.is_filled && slot.placed;
                            const active = slot.is_active && !session.is_question_completed;
                            const isError = errorSlotIndex === idx;
                            const isRarangken = slot.state === 'needs_rarangken';
                            const isComplete = slot.state === 'complete';

                            let cardClass = 'border-slate-800 bg-slate-900/70';
                            let charClass = filled ? 'text-white' : 'text-slate-700';
                            let badgeText = active ? 'Tempel sekarang' : 'Menunggu';
                            let badgeClass = active ? 'text-sky-300' : 'text-slate-500';

                            if (isError) {
                                cardClass = 'border-rose-500 bg-rose-500/15 ring-4 ring-rose-500/20';
                                charClass = 'text-rose-200';
                                badgeText = 'Salah Kartu!';
                                badgeClass = 'text-rose-300';
                            } else if (isRarangken) {
                                cardClass = 'border-amber-400 bg-amber-500/15 ring-4 ring-amber-400/20';
                                charClass = 'text-amber-300';
                                badgeText = 'Masukkan rarangkén';
                                badgeClass = 'text-amber-300';
                            } else if (isComplete) {
                                cardClass = 'border-emerald-400 bg-emerald-500/15';
                                charClass = 'text-emerald-200';
                                badgeText = escapeHtml(slot.placed?.latin || 'Selesai');
                                badgeClass = 'text-emerald-300';
                            } else if (active) {
                                cardClass = 'border-sky-400 bg-sky-500/10 ring-4 ring-sky-500/15';
                            }

                            return `
                                <div class="rounded-2xl border-2 ${cardClass} p-5 text-center transition">
                                    <div class="text-xs font-bold uppercase tracking-wider ${active ? 'text-sky-300' : 'text-slate-400'}">
                                        Slot ${idx + 1}
                                    </div>
                                    <div class="font-sundanese text-5xl sm:text-6xl font-bold ${charClass} my-4">
                                        ${filled ? escapeHtml(slot.placed.label) : (active ? '•' : '—')}
                                    </div>
                                    <div class="text-xs font-semibold ${badgeClass} truncate">
                                        ${badgeText}
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;
            }
        }

        function showFeedbackBanner(message, statusType, slotIdx = null) {
            if (currentSessionData?.mode === 'ujian') return;

            const banner = document.getElementById('kiosk-feedback-banner');
            const boardStage = document.getElementById('kiosk-board-stage');

            const styles = {
                correct: 'border-emerald-500/40 bg-emerald-500/15 text-emerald-200',
                needs_rarangken: 'border-amber-400/50 bg-amber-500/15 text-amber-200',
                recorded: 'border-amber-500/40 bg-amber-500/15 text-amber-200',
                wrong: 'border-rose-500/50 bg-rose-500/15 text-rose-200',
                info: 'border-sky-500/40 bg-sky-500/15 text-sky-200',
            };

            banner.className = `rounded-2xl border px-5 py-3.5 text-center text-sm sm:text-base font-bold transition ${styles[statusType] || styles.info}`;
            banner.textContent = message;
            banner.classList.remove('hidden');

            if (statusType === 'wrong') {
                errorSlotIndex = slotIdx ?? (currentSessionData?.current_slot_index ?? 0);
                clearTimeout(errorSlotTimer);
                if (currentSessionData) renderActiveQuestion(currentSessionData);

                boardStage.classList.remove('animate-shake');
                void boardStage.offsetWidth;
                boardStage.classList.add('animate-shake');

                errorSlotTimer = setTimeout(() => {
                    errorSlotIndex = null;
                    if (currentSessionData) renderActiveQuestion(currentSessionData);
                }, 2200);
            } else {
                errorSlotIndex = null;
            }

            if (statusType !== 'needs_rarangken') {
                clearTimeout(banner._timer);
                banner._timer = setTimeout(() => banner.classList.add('hidden'), 3500);
            }
        }

        function computeSlotSyllableMeta(slot, fallbackLatin = '') {
            let rawSyllable = '';

            if (slot && slot.placed) {
                const latinParts = String(slot.placed.latin || '')
                    .split('+')
                    .map((s) => s.trim())
                    .filter(Boolean);

                const codeParts = String(slot.placed.code || '')
                    .split('+')
                    .map((s) => s.trim().toUpperCase().replace(/^UID_/, ''))
                    .filter(Boolean);

                if (latinParts.length > 0) {
                    let base = latinParts[0]
                        .replace(/\(.*?\)/g, '')
                        .trim()
                        .toLowerCase();

                    if (!base && codeParts[0]) {
                        base = codeParts[0].toLowerCase();
                    }

                    const totalMods = Math.max(latinParts.length - 1, codeParts.length - 1);
                    for (let i = 1; i <= totalMods; i++) {
                        const modLatin = (latinParts[i] || '').toLowerCase();
                        const modCode = (codeParts[i] || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();
                        const combinedMod = `${modLatin} ${modCode}`;

                        if (combinedMod.includes('panghulu') || /^i\b/.test(modLatin)) {
                            base = base.replace(/a$/, 'i');
                        } else if (combinedMod.includes('panyuku') || /^u\b/.test(modLatin)) {
                            base = base.replace(/a$/, 'u');
                        } else if (combinedMod.includes('panolong') || /^o\b/.test(modLatin)) {
                            base = base.replace(/a$/, 'o');
                        } else if (combinedMod.includes('paneuleung') || /\beu\b/.test(modLatin)) {
                            base = base.replace(/a$/, 'eu');
                        } else if (combinedMod.includes('paneleng') || combinedMod.includes('panéléng') || modLatin.includes('é') || modLatin.includes('taling')) {
                            base = base.replace(/a$/, 'é');
                        } else if (combinedMod.includes('pamepet') || modLatin.includes('pepet') || /^e\b/.test(modLatin)) {
                            base = base.replace(/a$/, 'e');
                        } else if (combinedMod.includes('pamaeh') || combinedMod.includes('pamaéh') || combinedMod.includes('paten') || combinedMod.includes('matikan')) {
                            base = base.replace(/a$/, '');
                        } else if (combinedMod.includes('panyecek')) {
                            base += 'ng';
                        } else if (combinedMod.includes('panglayar')) {
                            base += 'r';
                        } else if (combinedMod.includes('pangwisad')) {
                            base += 'h';
                        } else if (combinedMod.includes('pamingkal')) {
                            base = base.replace(/([a-z]+?)([aiueoé]+)$/, '$1y$2');
                        } else if (combinedMod.includes('panyakra')) {
                            base = base.replace(/([a-z]+?)([aiueoé]+)$/, '$1r$2');
                        } else if (combinedMod.includes('panyiku')) {
                            base = base.replace(/([a-z]+?)([aiueoé]+)$/, '$1l$2');
                        }
                    }

                    rawSyllable = base;
                }
            }

            if (!rawSyllable) {
                rawSyllable = String(fallbackLatin || '')
                    .replace(/^UID_/i, '')
                    .replace(/\(.*?\)/g, '')
                    .trim()
                    .toLowerCase();
            }

            let fileKey = rawSyllable;
            const deadConsonants = ['k', 'g', 'ng', 'c', 'j', 'ny', 't', 'd', 'n', 'p', 'b', 'm', 'y', 'r', 'l', 'w', 's', 'h'];

            if (deadConsonants.includes(rawSyllable)) {
                fileKey = `${rawSyllable}_mati`;
            } else if (rawSyllable === 'e') {
                fileKey = 'e_pepet';
            } else if (rawSyllable === 'é') {
                fileKey = 'e_taling';
            } else if (/^[a-z]+é$/.test(rawSyllable)) {
                fileKey = rawSyllable.replace(/é$/, 'e_taling');
            } else if (/^[a-z]+e$/.test(rawSyllable)) {
                fileKey = rawSyllable.replace(/e$/, 'e_pepet');
            }

            fileKey = fileKey.replace(/[^a-z0-9_]/g, '');

            return {
                fileKey,
                fallbackTts: toAntiSpellTtsText(rawSyllable),
            };
        }

        function resolveSyllableAudioMeta(res, tappedCode) {
            const slots = res.session?.slots_status || [];
            const slotIdx = typeof res.active_slot_index === 'number' ? res.active_slot_index : null;
            const slot = slotIdx !== null ? slots[slotIdx] : null;
            return computeSlotSyllableMeta(slot, res.card?.latin || tappedCode);
        }

        function toAntiSpellTtsText(syllable) {
            let s = String(syllable || '').trim().toLowerCase();
            if (!s) return '';

            const deadMap = {
                'k': 'ek', 'g': 'eg', 'ng': 'eng',
                'c': 'ec', 'j': 'ej', 'ny': 'eny',
                't': 'et', 'd': 'ed', 'n': 'en',
                'p': 'ep', 'b': 'eb', 'm': 'em',
                'y': 'ey', 'r': 'er', 'l': 'el',
                'w': 'ew', 's': 'es', 'h': 'eh',
            };
            if (deadMap[s]) return deadMap[s];

            if (s === 'a') return 'aa';
            if (s === 'i') return 'ii';
            if (s === 'u') return 'uu';
            if (s === 'o') return 'oo';
            if (s === 'e' || s === 'eu') return 'eu';
            if (s === 'é') return "e'e";

            const talingMatch = s.match(/^([bcdfghjklmnpqrstvwxyz]+)é$/);
            if (talingMatch) return `${talingMatch[1]}é'${talingMatch[1]}é`;

            const pepetMatch = s.match(/^([bcdfghjklmnpqrstvwxyz]+)e$/);
            if (pepetMatch) return `${pepetMatch[1]}eu`;

            const openVowelMatch = s.match(/^([bcdfghjklmnpqrstvwxyz]+)([aiuo])$/);
            if (openVowelMatch) return `${openVowelMatch[1]}${openVowelMatch[2]}${openVowelMatch[2]}`;

            return s;
        }

        async function findAvailableSyllableUrl(fileKey) {
            if (!fileKey) return null;
            const extensions = ['webm', 'mp3', 'wav', 'ogg'];
            for (const ext of extensions) {
                const candidateUrl = `/audio/syllables/${fileKey}.${ext}`;
                try {
                    const check = await fetch(candidateUrl, { method: 'HEAD' });
                    if (check.ok) return candidateUrl;
                } catch (_) {}
            }
            return null;
        }

        async function playSyllableRecordingOrTts(fileKey, fallbackTts) {
            const url = await findAvailableSyllableUrl(fileKey);
            if (url) {
                const player = document.getElementById('kiosk-audio-player');
                player.pause();
                player.currentTime = 0;
                player.src = url;
                player.play().catch(() => {});
                return;
            }
            if (fallbackTts) {
                speakTextFallback(fallbackTts);
            }
        }

        async function playCompletedWordPronunciation(session) {
            if (!session || session.mode === 'ujian') return;
            const q = session?.current_question;
            if (!q) return;

            const rawWord = String(q.latin_text || q.title || '').trim().toLowerCase();
            const player = document.getElementById('kiosk-audio-player');

            const qExtensions = ['webm', 'mp3', 'wav', 'ogg'];
            for (const ext of qExtensions) {
                const candidateUrl = `/audio/questions/question_${q.id}.${ext}`;
                try {
                    const check = await fetch(candidateUrl, { method: 'HEAD' });
                    if (check.ok) {
                        player.pause();
                        player.currentTime = 0;
                        player.src = `${candidateUrl}?v=${Date.now()}`;
                        await player.play();
                        return;
                    }
                } catch (_) {}
            }

            if (q.audio_path) {
                const src = q.audio_path.startsWith('http') || q.audio_path.startsWith('/')
                    ? q.audio_path
                    : `/storage/${q.audio_path}`;
                try {
                    player.pause();
                    player.currentTime = 0;
                    player.src = src;
                    await player.play();
                    return;
                } catch (_) {}
            }

            const slots = session?.slots_status || [];
            const syllableUrls = [];
            for (const slot of slots) {
                const meta = computeSlotSyllableMeta(slot, '');
                const url = await findAvailableSyllableUrl(meta.fileKey);
                if (url) syllableUrls.push(url);
            }

            if (syllableUrls.length > 0 && syllableUrls.length === slots.length) {
                for (const url of syllableUrls) {
                    await new Promise((resolve) => {
                        player.onended = resolve;
                        player.onerror = resolve;
                        player.src = url;
                        player.play().catch(resolve);
                    });
                }
                return;
            }

            if (rawWord) {
                speakTextFallback(rawWord);
            }
        }

        async function simulateCardTap(cardCode, deviceId = 'KIOSK-SIMULATOR') {
            if (!cardCode) return;
            try {
                const res = await apiCall('/api/device/scan', 'POST', {
                    card_code: cardCode,
                    device_id: deviceId,
                });

                const isExam = (res.mode === 'ujian') || (currentSessionData?.mode === 'ujian');

                if (!isExam) {
                    const audioMeta = resolveSyllableAudioMeta(res, cardCode);
                    playSyllableRecordingOrTts(audioMeta.fileKey, audioMeta.fallbackTts);
                }

                if (res.status === 'no_active_session') {
                    const preview = document.getElementById('standby-card-preview');
                    document.getElementById('standby-card-label').textContent = res.card?.label || cardCode;
                    document.getElementById('standby-card-latin').textContent = `${res.card?.latin || ''} (${cardCode})`;
                    preview.classList.remove('hidden');
                    return;
                }

                if (res.status === 'wrong') {
                    if (res.session) {
                        currentSessionData = res.session;
                    }
                    showFeedbackBanner(res.message || 'Belum tepat, coba lagi!', 'wrong', res.active_slot_index);
                    return;
                }

                if (res.session) {
                    applySessionState({ has_active_session: true, session: res.session });
                }

                if (isExam) return;

                if (res.status === 'needs_rarangken') {
                    showFeedbackBanner(res.message || 'Silakan masukkan rarangkén.', 'needs_rarangken');
                } else if (res.status === 'correct') {
                    showFeedbackBanner(res.message || 'Benar!', 'correct');
                } else if (res.status === 'recorded') {
                    showFeedbackBanner(res.message || 'Jawaban direkam.', 'recorded');
                } else {
                    showFeedbackBanner(res.message || 'Kartu terbaca.', 'info');
                }
            } catch (err) {
                showFeedbackBanner(err.message, 'wrong');
            }
        }

        function submitManualCardCode(e) {
            e.preventDefault();
            const input = document.getElementById('manual-card-code');
            const code = input.value.trim();
            if (!code) return;
            input.value = '';
            simulateCardTap(code);
        }

        function handleNextOrFinishClick() {
            if (!currentSessionData) return;

            if (currentSessionData.is_last_question && currentSessionData.mode === 'ujian') {
                document.getElementById('exam-confirm-modal').classList.remove('hidden');
                return;
            }

            navigateFromKiosk('next');
        }

        function closeExamConfirmModal() {
            document.getElementById('exam-confirm-modal').classList.add('hidden');
        }

        async function confirmFinishExam() {
            closeExamConfirmModal();
            clearTimeout(autoAdvanceTimer);
            try {
                const data = await apiCall('/api/session/finish', 'POST', { ended_by: 'kiosk' });
                applySessionState(data);
            } catch (err) {
                showFeedbackBanner(err.message, 'wrong');
            }
        }

        async function navigateFromKiosk(direction) {
            try {
                clearTimeout(autoAdvanceTimer);
                errorSlotIndex = null;
                document.getElementById('kiosk-feedback-banner').classList.add('hidden');
                document.getElementById('kiosk-completed-word-showcase').classList.add('hidden');
                const data = await apiCall('/api/session/navigate', 'POST', { direction });
                applySessionState(data);
            } catch (err) {
                showFeedbackBanner(err.message, 'wrong');
            }
        }

        async function resetBoardFromKiosk() {
            try {
                clearTimeout(autoAdvanceTimer);
                if (currentSessionData) {
                    const qKey = `${currentSessionData.id}_${currentSessionData.current_question_index}`;
                    autoAdvancedQuestions.delete(qKey);
                }
                errorSlotIndex = null;
                document.getElementById('kiosk-feedback-banner').classList.add('hidden');
                document.getElementById('kiosk-completed-word-showcase').classList.add('hidden');
                const data = await apiCall('/api/session/reset-board', 'POST');
                if (currentSessionData?.mode !== 'ujian') {
                    showFeedbackBanner('Susunan kartu di-reset.', 'info');
                }
                applySessionState(data);
            } catch (err) {
                showFeedbackBanner(err.message, 'wrong');
            }
        }

        function showFinishedScreen(summary) {
            document.getElementById('kiosk-standby').classList.add('hidden');
            document.getElementById('kiosk-active').classList.add('hidden');
            document.getElementById('kiosk-finished').classList.remove('hidden');

            document.getElementById('fin-subtitle').textContent =
                `Sesi ${summary.mode.toUpperCase()} • ${summary.class_name || 'Kelas'}${summary.student_name ? ' (' + summary.student_name + ')' : ''}`;
            document.getElementById('fin-accuracy').textContent = `${summary.accuracy_percent ?? 0}%`;
            document.getElementById('fin-benar').textContent = String(summary.jumlah_benar ?? 0);
            document.getElementById('fin-percobaan').textContent = String(summary.total_percobaan ?? 0);
        }

        function returnToStandby() {
            isFinishedScreenOpen = false;
            document.getElementById('kiosk-finished').classList.add('hidden');
            document.getElementById('kiosk-standby').classList.remove('hidden');
        }

        function speakTextFallback(text) {
            if (!('speechSynthesis' in window) || !text) return;
            window.speechSynthesis.cancel();
            const utter = new SpeechSynthesisUtterance(text);
            utter.lang = 'id-ID';
            utter.rate = 0.88;
            window.speechSynthesis.speak(utter);
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // ==========================================
        // INTEGRASI HARDWARE ESP32 RFID (WEB SERIAL)
        // ==========================================
        let usbRfidPort = null;
        let usbRfidReading = false;
        let lastScannedUid = '';
        let lastScannedAt = 0;

        async function connectUsbRfidReader() {
            if (!('serial' in navigator)) {
                alert('Browser ini tidak mendukung koneksi USB Serial. Silakan buka menggunakan Google Chrome atau Microsoft Edge.');
                return;
            }

            const btn = document.getElementById('btn-connect-usb-rfid');
            const dot = document.getElementById('usb-rfid-dot');
            const label = document.getElementById('usb-rfid-label');

            try {
                usbRfidPort = await navigator.serial.requestPort();
                await usbRfidPort.open({ baudRate: 115200 });

                dot.className = 'h-2 w-2 rounded-full bg-emerald-400 animate-pulse';
                label.textContent = 'RFID Terhubung';
                btn.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-emerald-500/25 border border-emerald-400 text-xs font-bold text-emerald-200 transition';

                readUsbRfidLoop();
            } catch (err) {
                console.error('Gagal menghubungkan USB RFID:', err);
                if (err.name !== 'NotFoundError') {
                    alert('Gagal membuka port ESP32. Pastikan Serial Monitor di Arduino IDE sudah ditutup.');
                }
            }
        }

        async function readUsbRfidLoop() {
            if (!usbRfidPort || usbRfidReading) return;
            usbRfidReading = true;

            const decoder = new TextDecoderStream();
            usbRfidPort.readable.pipeTo(decoder.writable);
            const reader = decoder.readable.getReader();

            let buffer = '';
            try {
                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    buffer += value;

                    const lines = buffer.split('\n');
                    buffer = lines.pop();

                    for (const line of lines) {
                        const cleanCode = line.trim().toUpperCase();
                        if (!cleanCode) continue;

                        // Hanya terima format UID hex murni (8-14 karakter 0-9 A-F) agar log boot ESP32 diabaikan
                        if (!/^[0-9A-F]{8,14}$/.test(cleanCode)) {
                            console.log('[ESP32 Log Diabaikan]:', cleanCode);
                            continue;
                        }

                        const now = Date.now();
                        if (cleanCode === lastScannedUid && (now - lastScannedAt) < 1200) {
                            continue;
                        }
                        lastScannedUid = cleanCode;
                        lastScannedAt = now;

                        console.log('[ESP32 RFID] Kartu terbaca:', cleanCode);
                        await simulateCardTap(cleanCode, 'ESP32-USB-READER');
                    }
                }
            } catch (err) {
                console.error('Koneksi USB RFID terputus:', err);
                document.getElementById('usb-rfid-dot').className = 'h-2 w-2 rounded-full bg-rose-500';
                document.getElementById('usb-rfid-label').textContent = 'RFID Terputus';
            } finally {
                usbRfidReading = false;
            }
        }
    </script>
</body>
</html>