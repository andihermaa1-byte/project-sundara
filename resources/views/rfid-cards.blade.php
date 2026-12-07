@extends('layouts.app')

@section('title', 'Manajemen Kartu RFID')

@section('content')
<div class="max-w-[1380px] mx-auto">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Kartu RFID</h1>
            <p class="text-xs text-slate-500 mt-1">Daftarkan kartu fisik otomatis lewat scan ESP32, ubah UID, dan rekam suara pelafalan asli Aksara Sunda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Tombol Hubungkan Reader RFID ESP32 (Tersinkron Global dengan Topbar) -->
            <button type="button" id="btn-connect-admin-rfid" onclick="toggleGlobalSundaraRfid()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-semibold shadow-xs transition cursor-pointer">
                <span id="admin-rfid-dot" class="w-2 h-2 rounded-full bg-slate-400"></span>
                <span id="admin-rfid-label">Hubungkan Reader RFID</span>
            </button>

            <button onclick="openCardModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Tambah Kartu RFID
            </button>
        </div>
    </div>

    <!-- Tabel Daftar Kartu -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        <th class="py-3.5 px-6">Simbol Aksara</th>
                        <th class="py-3.5 px-6">Nama / Huruf</th>
                        <th class="py-3.5 px-6">UID Kartu Fisik</th>
                        <th class="py-3.5 px-6">Jenis (Type)</th>
                        <th class="py-3.5 px-6">Transliterasi</th>
                        <th class="py-3.5 px-6">Rekaman Suara</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="cards-tbody" class="divide-y divide-slate-100 text-xs">
                    <tr><td colspan="7" class="py-12 text-center text-slate-400">Memuat data kartu...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3.5 bg-slate-50/50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
            <span id="card-showing-count">Menampilkan 0 kartu</span>
        </div>
    </div>
</div>

