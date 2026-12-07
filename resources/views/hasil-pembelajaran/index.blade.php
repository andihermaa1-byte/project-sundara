@extends('layouts.app')

@section('title', 'Hasil Pembelajaran')

@section('content')
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-1">
                <span>((•))</span> REKAPITULASI ASESMEN SMART BOARD
            </span>
            <h1 class="text-2xl sm:text-[26px] font-bold text-slate-900 tracking-tight">
                Hasil Pembelajaran & Evaluasi
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Riwayat skor sesi Latihan & Ujian RFID Smart Board serta analisis ketuntasan siswa per soal.
            </p>
        </div>

        <a href="{{ url('/sesi-pembelajaran') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#101F36] text-white text-xs font-semibold shadow-2xs self-start sm:self-auto transition">
            <span>+ Mulai Sesi Baru</span>
        </a>
    </div>

    <!-- 4 KARTU RINGKASAN -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Total Sesi Evaluasi</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span id="res-total-sessions" class="text-3xl font-bold text-slate-900">-</span>
                <span class="text-xs text-slate-500">Sesi</span>
            </div>
            <p id="res-mode-breakdown" class="mt-2 text-[11px] text-slate-500">0 Ujian • 0 Latihan</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Rata-rata Akurasi</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span id="res-avg-accuracy" class="text-3xl font-bold text-indigo-600">0%</span>
                <span class="text-xs text-slate-500">Skor</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-500">Dari seluruh sesi yang selesai</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Tingkat Ketuntasan (≥80%)</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span id="res-pass-rate" class="text-3xl font-bold text-emerald-600">0%</span>
                <span class="text-xs text-slate-500">Tuntas</span>
            </div>
            <p class="mt-2 text-[11px] text-emerald-600 font-medium">Kategori Menguasai Aksara</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Rata-rata Durasi Sesi</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span id="res-avg-duration" class="text-3xl font-bold text-slate-900">-</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-500">Kecepatan penyusunan kartu RFID</p>
        </div>
    </div>

    <!-- FILTER BAR & TABEL -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <select id="filter-class" onchange="loadLearningResults()"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 focus:border-indigo-500 focus:outline-none">
                    <option value="all">Semua Kelas</option>
                </select>

                <select id="filter-mode" onchange="loadLearningResults()"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 focus:border-indigo-500 focus:outline-none">
                    <option value="all">Semua Mode</option>
                    <option value="ujian">Mode Ujian</option>
                    <option value="latihan">Mode Latihan</option>
                </select>

                <select id="filter-mastery" onchange="loadLearningResults()"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 focus:border-indigo-500 focus:outline-none">
                    <option value="all">Semua Status</option>
                    <option value="menguasai">Menguasai (≥80%)</option>
                    <option value="cukup">Cukup Menguasai (50–79%)</option>
                    <option value="belum">Belum Menguasai (&lt;50%)</option>
                </select>
            </div>

            <div class="relative w-full lg:w-72">
                <input type="text" id="filter-search" oninput="debounceLoadResults()"
                       placeholder="Cari nama siswa, NISN, atau kode sesi..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-3.5 pr-4 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Siswa & Kelas</th>
                        <th class="py-3.5 px-4">Mode & Materi</th>
                        <th class="py-3.5 px-4 text-center">Benar / Salah</th>
                        <th class="py-3.5 px-4">Akurasi</th>
                        <th class="py-3.5 px-4">Durasi</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="results-table-body" class="divide-y divide-slate-100 text-xs">
                    <tr>
                        <td colspan="7" class="py-10 text-center text-slate-400">Memuat data hasil pembelajaran...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL DETAIL JAWABAN PER SOAL -->
    <div id="detail-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl border border-slate-200 max-w-2xl w-full max-h-[88vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <span id="modal-session-code" class="text-[11px] font-mono font-bold text-indigo-600">SNDR-XXXXXX</span>
                    <h3 id="modal-student-title" class="text-base font-bold text-slate-900">Detail Hasil Evaluasi</h3>
                </div>
                <button type="button" onclick="closeDetailModal()"
                        class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-sm">
                    ✕
                </button>
            </div>

            <div id="modal-detail-body" class="p-6 overflow-y-auto space-y-5">
                <p class="text-xs text-slate-400 text-center py-6">Memuat rincian jawaban...</p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const authToken = localStorage.getItem('sso_token') || localStorage.getItem('token');
    let searchTimer = null;
    let classesLoaded = false;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function debounceLoadResults() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadLearningResults, 300);
    }

    async function loadLearningResults() {
        const classId = document.getElementById('filter-class').value;
        const mode = document.getElementById('filter-mode').value;
        const mastery = document.getElementById('filter-mastery').value;
        const search = document.getElementById('filter-search').value.trim();

        const params = new URLSearchParams({
            class_room_id: classId,
            mode: mode,
            mastery: mastery,
            search: search,
        });

        try {
            const res = await fetch(`/api/learning-results?${params.toString()}`, {
                headers: {
                    'Authorization': 'Bearer ' + authToken,
                    'Accept': 'application/json',
                },
            });
            const json = await res.json();
            if (!res.ok) return;

            // Populate dropdown kelas sekali
            if (!classesLoaded && Array.isArray(json.classes)) {
                const classSelect = document.getElementById('filter-class');
                json.classes.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = `Kelas ${c.name}`;
                    classSelect.appendChild(opt);
                });
                classesLoaded = true;
            }

            // Update 4 kartu ringkasan
            const s = json.summary || {};
            document.getElementById('res-total-sessions').textContent = s.total_sessions ?? 0;
            document.getElementById('res-mode-breakdown').textContent = `${s.exam_count ?? 0} Ujian • ${s.practice_count ?? 0} Latihan`;
            document.getElementById('res-avg-accuracy').textContent = `${s.avg_accuracy ?? 0}%`;
            document.getElementById('res-pass-rate').textContent = `${s.pass_rate ?? 0}%`;
            document.getElementById('res-avg-duration').textContent = s.avg_duration ?? '-';

            // Render tabel
            const tbody = document.getElementById('results-table-body');
            const rows = json.data || [];

            if (rows.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            Belum ada data hasil pembelajaran yang sesuai filter.
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = rows.map(row => {
                const isExam = row.mode === 'ujian';
                const modeBadge = isExam
                    ? 'bg-amber-50 text-amber-700 border-amber-200'
                    : 'bg-sky-50 text-sky-700 border-sky-200';

                let statusBadge = 'bg-rose-50 text-rose-700 border-rose-200';
                let barColor = 'bg-rose-500';
                if (row.mastery_key === 'menguasai') {
                    statusBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    barColor = 'bg-emerald-500';
                } else if (row.mastery_key === 'cukup') {
                    statusBadge = 'bg-amber-50 text-amber-700 border-amber-200';
                    barColor = 'bg-amber-500';
                } else if (row.mastery_key === 'active') {
                    statusBadge = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                    barColor = 'bg-indigo-500';
                }

                return `
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-5">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0">
                                    ${escapeHtml(row.initials)}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">${escapeHtml(row.student_name)}</div>
                                    <div class="text-[11px] text-slate-500">Kelas ${escapeHtml(row.class_name)} • ${escapeHtml(row.date_label)}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex px-2 py-0.5 rounded-md border ${modeBadge} text-[10px] font-bold uppercase">
                                ${escapeHtml(row.mode_label)}
                            </span>
                            <div class="text-[11px] text-slate-600 font-medium mt-1">${escapeHtml(row.level_label)} (${row.total_questions} Soal)</div>
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono">
                            <span class="font-bold text-emerald-600">${row.benar}</span>
                            <span class="text-slate-400">/</span>
                            <span class="font-bold text-rose-600">${row.salah}</span>
                        </td>
                        <td class="py-3.5 px-4 w-40">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold text-slate-800">${row.accuracy}%</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full ${barColor} rounded-full" style="width: ${row.accuracy}%"></div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 font-medium">
                            ${escapeHtml(row.duration_label)}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full border ${statusBadge} text-[10px] font-bold">
                                ${escapeHtml(row.mastery_label)}
                            </span>
                        </td>
                        <td class="py-3.5 px-5 text-right">
                            <button type="button" onclick="openSessionDetail(${row.id})"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 font-semibold text-[11px] transition">
                                Detail Jawaban
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            console.error('Gagal memuat hasil pembelajaran:', err);
        }
    }

    async function openSessionDetail(sessionId) {
        const modal = document.getElementById('detail-modal');
        const body = document.getElementById('modal-detail-body');
        modal.classList.remove('hidden');
        body.innerHTML = `<p class="text-xs text-slate-400 text-center py-8">Memuat rincian jawaban siswa...</p>`;

        try {
            const res = await fetch(`/api/learning-results/${sessionId}`, {
                headers: {
                    'Authorization': 'Bearer ' + authToken,
                    'Accept': 'application/json',
                },
            });
            const json = await res.json();
            if (!res.ok || !json.data) return;

            const d = json.data;
            document.getElementById('modal-session-code').textContent = `${d.session_code} • Mode ${d.mode}`;
            document.getElementById('modal-student-title').textContent = `${d.student_name} (Kelas ${d.class_name})`;

            const questionsHtml = (d.questions || []).map(q => `
                <div class="p-3.5 rounded-2xl border ${q.is_correct ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40'} flex items-center justify-between gap-4">
                    <div>
                        <div class="text-[11px] font-bold text-slate-500">Soal #${q.number} • ${escapeHtml(q.category)}</div>
                        <div class="text-sm font-bold text-slate-900 mt-0.5">Kata: "${escapeHtml(q.latin_text)}"</div>
                        <div class="text-xs text-slate-600 mt-1">
                            Kunci: <span class="font-sundanese text-base font-bold text-indigo-700">${escapeHtml(q.target_aksara)}</span>
                            <span class="mx-2 text-slate-300">|</span>
                            Jawaban Siswa: <span class="font-sundanese text-base font-bold text-slate-900">${escapeHtml(q.student_aksara)}</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 ${q.is_correct ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                        ${q.is_correct ? '✓ Benar' : '✕ Salah'}
                    </span>
                </div>
            `).join('');

            body.innerHTML = `
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Evaluasi Susunan Aksara Per Soal</h4>
                    <div class="space-y-2.5">
                        ${questionsHtml || '<p class="text-xs text-slate-400">Tidak ada rincian soal.</p>'}
                    </div>
                </div>
            `;
        } catch (err) {
            body.innerHTML = `<p class="text-xs text-rose-600 text-center py-6">Gagal memuat detail sesi.</p>`;
        }
    }

    function closeDetailModal() {
        document.getElementById('detail-modal').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadLearningResults();
        setInterval(loadLearningResults, 6000);
    });
</script>
@endpush