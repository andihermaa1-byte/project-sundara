@extends('layouts.app')

@section('title', 'Bank Soal')

@section('content')
<div class="max-w-[1380px] mx-auto">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Bank Soal</h1>
            <p class="text-xs text-slate-500 mt-1">Manajemen target kata, urutan kartu RFID, dan rekaman suara pelafalan kata Aksara Sunda.</p>
        </div>
        <button onclick="openQuestionModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Tambah Soal
        </button>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div id="category-chips" class="flex flex-wrap items-center gap-2">
            <!-- Rendered by JS -->
        </div>
        <div class="relative w-full md:w-80">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </span>
            <input type="text" id="search-question" oninput="loadQuestions()" placeholder="Cari kata target..."
                class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50 focus:bg-white focus:outline-none focus:border-[#182B49] transition">
        </div>
    </div>

    <!-- Toolbar Opsi Pilih & Hapus Massal -->
    <div id="bulk-action-bar" class="hidden bg-indigo-50/80 border border-indigo-200/80 rounded-2xl px-5 py-3 mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-[#182B49] text-white text-xs font-bold">
                <span id="selected-count">0</span> dipilih
            </span>
            <span class="text-xs text-slate-600">Pilih opsi tindakan untuk soal yang dicentang:</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="selectAllQuestions()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 transition cursor-pointer">
                Pilih Semua
            </button>
            <button type="button" onclick="clearSelectedQuestions()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-600 transition cursor-pointer">
                Batal Pilih
            </button>
            <button type="button" onclick="bulkDeleteQuestions()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Hapus Terpilih
            </button>
        </div>
    </div>

    <!-- Tabel Daftar Soal -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">
                        <th class="py-3.5 pl-5 pr-2 w-10">
                            <input type="checkbox" id="select-all-questions" onchange="toggleSelectAll(this.checked)" title="Pilih Semua Soal"
                                class="w-4 h-4 rounded border-slate-300 text-[#182B49] focus:ring-[#182B49] cursor-pointer">
                        </th>
                        <th class="py-3.5 px-4 w-36">Kata Target</th>
                        <th class="py-3.5 px-4 w-32">Aksara (Padu)</th>
                        <th class="py-3.5 px-4">Urutan Kartu</th>
                        <th class="py-3.5 px-4 w-36">Suara Kata</th>
                        <th class="py-3.5 px-4 w-36">Level</th>
                        <th class="py-3.5 pl-4 pr-5 text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody id="questions-tbody" class="divide-y divide-slate-100 text-xs">
                    <tr><td colspan="7" class="py-12 text-center text-slate-400">Memuat data soal...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3.5 bg-slate-50/50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
            <span id="showing-count">Menampilkan 0 soal</span>
        </div>
    </div>
</div>

<!-- Modal Form Tambah/Ubah Soal -->
<div id="question-modal" class="fixed inset-0 hidden items-center justify-center bg-slate-900/40 backdrop-blur-xs z-50 p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl p-6 sm:p-8 w-full max-w-2xl shadow-2xl border border-slate-200 my-8">
        <div class="flex items-center justify-between mb-1">
            <span class="text-[11px] font-semibold text-slate-400 tracking-wide uppercase">Bank Soal > <span id="breadcrumb-action" class="text-slate-700">Tambah Soal</span></span>
            <button type="button" onclick="closeQuestionModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition cursor-pointer">✕</button>
        </div>
        <p class="text-[10px] font-bold text-indigo-600 tracking-wider uppercase mb-1">Asesmen Ortografi • Penetapan Target Fisik Kartu</p>
        <h2 id="modal-title" class="text-xl font-bold text-slate-900 mb-1">Tambah Soal</h2>
        <p class="text-xs text-slate-500 mb-5">Konfigurasi kata target, urutan fisik kartu RFID, dan rekaman pelafalan kata.</p>

        <div id="question-error" class="hidden p-3 mb-4 bg-red-50 border border-red-200 text-red-600 text-xs rounded-xl"></div>

        <form id="form-question" class="space-y-4">
            <input type="hidden" id="question-id">

            <div>
                <label class="block text-xs font-bold text-slate-800 mb-1.5">Level Soal <span class="text-red-500">*</span></label>
                <select id="q-category" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-[#182B49] font-medium text-slate-800 shadow-2xs" required></select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-800 mb-1.5">Kata / Kartu Target (Latin) <span class="text-red-500">*</span></label>
                <input type="text" id="q-word" placeholder="Masukkan kata target, misal: PANGALENGAN" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono uppercase bg-slate-50/50 focus:bg-white focus:outline-none focus:border-[#182B49]" required>
            </div>

            <!-- Studio Mini Rekam Suara Pelafalan Kata Utuh -->
            <div class="p-4 rounded-2xl border border-indigo-200/80 bg-indigo-50/40 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold text-slate-900 block">🎙 Rekaman Pelafalan Kata (Otomatis Diputar Saat Jawaban Benar)</span>
                        <span class="text-[11px] text-slate-500">Ucapkan kata target dengan jelas (misal: “Pangaléngan”) agar siswa mendengar cara membacanya.</span>
                    </div>
                    <span id="modal-audio-badge" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">Belum direkam</span>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button type="button" id="btn-modal-play-audio" onclick="playModalQuestionAudio()" class="hidden px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">
                        ▶ Putar Rekaman
                    </button>
                    <button type="button" id="btn-modal-rec-audio" onclick="toggleModalQuestionRecording()" class="px-4 py-2 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-semibold cursor-pointer">
                        🎙 Rekam Pelafalan Kata
                    </button>
                    <button type="button" id="btn-modal-del-audio" onclick="deleteModalQuestionAudio()" class="hidden px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-xs font-semibold text-red-600 cursor-pointer">
                        Hapus Rekaman
                    </button>
                </div>
                <p id="modal-audio-status" class="hidden text-[11px] font-semibold text-emerald-700"></p>
            </div>

            <!-- Urutan Kartu dengan Dropdown Master RFID -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <label class="text-xs font-bold text-slate-800">Urutan Kartu RFID</label>
                        <p class="text-[11px] text-slate-400">Pilih huruf/kartu secara bertahap; slot yang sudah dipilih akan berwarna agar mudah dibedakan.</p>
                    </div>
                    <span id="card-count-badge" class="text-[11px] bg-slate-100 text-slate-700 px-3 py-1 rounded-full font-bold">0 Kartu Ditentukan</span>
                </div>
                <div id="cards-container" class="space-y-2.5 mb-3 max-h-48 overflow-y-auto pr-1"></div>
                <button type="button" onclick="addCardSlot()" class="w-full py-2.5 rounded-xl border border-dashed border-indigo-300 bg-indigo-50/50 hover:bg-indigo-50 text-indigo-700 text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <span>+ Tambah Kartu</span>
                </button>
            </div>

            <!-- Pratinjau Urutan Kartu & Hasil Padu -->
            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Hasil Aksara Padu (Pratinjau)</span>
                    <span id="modal-preview-padu" class="text-base font-bold text-indigo-900 font-sundanese bg-white px-3 py-1 rounded-xl border border-indigo-100 shadow-2xs">—</span>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kombinasi Urutan Kartu</span>
                        <span class="text-[10px] text-slate-400">Kiri → Kanan</span>
                    </div>
                    <div id="preview-container" class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-slate-400 italic">Belum ada kartu ditentukan.</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeQuestionModal()" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-semibold shadow-sm transition cursor-pointer">Simpan Soal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Rekam Cepat dari Tabel Bank Soal -->
<div id="quick-q-record-modal" class="fixed inset-0 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs z-50 p-4">
    <div class="bg-white rounded-3xl p-6 sm:p-7 w-full max-w-md shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 id="quick-q-title" class="text-base font-bold text-slate-900">Rekam Suara Kata</h3>
                <p id="quick-q-subtitle" class="text-xs text-slate-500">Klik tombol mikrofon lalu ucapkan kata target.</p>
            </div>
            <button type="button" onclick="closeQuickQuestionRecord()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 cursor-pointer">✕</button>
        </div>

        <div id="quick-q-status" class="hidden p-3 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"></div>

        <div class="flex flex-wrap items-center justify-center gap-3 py-3">
            <button type="button" id="btn-quick-play" onclick="playQuickQuestionAudio()" class="hidden px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800 cursor-pointer">
                ▶ Putar Suara
            </button>
            <button type="button" id="btn-quick-rec" onclick="toggleQuickQuestionRecording()" class="px-5 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-bold cursor-pointer">
                🎙 Mulai Rekam
            </button>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-slate-100">
            <button type="button" id="btn-quick-del" onclick="deleteQuickQuestionAudio()" class="hidden text-xs font-semibold text-red-600 hover:underline cursor-pointer">
                Hapus rekaman
            </button>
            <button type="button" onclick="closeQuickQuestionRecord()" class="ml-auto px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                Selesai
            </button>
        </div>
    </div>
</div>

<audio id="bank-soal-audio-player" class="hidden"></audio>
@endsection

@push('scripts')
<script>
    const token = localStorage.getItem('sso_token') || localStorage.getItem('token');
    let categoriesData = [];
    let rfidCardsMaster = [];
    let activeCategoryId = '';
    let allQuestions = [];
    let selectedQuestionIds = new Set();

    let qMediaRecorder = null;
    let qRecordedChunks = [];
    let qIsRecording = false;
    let pendingModalAudioBlob = null;
    let currentModalAudioUrl = null;
    let quickRecordQuestionId = null;

    async function initPage() {
        await loadMasterCards();
        await classManager();
    }

    async function loadMasterCards() {
        try {
            const res = await fetch('/api/rfid-cards', {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            });
            const json = await res.json();
            rfidCardsMaster = json.data || [];
        } catch (e) {
            console.error('Gagal memuat master kartu RFID:', e);
        }
    }

    async function classManager() {
        try {
            const resCat = await fetch('/api/categories', {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            });
            const jsonCat = await resCat.json();
            categoriesData = jsonCat.data.categories || [];

            const chipsContainer = document.getElementById('category-chips');
            const totalQ = jsonCat.data.total_questions || 0;

            if (chipsContainer) {
                chipsContainer.innerHTML = `
                    <button onclick="filterCategory('')" class="cat-chip px-4 py-2 rounded-xl ${activeCategoryId === '' ? 'bg-[#182B49] text-white shadow-sm' : 'bg-slate-100/80 hover:bg-slate-200/70 text-slate-700'} text-xs font-semibold transition cursor-pointer flex items-center gap-1.5">
                        <span>Semua</span>
                        <span class="px-1.5 py-0.5 rounded-md ${activeCategoryId === '' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'} text-[10px]">${totalQ}</span>
                    </button>
                `;
                categoriesData.forEach(cat => {
                    const isActive = activeCategoryId === cat.id;
                    chipsContainer.innerHTML += `
                        <button onclick="filterCategory(${cat.id})" class="cat-chip px-4 py-2 rounded-xl ${isActive ? 'bg-[#182B49] text-white shadow-sm' : 'bg-slate-100/80 hover:bg-slate-200/70 text-slate-700'} text-xs font-semibold transition cursor-pointer flex items-center gap-1.5">
                            <span>${cat.name}</span>
                            <span class="px-1.5 py-0.5 rounded-md ${isActive ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'} text-[10px]">${cat.questions_count}</span>
                        </button>
                    `;

                    const selectModal = document.getElementById('q-category');
                    if (selectModal && !selectModal.querySelector(`option[value="${cat.id}"]`)) {
                        selectModal.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
                    }
                });
            }

            loadQuestions();
        } catch (e) {
            console.error('Gagal memuat kategori:', e);
        }
    }

    function generatePaduText(sequence) {
        if (!sequence || sequence.length === 0) return '—';
        let result = '';
        sequence.forEach(cardUid => {
            if (!cardUid) return;
            const cardObj = rfidCardsMaster.find(c => c.uid === cardUid);
            if (cardObj) {
                result += cardObj.char_sundanese;
            }
        });
        return result || '—';
    }

    function syncSelectionUI() {
        const bar = document.getElementById('bulk-action-bar');
        const countEl = document.getElementById('selected-count');
        const selectAllCb = document.getElementById('select-all-questions');
        const rowCbs = document.querySelectorAll('.question-checkbox');

        const count = selectedQuestionIds.size;
        if (countEl) countEl.innerText = count;
        if (bar) {
            if (count > 0) {
                bar.classList.remove('hidden');
            } else {
                bar.classList.add('hidden');
            }
        }

        if (selectAllCb) {
            if (rowCbs.length > 0 && selectedQuestionIds.size === rowCbs.length) {
                selectAllCb.checked = true;
                selectAllCb.indeterminate = false;
            } else if (selectedQuestionIds.size > 0) {
                selectAllCb.checked = false;
                selectAllCb.indeterminate = true;
            } else {
                selectAllCb.checked = false;
                selectAllCb.indeterminate = false;
            }
        }
    }

    function toggleQuestionSelect(id, isChecked) {
        if (isChecked) {
            selectedQuestionIds.add(id);
        } else {
            selectedQuestionIds.delete(id);
        }
        syncSelectionUI();
    }

    function toggleSelectAll(isChecked) {
        selectedQuestionIds.clear();
        if (isChecked) {
            allQuestions.forEach(q => selectedQuestionIds.add(q.id));
        }
        document.querySelectorAll('.question-checkbox').forEach(cb => {
            cb.checked = isChecked;
        });
        syncSelectionUI();
    }

    function selectAllQuestions() {
        const selectAllCb = document.getElementById('select-all-questions');
        if (selectAllCb) selectAllCb.checked = true;
        toggleSelectAll(true);
    }

    function clearSelectedQuestions() {
        const selectAllCb = document.getElementById('select-all-questions');
        if (selectAllCb) selectAllCb.checked = false;
        toggleSelectAll(false);
    }

    async function loadQuestions() {
        const searchInput = document.getElementById('search-question');
        const search = searchInput ? searchInput.value : '';
        const params = new URLSearchParams();
        if (activeCategoryId !== '') params.append('category_id', activeCategoryId);
        if (search) params.append('search', search);

        try {
            const res = await fetch(`/api/questions?${params.toString()}`, {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            });
            const json = await res.json();
            allQuestions = json.data || [];

            const currentIds = new Set(allQuestions.map(q => q.id));
            selectedQuestionIds = new Set([...selectedQuestionIds].filter(id => currentIds.has(id)));

            const tbody = document.getElementById('questions-tbody');
            const showingCount = document.getElementById('showing-count');
            if (showingCount) showingCount.innerText = `Menampilkan ${allQuestions.length} soal`;
            if (!tbody) return;

            if (allQuestions.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="py-12 text-center text-slate-400">Tidak ada soal ditemukan.</td></tr>`;
                syncSelectionUI();
                return;
            }

            tbody.innerHTML = allQuestions.map(q => {
                const catName = q.category?.name || 'Umum';
                const sequence = q.rfid_sequence || [];
                const paduText = q.sundanese_text || generatePaduText(sequence);
                const isChecked = selectedQuestionIds.has(q.id) ? 'checked' : '';

                let cardsHtml = sequence.map((cardUid, idx) => {
                    const cardObj = rfidCardsMaster.find(c => c.uid === cardUid) || { name: cardUid, char_sundanese: 'ᮊ', type: 'ngalagena' };
                    return `
                        <div class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 shadow-2xs shrink-0">
                            <div class="w-6 h-6 rounded-lg bg-indigo-50 flex items-center justify-center font-bold text-xs text-indigo-700 font-sundanese">${cardObj.char_sundanese}</div>
                            <div class="text-[11px] leading-tight pr-0.5 whitespace-nowrap">
                                <p class="font-bold text-slate-800">${cardObj.name}</p>
                                <p class="text-[9px] text-slate-400 uppercase font-semibold">${cardObj.type}</p>
                            </div>
                        </div>
                        ${idx < sequence.length - 1 ? '<span class="text-slate-300 font-bold">+</span>' : ''}
                    `;
                }).join('');

                const audioCellHtml = `
                    <div class="inline-flex items-center gap-1.5 whitespace-nowrap">
                        ${q.has_audio ? `
                            <button type="button" onclick="playAudioUrl('${q.audio_url}')" title="Putar Suara Kata"
                                    class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0 cursor-pointer">
                                ▶
                            </button>
                        ` : ''}
                        <button type="button" onclick="openQuickQuestionRecord(${q.id})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-[11px] font-semibold whitespace-nowrap transition cursor-pointer ${q.has_audio ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100/70' : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200/70'}">
                            <span>🎙</span>
                            <span>${q.has_audio ? 'Tersimpan' : 'Rekam'}</span>
                        </button>
                    </div>
                `;

                return `
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 pl-5 pr-2 align-middle">
                            <input type="checkbox" value="${q.id}" ${isChecked} onchange="toggleQuestionSelect(${q.id}, this.checked)"
                                class="question-checkbox w-4 h-4 rounded border-slate-300 text-[#182B49] focus:ring-[#182B49] cursor-pointer">
                        </td>
                        <td class="py-3.5 px-4 align-middle whitespace-nowrap">
                            <p class="font-bold text-slate-900 text-sm leading-tight">${q.word_target}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">/${q.word_target.toLowerCase()}/</p>
                        </td>
                        <td class="py-3.5 px-4 align-middle whitespace-nowrap">
                            <div class="inline-flex items-center justify-center min-w-[44px] px-3 py-1.5 rounded-xl bg-indigo-50/70 border border-indigo-100 text-base font-bold text-indigo-900 font-sundanese tracking-wider shadow-2xs">
                                ${paduText}
                            </div>
                        </td>
                        <td class="py-3.5 px-4 align-middle">
                            <div class="flex flex-wrap items-center gap-1.5">${cardsHtml || '<span class="text-slate-400 italic">Tanpa kartu</span>'}</div>
                        </td>
                        <td class="py-3.5 px-4 align-middle whitespace-nowrap">${audioCellHtml}</td>
                        <td class="py-3.5 px-4 align-middle whitespace-nowrap">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">${catName}</span>
                        </td>
                        <td class="py-3.5 pl-4 pr-5 align-middle text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-3">
                                <button onclick="editQuestion(${q.id})" class="text-xs font-semibold text-slate-700 hover:text-[#182B49] cursor-pointer">Ubah</button>
                                <button onclick="deleteQuestion(${q.id}, '${q.word_target}')" class="text-xs font-semibold text-red-600 hover:text-red-700 cursor-pointer">Hapus</button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            syncSelectionUI();
        } catch (e) {
            console.error('Gagal memuat soal:', e);
        }
    }

    function filterCategory(catId) {
        activeCategoryId = catId;
        classManager();
    }

    let currentCards = [];

    function openQuestionModal(question = null) {
        stopAnyRecording();
        pendingModalAudioBlob = null;
        currentModalAudioUrl = question?.audio_url || null;

        document.getElementById('question-error').classList.add('hidden');
        document.getElementById('modal-title').innerText = question ? 'Ubah Soal' : 'Tambah Soal';
        document.getElementById('breadcrumb-action').innerText = question ? 'Ubah Soal' : 'Tambah Soal';
        document.getElementById('question-id').value = question ? question.id : '';
        document.getElementById('q-category').value = question ? question.category_id : (categoriesData[0]?.id || '');
        document.getElementById('q-word').value = question ? question.word_target : '';

        // Mulai dengan slot kosong saat tambah soal baru agar tidak otomatis terisi
        currentCards = question ? [...(question.rfid_sequence || [])] : [''];
        renderCardSlots();
        updatePreview();
        syncModalAudioUI(Boolean(question?.has_audio));

        const modal = document.getElementById('question-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function editQuestion(id) {
        const q = allQuestions.find(item => item.id === id);
        if (q) openQuestionModal(q);
    }

    function closeQuestionModal() {
        stopAnyRecording();
        document.getElementById('question-modal').classList.add('hidden');
        document.getElementById('question-modal').classList.remove('flex');
    }

    function syncModalAudioUI(hasAudio) {
        const badge = document.getElementById('modal-audio-badge');
        const playBtn = document.getElementById('btn-modal-play-audio');
        const delBtn = document.getElementById('btn-modal-del-audio');
        const recBtn = document.getElementById('btn-modal-rec-audio');
        const statusEl = document.getElementById('modal-audio-status');

        statusEl.classList.add('hidden');
        recBtn.innerText = hasAudio ? '🎙 Rekam Ulang' : '🎙 Rekam Pelafalan Kata';
        recBtn.className = 'px-4 py-2 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-semibold cursor-pointer';

        if (hasAudio) {
            badge.innerText = 'Suara Tersimpan';
            badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700';
            playBtn.classList.remove('hidden');
            delBtn.classList.remove('hidden');
        } else {
            badge.innerText = 'Belum direkam';
            badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600';
            playBtn.classList.add('hidden');
            delBtn.classList.add('hidden');
        }
    }

    async function toggleModalQuestionRecording() {
        const recBtn = document.getElementById('btn-modal-rec-audio');
        const statusEl = document.getElementById('modal-audio-status');

        if (qIsRecording && qMediaRecorder) {
            qMediaRecorder.stop();
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            qRecordedChunks = [];
            qIsRecording = true;

            const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : 'audio/webm';
            qMediaRecorder = new MediaRecorder(stream, { mimeType });

            qMediaRecorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) qRecordedChunks.push(e.data);
            };

            qMediaRecorder.onstop = async () => {
                qIsRecording = false;
                stream.getTracks().forEach(t => t.stop());

                const blob = new Blob(qRecordedChunks, { type: 'audio/webm' });
                const existingId = document.getElementById('question-id').value;

                if (existingId) {
                    const uploadedUrl = await uploadQuestionAudioBlob(existingId, blob);
                    if (uploadedUrl) {
                        currentModalAudioUrl = uploadedUrl;
                        syncModalAudioUI(true);
                        statusEl.innerText = 'Rekaman suara kata berhasil disimpan!';
                        statusEl.classList.remove('hidden');
                        playAudioUrl(uploadedUrl);
                        loadQuestions();
                    }
                } else {
                    pendingModalAudioBlob = blob;
                    currentModalAudioUrl = URL.createObjectURL(blob);
                    syncModalAudioUI(true);
                    statusEl.innerText = 'Rekaman siap! Klik "Simpan Soal" untuk menyimpan soal beserta suaranya.';
                    statusEl.classList.remove('hidden');
                    playAudioUrl(currentModalAudioUrl);
                }
            };

            qMediaRecorder.start();
            recBtn.innerText = '⏹ Stop Rekaman';
            recBtn.className = 'px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold animate-pulse cursor-pointer';
            statusEl.innerText = 'Sedang merekam... Ucapkan kata target sekarang, lalu klik "Stop Rekaman".';
            statusEl.classList.remove('hidden');
        } catch (err) {
            qIsRecording = false;
            alert('Izin mikrofon ditolak atau perangkat mikrofon tidak ditemukan.');
        }
    }

    function playModalQuestionAudio() {
        if (currentModalAudioUrl) playAudioUrl(currentModalAudioUrl);
    }

    async function deleteModalQuestionAudio() {
        const existingId = document.getElementById('question-id').value;
        pendingModalAudioBlob = null;
        currentModalAudioUrl = null;

        if (existingId) {
            await fetch(`/api/questions/${existingId}/record-audio`, {
                method: 'DELETE',
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            });
            loadQuestions();
        }
        syncModalAudioUI(false);
    }

    function openQuickQuestionRecord(questionId) {
        stopAnyRecording();
        quickRecordQuestionId = questionId;
        const q = allQuestions.find(item => item.id === questionId);
        if (!q) return;

        document.getElementById('quick-q-title').innerText = `Rekam Suara Kata "${q.word_target}"`;
        document.getElementById('quick-q-subtitle').innerText = `Aksara: ${q.sundanese_text || generatePaduText(q.rfid_sequence || [])}`;
        document.getElementById('quick-q-status').classList.add('hidden');

        syncQuickRecordUI(q);

        const modal = document.getElementById('quick-q-record-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeQuickQuestionRecord() {
        stopAnyRecording();
        quickRecordQuestionId = null;
        document.getElementById('quick-q-record-modal').classList.add('hidden');
        document.getElementById('quick-q-record-modal').classList.remove('flex');
    }

    function syncQuickRecordUI(q) {
        const playBtn = document.getElementById('btn-quick-play');
        const delBtn = document.getElementById('btn-quick-del');
        const recBtn = document.getElementById('btn-quick-rec');

        recBtn.innerText = q?.has_audio ? '🎙 Rekam Ulang' : '🎙 Mulai Rekam';
        recBtn.className = 'px-5 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-bold cursor-pointer';

        if (q?.has_audio) {
            playBtn.classList.remove('hidden');
            delBtn.classList.remove('hidden');
        } else {
            playBtn.classList.add('hidden');
            delBtn.classList.add('hidden');
        }
    }

    function playQuickQuestionAudio() {
        const q = allQuestions.find(item => item.id === quickRecordQuestionId);
        if (q?.audio_url) playAudioUrl(q.audio_url);
    }

    async function toggleQuickQuestionRecording() {
        const recBtn = document.getElementById('btn-quick-rec');
        const statusEl = document.getElementById('quick-q-status');

        if (qIsRecording && qMediaRecorder) {
            qMediaRecorder.stop();
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            qRecordedChunks = [];
            qIsRecording = true;

            const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : 'audio/webm';
            qMediaRecorder = new MediaRecorder(stream, { mimeType });

            qMediaRecorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) qRecordedChunks.push(e.data);
            };

            qMediaRecorder.onstop = async () => {
                qIsRecording = false;
                stream.getTracks().forEach(t => t.stop());
                if (!quickRecordQuestionId) return;

                const blob = new Blob(qRecordedChunks, { type: 'audio/webm' });
                statusEl.innerText = 'Menyimpan rekaman...';
                statusEl.classList.remove('hidden');

                const uploadedUrl = await uploadQuestionAudioBlob(quickRecordQuestionId, blob);
                if (uploadedUrl) {
                    statusEl.innerText = 'Rekaman suara kata berhasil disimpan!';
                    playAudioUrl(uploadedUrl);
                    await loadQuestions();
                    const updatedQ = allQuestions.find(item => item.id === quickRecordQuestionId);
                    if (updatedQ) syncQuickRecordUI(updatedQ);
                }
            };

            qMediaRecorder.start();
            recBtn.innerText = '⏹ Stop & Simpan';
            recBtn.className = 'px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold animate-pulse cursor-pointer';
            statusEl.innerText = 'Sedang merekam... Ucapkan kata target sekarang.';
            statusEl.classList.remove('hidden');
        } catch (err) {
            qIsRecording = false;
            alert('Izin mikrofon ditolak atau tidak tersedia.');
        }
    }

    async function deleteQuickQuestionAudio() {
        if (!quickRecordQuestionId) return;
        await fetch(`/api/questions/${quickRecordQuestionId}/record-audio`, {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
        });
        await loadQuestions();
        const updatedQ = allQuestions.find(item => item.id === quickRecordQuestionId);
        if (updatedQ) syncQuickRecordUI(updatedQ);
        const statusEl = document.getElementById('quick-q-status');
        statusEl.innerText = 'Rekaman suara dihapus.';
        statusEl.classList.remove('hidden');
    }

    async function uploadQuestionAudioBlob(questionId, blob) {
        const formData = new FormData();
        formData.append('audio', blob, `question_${questionId}.webm`);

        const res = await fetch(`/api/questions/${questionId}/record-audio`, {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json',
            },
            body: formData,
        });

        const data = await res.json();
        return res.ok ? data.audio_url : null;
    }

    function stopAnyRecording() {
        if (qMediaRecorder && qMediaRecorder.state === 'recording') {
            qIsRecording = false;
            qMediaRecorder.stop();
        }
    }

    function playAudioUrl(url) {
        const player = document.getElementById('bank-soal-audio-player');
        player.src = url;
        player.play().catch(() => {});
    }

    function renderCardSlots() {
        const container = document.getElementById('cards-container');
        const filledCount = currentCards.filter(uid => Boolean(uid)).length;
        const badgeEl = document.getElementById('card-count-badge');
        if (badgeEl) {
            badgeEl.innerText = `${filledCount} Kartu Ditentukan`;
            badgeEl.className = filledCount > 0
                ? 'text-[11px] bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full font-bold transition'
                : 'text-[11px] bg-slate-100 text-slate-700 px-3 py-1 rounded-full font-bold transition';
        }

        if (container) {
            container.innerHTML = currentCards.map((selectedUid, index) => {
                const isSelected = Boolean(selectedUid);
                const selectedCard = isSelected ? rfidCardsMaster.find(c => c.uid === selectedUid) : null;

                let optionsHtml = `<option value="" ${!isSelected ? 'selected' : ''}>-- Pilih huruf / kartu --</option>` +
                    rfidCardsMaster.map(card => `
                        <option value="${card.uid}" ${card.uid === selectedUid ? 'selected' : ''}>
                            ${card.name} (${card.type}) — ${card.char_sundanese}
                        </option>
                    `).join('');

                const rowStyle = isSelected
                    ? 'bg-emerald-50/75 border-emerald-300 shadow-2xs'
                    : 'bg-slate-50 border-slate-200/80';

                const numBadgeStyle = isSelected
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-white text-slate-600 border-slate-200';

                const selectStyle = isSelected
                    ? 'border-emerald-300 bg-white text-slate-900 font-semibold'
                    : 'border-slate-200 bg-white text-slate-500 font-medium';

                return `
                    <div class="flex items-center gap-2 p-2.5 rounded-2xl border transition ${rowStyle}">
                        <div class="flex items-center justify-center w-7 h-7 rounded-xl border text-xs font-bold shrink-0 transition ${numBadgeStyle}">${index + 1}</div>
                        ${selectedCard ? `<span class="w-7 h-7 rounded-xl bg-emerald-100 text-emerald-900 font-sundanese font-bold text-sm flex items-center justify-center shrink-0">${selectedCard.char_sundanese}</span>` : ''}
                        <select onchange="updateCardValue(${index}, this.value)" class="flex-1 px-3.5 py-2 rounded-xl border text-xs focus:outline-none focus:border-[#182B49] cursor-pointer transition ${selectStyle}">
                            ${optionsHtml}
                        </select>
                        <button type="button" onclick="removeCardSlot(${index})" title="Hapus slot" class="p-2 text-slate-400 hover:text-red-600 transition cursor-pointer">✕</button>
                    </div>
                `;
            }).join('');
        }
    }

    function addCardSlot() {
        currentCards.push('');
        renderCardSlots();
        updatePreview();
    }

    function removeCardSlot(index) {
        currentCards.splice(index, 1);
        renderCardSlots();
        updatePreview();
    }

    function updateCardValue(index, val) {
        currentCards[index] = val;
        renderCardSlots();
        updatePreview();
    }

    function updatePreview() {
        const preview = document.getElementById('preview-container');
        const previewPadu = document.getElementById('modal-preview-padu');
        if (!preview) return;

        const filledCards = currentCards.filter(uid => Boolean(uid));
        const paduString = generatePaduText(filledCards);
        if (previewPadu) previewPadu.innerText = paduString;

        if (filledCards.length === 0) {
            preview.innerHTML = `<span class="text-slate-400 italic">Belum ada kartu ditentukan.</span>`;
            if (previewPadu) previewPadu.innerText = '—';
            return;
        }

        preview.innerHTML = filledCards.map((cardUid, idx) => {
            const cardObj = rfidCardsMaster.find(c => c.uid === cardUid) || { name: cardUid, char_sundanese: 'ᮊ', type: 'ngalagena' };
            const isRarangken = cardObj.type === 'rarangken';
            return `
                <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50/70 border border-emerald-200 shadow-2xs">
                    <span class="font-bold text-sm text-indigo-700 font-sundanese">${cardObj.char_sundanese}</span>
                    <div>
                        <p class="font-bold text-slate-900 text-xs">${cardObj.name}</p>
                        <p class="text-[10px] ${isRarangken ? 'text-amber-600' : 'text-rose-600'} font-semibold uppercase">${cardObj.type}</p>
                    </div>
                </div>
                ${idx < filledCards.length - 1 ? '<span class="text-slate-300 font-bold px-1">→</span>' : ''}
            `;
        }).join('');
    }

    document.addEventListener('DOMContentLoaded', initPage);

    document.getElementById('form-question')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('question-id').value;
        const url = id ? `/api/questions/${id}` : '/api/questions';
        const method = id ? 'PUT' : 'POST';
        const errBox = document.getElementById('question-error');
        if (errBox) errBox.classList.add('hidden');

        const hasEmptySlot = currentCards.some(uid => !uid);
        if (hasEmptySlot) {
            if (errBox) {
                errBox.innerText = 'Masih ada slot urutan kartu RFID yang belum dipilih. Silakan pilih huruf/kartu atau hapus slot kosong.';
                errBox.classList.remove('hidden');
            }
            return;
        }

        try {
            const res = await fetch(url, {
                method,
                headers: { 'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    category_id: document.getElementById('q-category').value,
                    word_target: document.getElementById('q-word').value,
                    sundanese_text: generatePaduText(currentCards),
                    rfid_sequence: currentCards,
                    difficulty: 1
                })
            });

            const data = await res.json();
            if (!res.ok) {
                if (errBox) {
                    errBox.innerText = data.message || 'Gagal menyimpan soal.';
                    errBox.classList.remove('hidden');
                }
                return;
            }

            const savedQuestionId = data.data?.id || id;
            if (pendingModalAudioBlob && savedQuestionId) {
                await uploadQuestionAudioBlob(savedQuestionId, pendingModalAudioBlob);
                pendingModalAudioBlob = null;
            }

            closeQuestionModal();
            loadQuestions();
        } catch (err) {
            if (errBox) {
                errBox.innerText = 'Terjadi kesalahan koneksi.';
                errBox.classList.remove('hidden');
            }
        }
    });

    async function deleteQuestion(id, word) {
        if (!confirm(`Hapus soal target "${word}"?`)) return;
        await fetch(`/api/questions/${id}`, {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
        });
        selectedQuestionIds.delete(id);
        loadQuestions();
    }

    async function bulkDeleteQuestions() {
        const ids = Array.from(selectedQuestionIds);
        if (ids.length === 0) return;

        if (!confirm(`Hapus ${ids.length} soal yang dipilih?`)) return;

        try {
            const res = await fetch('/api/questions/bulk-delete', {
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ids })
            });

            if (res.status === 404 || res.status === 405) {
                await Promise.all(ids.map(id =>
                    fetch(`/api/questions/${id}`, {
                        method: 'DELETE',
                        headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
                    })
                ));
            } else if (!res.ok) {
                const errData = await res.json().catch(() => ({}));
                alert(errData.message || 'Gagal menghapus soal terpilih.');
                return;
            }

            selectedQuestionIds.clear();
            await classManager();
        } catch (e) {
            console.error('Gagal menghapus soal terpilih:', e);
            alert('Terjadi kesalahan koneksi saat menghapus soal terpilih.');
        }
    }
</script>
@endpush