<!-- Modal Form Tambah / Edit Kartu RFID -->
<div id="card-modal" class="fixed inset-0 hidden items-center justify-center bg-slate-900/40 backdrop-blur-xs z-50 p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl p-6 sm:p-8 w-full max-w-lg shadow-2xl border border-slate-200 my-8">
        <div class="flex items-center justify-between mb-4">
            <h3 id="card-modal-title" class="text-base font-bold text-slate-900">Daftarkan Kartu RFID Baru</h3>
            <button type="button" onclick="closeCardModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition cursor-pointer">✕</button>
        </div>

        <div id="card-error" class="hidden p-3 mb-4 bg-red-50 border border-red-200 text-red-600 text-xs rounded-xl"></div>
        <div id="card-scan-notice" class="hidden p-3 mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-xl"></div>

        <form id="form-card" class="space-y-4">
            <input type="hidden" id="card-edit-id" value="">

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-bold text-slate-800">UID Kartu Fisik (Hex / Tag ID) <span class="text-red-500">*</span></label>
                    <span id="modal-scan-hint" class="text-[11px] text-slate-400">Tempel kartu ke reader untuk isi otomatis</span>
                </div>
                <input type="text" id="card-uid" placeholder="Contoh: 04A3892B atau UID_KA" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono uppercase bg-slate-50/50 focus:bg-white focus:outline-none focus:border-[#182B49] transition" required>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-800 mb-1">Nama Huruf / Label <span class="text-red-500">*</span></label>
                <input type="text" id="card-name" placeholder="Contoh: Ka, Panghulu, A" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-[#182B49]" required>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-800 mb-1">Karakter Aksara Sunda (Simbol) <span class="text-red-500">*</span></label>
                <input type="text" id="card-char" placeholder="Contoh: ᮊ" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-sundanese text-base bg-white focus:outline-none focus:border-[#182B49]" required>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-800 mb-1">Jenis Aksara <span class="text-red-500">*</span></label>
                <select id="card-type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-[#182B49] font-medium text-slate-800" required>
                    <option value="ngalagena">Ngalagena (Konsonan Dasar)</option>
                    <option value="swara">Swara (Vokal Mandiri)</option>
                    <option value="rarangken">Rarangken (Diakritik / Sandhangan)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-800 mb-1">Transliterasi Latin <span class="text-red-500">*</span></label>
                <input type="text" id="card-latin" placeholder="Contoh: ka, i, panghulu" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-[#182B49]" required>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeCardModal()" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">Batal</button>
                <button type="submit" id="btn-save-card" class="px-6 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-semibold shadow-sm transition cursor-pointer">Simpan Kartu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Studio Rekam Suara Suku Kata -->
<div id="audio-studio-modal" class="fixed inset-0 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs z-50 p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl p-6 sm:p-8 w-full max-w-2xl shadow-2xl border border-slate-200 my-8">
        <div class="flex items-center justify-between mb-2">
            <div>
                <h3 id="studio-title" class="text-base font-bold text-slate-900">Studio Rekam Suara Suku Kata</h3>
                <p id="studio-subtitle" class="text-xs text-slate-500">Klik tombol Rekam lalu ucapkan bunyi suku kata dengan jelas (durasi 1-2 detik).</p>
            </div>
            <button type="button" onclick="closeAudioStudio()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition cursor-pointer">✕</button>
        </div>

        <div id="studio-status" class="hidden p-3 my-3 rounded-xl text-xs font-semibold"></div>

        <div id="studio-syllables-list" class="mt-4 space-y-2.5 max-h-[62vh] overflow-y-auto pr-1">
            <!-- Diisi dinamis oleh JS -->
        </div>

        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
            <span class="text-[11px] text-slate-400">Suara yang disimpan otomatis aktif di Smart Board Kiosk.</span>
            <button type="button" onclick="closeAudioStudio()" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition cursor-pointer">Selesai</button>
        </div>
    </div>
</div>

<audio id="admin-audio-preview" class="hidden"></audio>
@endsection

@push('scripts')
<script>
    const token = localStorage.getItem('sso_token') || localStorage.getItem('token');
    let allCardsCache = [];
    let activeStudioCardId = null;
    let mediaRecorder = null;
    let recordedChunks = [];
    let recordingKey = null;

    async function loadCards() {
        try {
            const res = await fetch('/api/rfid-cards', {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            });
            const json = await res.json();
            const cards = json.data || [];
            allCardsCache = cards;

            const tbody = document.getElementById('cards-tbody');
            const countSpan = document.getElementById('card-showing-count');
            if (countSpan) countSpan.innerText = `Menampilkan ${cards.length} kartu`;
            if (!tbody) return;

            if (cards.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="py-12 text-center text-slate-400">Belum ada kartu RFID yang terdaftar.</td></tr>`;
                return;
            }

            const typeColors = {
                'ngalagena': 'bg-rose-50 text-rose-700 border-rose-200',
                'swara': 'bg-purple-50 text-purple-700 border-purple-200',
                'rarangken': 'bg-amber-50 text-amber-700 border-amber-200',
            };

            tbody.innerHTML = cards.map(c => {
                let audioColumnHtml = '';
                if (c.type === 'rarangken') {
                    audioColumnHtml = `<span class="text-[11px] text-slate-400 italic">Mengikuti huruf dasar</span>`;
                } else {
                    const baseItem = (c.syllables && c.syllables[0]) ? c.syllables[0] : null;
                    const recCount = c.recorded_count || 0;
                    const totCount = c.total_count || 1;
                    const badgeClass = recCount === totCount
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : (recCount > 0 ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-slate-100 text-slate-600 border-slate-200');

                    audioColumnHtml = `
                        <div class="flex items-center gap-2">
                            ${baseItem && baseItem.has_audio ? `
                                <button type="button" onclick="playPreviewUrl('${baseItem.audio_url}')" title="Putar Suara Dasar"
                                        class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center cursor-pointer">
                                    ▶
                                </button>
                            ` : ''}
                            <button type="button" onclick="openAudioStudio(${c.id})"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer ${badgeClass}">
                                <span>🎙 Rekam (${recCount}/${totCount})</span>
                            </button>
                        </div>
                    `;
                }

                return `
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-4 px-6 align-middle">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center font-bold text-lg text-indigo-700 font-sundanese">
                                ${c.char_sundanese}
                            </div>
                        </td>
                        <td class="py-4 px-6 align-middle font-bold text-slate-900">${c.name}</td>
                        <td class="py-4 px-6 align-middle font-mono text-slate-600">${c.uid}</td>
                        <td class="py-4 px-6 align-middle">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold border uppercase ${typeColors[c.type] || 'bg-slate-100 text-slate-700'}">
                                ${c.type}
                            </span>
                        </td>
                        <td class="py-4 px-6 align-middle text-slate-500 font-medium">/${c.latin}/</td>
                        <td class="py-4 px-6 align-middle">${audioColumnHtml}</td>
                        <td class="py-4 px-6 text-right align-middle space-x-3">
                            <button type="button" onclick="openEditCardModal(${c.id})" class="inline-flex items-center gap-1 text-xs font-semibold text-[#182B49] hover:underline cursor-pointer">
                                Edit
                            </button>
                            <button type="button" onclick="deleteCard(${c.id}, '${c.name}')" class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 hover:text-red-700 cursor-pointer">
                                Hapus
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            if (activeStudioCardId) {
                renderStudioSyllables(activeStudioCardId);
            }
        } catch (e) {
            console.error('Gagal memuat kartu:', e);
        }
    }

    function openCardModal(prefillUid = '') {
        document.getElementById('card-error').classList.add('hidden');
        document.getElementById('card-scan-notice').classList.add('hidden');
        document.getElementById('card-edit-id').value = '';
        document.getElementById('card-modal-title').innerText = 'Daftarkan Kartu RFID Baru';
        document.getElementById('btn-save-card').innerText = 'Simpan Kartu';
        document.getElementById('form-card').reset();
        if (prefillUid) {
            document.getElementById('card-uid').value = prefillUid;
        }
        document.getElementById('card-modal').classList.remove('hidden');
        document.getElementById('card-modal').classList.add('flex');
    }

    function openEditCardModal(id) {
        const card = allCardsCache.find(c => Number(c.id) === Number(id));
        if (!card) return;

        document.getElementById('card-error').classList.add('hidden');
        document.getElementById('card-scan-notice').classList.add('hidden');
        document.getElementById('card-edit-id').value = card.id;
        document.getElementById('card-modal-title').innerText = `Edit Kartu RFID — ${card.name}`;
        document.getElementById('btn-save-card').innerText = 'Simpan Perubahan';

        document.getElementById('card-uid').value = card.uid;
        document.getElementById('card-name').value = card.name;
        document.getElementById('card-char').value = card.char_sundanese;
        document.getElementById('card-type').value = card.type;
        document.getElementById('card-latin').value = card.latin;

        document.getElementById('card-modal').classList.remove('hidden');
        document.getElementById('card-modal').classList.add('flex');
    }

    function closeCardModal() {
        document.getElementById('card-modal').classList.add('hidden');
        document.getElementById('card-modal').classList.remove('flex');
    }

    document.getElementById('form-card')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const errBox = document.getElementById('card-error');
        errBox.classList.add('hidden');

        const editId = document.getElementById('card-edit-id').value;
        const url = editId ? `/api/rfid-cards/${editId}` : '/api/rfid-cards';
        const method = editId ? 'PUT' : 'POST';

        try {
            const res = await fetch(url, {
                method,
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    uid: document.getElementById('card-uid').value,
                    name: document.getElementById('card-name').value,
                    char_sundanese: document.getElementById('card-char').value,
                    type: document.getElementById('card-type').value,
                    latin: document.getElementById('card-latin').value,
                })
            });

            const data = await res.json();
            if (!res.ok) {
                errBox.innerText = data.message || 'Gagal menyimpan kartu.';
                errBox.classList.remove('hidden');
                return;
            }

            closeCardModal();
            loadCards();
        } catch (err) {
            errBox.innerText = 'Terjadi kesalahan koneksi.';
            errBox.classList.remove('hidden');
        }
    });

    async function deleteCard(id, name) {
        if (!confirm(`Hapus kartu "${name}" dari master data?`)) return;
        await fetch(`/api/rfid-cards/${id}`, {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
        });
        loadCards();
    }

    // ==================== STUDIO REKAM SUARA SUKU KATA ====================

    function openAudioStudio(cardId) {
        activeStudioCardId = cardId;
        document.getElementById('studio-status').classList.add('hidden');
        renderStudioSyllables(cardId);
        document.getElementById('audio-studio-modal').classList.remove('hidden');
        document.getElementById('audio-studio-modal').classList.add('flex');
    }

    function closeAudioStudio() {
        stopActiveRecording(false);
        activeStudioCardId = null;
        document.getElementById('audio-studio-modal').classList.add('hidden');
        document.getElementById('audio-studio-modal').classList.remove('flex');
    }

    function renderStudioSyllables(cardId) {
        const card = allCardsCache.find(c => Number(c.id) === Number(cardId));
        if (!card) return;

        document.getElementById('studio-title').innerText = `Rekam Suara Aksara "${card.name}" (${card.char_sundanese})`;
        const listEl = document.getElementById('studio-syllables-list');
        const items = card.syllables || [];

        listEl.innerHTML = items.map(item => {
            const isRecNow = recordingKey === item.key;
            return `
                <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-2xl border ${item.has_audio ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/60'}">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 flex items-center justify-center font-sundanese text-2xl font-bold text-slate-900">
                            ${item.glyph}
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-900 flex items-center gap-2">
                                <span>Bunyi: “${item.label}”</span>
                                ${item.has_audio
                                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-700 font-bold">Tersimpan</span>'
                                    : '<span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-200 text-slate-600 font-semibold">Belum direkam</span>'}
                            </div>
                            <div class="text-[11px] text-slate-500">${item.description} • <code class="text-[10px]">${item.key}.webm</code></div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        ${item.has_audio ? `
                            <button type="button" onclick="playPreviewUrl('${item.audio_url}')"
                                    class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">
                                ▶ Putar
                            </button>
                        ` : ''}

                        ${isRecNow ? `
                            <button type="button" onclick="stopActiveRecording(true)"
                                    class="px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold animate-pulse cursor-pointer">
                                ⏹ Stop & Simpan
                            </button>
                        ` : `
                            <button type="button" onclick="startRecordingSyllable('${item.key}')"
                                    class="px-3.5 py-1.5 rounded-xl bg-[#182B49] hover:bg-[#182B49]/90 text-white text-xs font-semibold cursor-pointer">
                                🎙 ${item.has_audio ? 'Rekam Ulang' : 'Rekam'}
                            </button>
                        `}

                        ${item.has_audio ? `
                            <button type="button" onclick="deleteSyllableAudio('${item.key}')" title="Hapus rekaman"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 cursor-pointer">
                                ✕
                            </button>
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    function showStudioStatus(msg, isError = false) {
        const el = document.getElementById('studio-status');
        el.innerText = msg;
        el.className = isError
            ? 'p-3 my-3 rounded-xl text-xs font-semibold bg-red-50 text-red-700 border border-red-200'
            : 'p-3 my-3 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
        el.classList.remove('hidden');
    }

    async function startRecordingSyllable(key) {
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            stopActiveRecording(false);
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showStudioStatus('Browser tidak mendukung akses mikrofon.', true);
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            recordedChunks = [];
            recordingKey = key;

            const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                ? 'audio/webm;codecs=opus'
                : 'audio/webm';

            mediaRecorder = new MediaRecorder(stream, { mimeType });

            mediaRecorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) {
                    recordedChunks.push(e.data);
                }
            };

            mediaRecorder.onstop = async () => {
                stream.getTracks().forEach(t => t.stop());
                if (!recordingKey) return;

                const targetKey = recordingKey;
                recordingKey = null;

                const blob = new Blob(recordedChunks, { type: 'audio/webm' });
                await uploadRecordedSyllable(targetKey, blob);
            };

            mediaRecorder.start();
            showStudioStatus(`Sedang merekam "${key}"... Ucapkan suku katanya sekarang, lalu klik "Stop & Simpan".`);
            if (activeStudioCardId) renderStudioSyllables(activeStudioCardId);
        } catch (err) {
            recordingKey = null;
            showStudioStatus('Izin mikrofon ditolak atau mikrofon tidak ditemukan.', true);
        }
    }

    function stopActiveRecording(shouldSave = true) {
        if (!shouldSave) {
            recordingKey = null;
        }
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
        }
    }

    async function uploadRecordedSyllable(key, blob) {
        try {
            showStudioStatus(`Menyimpan rekaman "${key}"...`);
            const formData = new FormData();
            formData.append('syllable_key', key);
            formData.append('audio', blob, `${key}.webm`);

            const res = await fetch('/api/rfid-cards/record-audio', {
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await res.json();
            if (!res.ok) {
                showStudioStatus(data.message || 'Gagal menyimpan rekaman.', true);
                return;
            }

            showStudioStatus(data.message || 'Rekaman berhasil disimpan!');
            if (data.audio_url) {
                playPreviewUrl(data.audio_url);
            }
            await loadCards();
        } catch (err) {
            showStudioStatus('Gagal mengunggah rekaman suara.', true);
        }
    }

    async function deleteSyllableAudio(key) {
        if (!confirm(`Hapus rekaman suara "${key}"?`)) return;
        await fetch(`/api/rfid-cards/record-audio/${key}`, {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' },
        });
        showStudioStatus(`Rekaman "${key}" dihapus.`);
        await loadCards();
    }

    function playPreviewUrl(url) {
        const player = document.getElementById('admin-audio-preview');
        player.src = url;
        player.play().catch(() => {});
    }

    // ==================== SINKRONISASI UI & AUTO-SCAN DARI GLOBAL SERIAL ====================
    function syncAdminRfidButtonUi(state) {
        const btn = document.getElementById('btn-connect-admin-rfid');
        const dot = document.getElementById('admin-rfid-dot');
        const label = document.getElementById('admin-rfid-label');
        if (!btn || !dot || !label) return;

        if (state === 'connected') {
            dot.className = 'w-2 h-2 rounded-full bg-white animate-pulse';
            label.innerText = 'Reader Terhubung (Siap Scan)';
            btn.className = 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer';
        } else if (state === 'plugged_standby') {
            dot.className = 'w-2 h-2 rounded-full bg-amber-500';
            label.innerText = 'Aktifkan Reader RFID';
            btn.className = 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-semibold shadow-xs transition cursor-pointer';
        } else {
            dot.className = 'w-2 h-2 rounded-full bg-rose-500';
            label.innerText = 'Hubungkan Reader RFID';
            btn.className = 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-semibold shadow-xs transition cursor-pointer';
        }
    }

    function handleScannedUidInAdmin(uid) {
        const modal = document.getElementById('card-modal');
        const uidInput = document.getElementById('card-uid');
        const noticeEl = document.getElementById('card-scan-notice');
        const existingCard = allCardsCache.find(c => String(c.uid).toUpperCase() === uid);

        if (modal.classList.contains('hidden')) {
            if (existingCard) {
                openEditCardModal(existingCard.id);
                noticeEl.innerText = `Kartu terdeteksi! UID ${uid} sudah terdaftar sebagai "${existingCard.name}".`;
                noticeEl.className = 'p-3 mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-xl';
                noticeEl.classList.remove('hidden');
                return;
            } else {
                openCardModal(uid);
            }
        } else {
            uidInput.value = uid;
        }

        uidInput.classList.add('ring-2', 'ring-emerald-500', 'bg-emerald-50');
        setTimeout(() => uidInput.classList.remove('ring-2', 'ring-emerald-500', 'bg-emerald-50'), 1000);

        if (existingCard && document.getElementById('card-edit-id').value !== String(existingCard.id)) {
            noticeEl.innerText = `Perhatian: UID ${uid} saat ini sudah dipakai oleh kartu "${existingCard.name}".`;
            noticeEl.className = 'p-3 mb-4 bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold rounded-xl';
            noticeEl.classList.remove('hidden');
        } else {
            noticeEl.innerText = `✓ UID Kartu berhasil dipindai: ${uid}`;
            noticeEl.className = 'p-3 mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-xl';
            noticeEl.classList.remove('hidden');
        }

        const nameInput = document.getElementById('card-name');
        if (!nameInput.value) {
            nameInput.focus();
        }
    }

    window.addEventListener('sundara:rfid-state', (e) => {
        syncAdminRfidButtonUi(e.detail.state);
    });

    window.addEventListener('sundara:rfid-scan', (e) => {
        handleScannedUidInAdmin(e.detail.uid);
    });

    document.addEventListener('DOMContentLoaded', () => {
        loadCards();
        if (window.sundaraSerial) {
            syncAdminRfidButtonUi(window.sundaraSerial.state);
        }
    });
</script>
@endpush 