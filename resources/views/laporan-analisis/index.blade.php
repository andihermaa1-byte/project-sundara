@extends('layouts.app')

@section('title', 'Laporan & Analisis')

@section('content')
    <!-- HEADER -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-amber-600 mb-1">
                <span>EVALUASI PEMBELAJARAN ORTOGRAFI</span>
                <span>•</span>
                <span>AGREGASI DATA & ANALISIS PERFORMA SISWA BERBASIS SENSOR RFID</span>
            </span>
            <h1 class="text-2xl sm:text-[28px] font-bold text-slate-900 tracking-tight">
                Laporan & Analisis
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 mr-1">
                <span class="text-amber-500">((•))</span> Data Telemetri Smart Board Terhubung
            </span>
            <button type="button" onclick="exportReportCsv()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                <span>⬇ Ekspor CSV</span>
            </button>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#182B49] hover:bg-[#101F36] text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                <span>🖨 Cetak</span>
            </button>
        </div>
    </div>

    <!-- FILTER BAR 4 KOLOM -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div>
            <label class="block text-[11px] font-medium text-slate-400 mb-1">Filter Kelas</label>
            <select id="rep-filter-class" onchange="loadReportAnalysis()"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none">
                <option value="all">Semua Kelas</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-medium text-slate-400 mb-1">Rentang Waktu</label>
            <select id="rep-filter-period" onchange="loadReportAnalysis()"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none">
                <option value="all">Semua Waktu</option>
                <option value="30d">30 Hari Terakhir</option>
                <option value="7d">7 Hari Terakhir</option>
                <option value="today">Hari Ini</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-medium text-slate-400 mb-1">Level Aksara</label>
            <select id="rep-filter-level" onchange="loadReportAnalysis()"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none">
                <option value="all">Semua Level</option>
                <option value="pengenalan">Pengenalan</option>
                <option value="swara">Aksara Swara</option>
                <option value="ngalagena">Aksara Ngalagena</option>
                <option value="campur">Campur & Rarangkén</option>
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-medium text-slate-400 mb-1">Mode Pembelajaran</label>
            <select id="rep-filter-mode" onchange="loadReportAnalysis()"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none">
                <option value="all">Semua Mode</option>
                <option value="latihan">Mode Latihan</option>
                <option value="ujian">Mode Ujian</option>
            </select>
        </div>
    </div>

    <!-- BARIS 1: 3 KARTU TELEMETRI RFID -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        <!-- Kartu 1: Tingkat Ketepatan Tap -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">TINGKAT KETEPATAN TAP</span>
                <span id="tel-overall-badge" class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-600 text-[11px] font-bold">
                    Akurasi 0%
                </span>
            </div>
            <div class="mt-3">
                <span id="tel-first-acc" class="text-4xl font-extrabold text-slate-900 tracking-tight">0%</span>
            </div>
            <p class="mt-2 text-xs font-bold text-slate-800">Rata-rata Benar Percobaan Pertama</p>
            <p class="mt-1.5 text-[11px] text-slate-400 leading-relaxed">
                Akurasi penempatan kartu langsung tepat pada slot RFID pertama kali tanpa rekonstruksi ulang.
            </p>
        </div>

        <!-- Kartu 2: Frekuensi Koreksi -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">FREKUENSI KOREKSI</span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#182B49] text-white text-[11px] font-bold">
                    ↗ Stabil
                </span>
            </div>
            <div class="mt-3">
                <span id="tel-avg-attempts" class="text-4xl font-extrabold text-slate-900 tracking-tight">1.0x</span>
            </div>
            <p class="mt-2 text-xs font-bold text-slate-800">Rata-rata Percobaan per Soal</p>
            <p class="mt-1.5 text-[11px] text-slate-400 leading-relaxed">
                Frekuensi rata-rata penyesuaian kartu fisik hingga konstruksi ortografi terbaca valid oleh papan.
            </p>
        </div>

        <!-- Kartu 3: Efisiensi Kognitif -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">EFISIENSI KOGNITIF</span>
                <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-bold">
                    ⏱ Optimal
                </span>
            </div>
            <div class="mt-3">
                <span id="tel-avg-duration" class="text-4xl font-extrabold text-slate-900 tracking-tight">0 Detik</span>
            </div>
            <p class="mt-2 text-xs font-bold text-slate-800">Rata-rata Durasi per Soal</p>
            <p class="mt-1.5 text-[11px] text-slate-400 leading-relaxed">
                Waktu rata-rata siswa menyusun glif dan vokalisasi secara lengkap semenjak kartu pertama dideteksi.
            </p>
        </div>
    </div>

    <!-- BARIS 2: 3 KARTU ANALITIK VISUAL -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <!-- Kolom 1: Tren Akurasi Percobaan Pertama -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 leading-snug">Tren Akurasi Percobaan Pertama</h2>
                        <p class="text-xs text-slate-400 mt-1">Perkembangan penguasaan slot awal secara temporal</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-bold shrink-0">
                        4 Minggu
                    </span>
                </div>

                <!-- Grafik Kurva SVG -->
                <div class="mt-6">
                    <svg id="weekly-trend-svg" viewBox="0 0 320 155" class="w-full h-44 overflow-visible">
                        <!-- Grid horizontal -->
                        <line x1="20" y1="30" x2="300" y2="30" stroke="#F1F5F9" stroke-dasharray="4 4"/>
                        <line x1="20" y1="70" x2="300" y2="70" stroke="#F1F5F9" stroke-dasharray="4 4"/>
                        <line x1="20" y1="110" x2="300" y2="110" stroke="#F1F5F9" stroke-dasharray="4 4"/>
                        <g id="weekly-trend-layer"></g>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Kolom 2: Komparasi Performa Kategori -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 leading-snug">Komparasi Performa Kategori</h2>
                        <p class="text-xs text-slate-400 mt-1">Akurasi perakitan glif berdasarkan taksonomi aksara</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-bold shrink-0">
                        3 Rumpun
                    </span>
                </div>

                <div id="category-comparison-list" class="mt-6 space-y-5">
                    <p class="text-xs text-slate-400">Memuat komparasi kategori...</p>
                </div>
            </div>

            <div class="mt-6 p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-start gap-2.5">
                <span class="text-amber-500 text-sm mt-0.5">💡</span>
                <p id="category-remediation-note" class="text-[11px] text-slate-600 leading-relaxed">
                    Memuat rekomendasi remediasi kategori...
                </p>
            </div>
        </div>

        <!-- Kolom 3: Huruf Paling Sering Salah (Top 5 Defisit) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900 leading-snug">Huruf Paling Sering Salah</h2>
                    <p class="text-xs text-slate-400 mt-1">Analisis kesalahan identifikasi dan peletakan sensor</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 text-[10px] font-bold text-center leading-tight shrink-0">
                    Top 5<br>Defisit
                </span>
            </div>

            <div id="top-deficits-list" class="mt-5 space-y-3.5">
                <p class="text-xs text-slate-400">Memuat analisis defisit kartu...</p>
            </div>
        </div>
    </div>

    <!-- BARIS 3: TABEL PERFORMA SISWA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Tabel Performa Siswa</h2>
                <p class="text-xs text-slate-400 mt-0.5">Rincian ketepatan interaksi sensor RFID per individu peserta didik</p>
            </div>
            <span id="table-selected-count" class="text-xs font-semibold text-slate-500">
                Total Terdata: <strong class="text-slate-900">0 Siswa Terpilih</strong>
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-bold text-slate-400">
                        <th class="py-3.5 px-6">Siswa</th>
                        <th class="py-3.5 px-4 text-center">Benar</th>
                        <th class="py-3.5 px-4 text-center">Salah</th>
                        <th class="py-3.5 px-4 text-center">Total Percobaan</th>
                        <th class="py-3.5 px-4 text-center">Durasi Rata-rata</th>
                        <th class="py-3.5 px-6 text-right">Tingkat Penguasaan</th>
                    </tr>
                </thead>
                <tbody id="rep-student-tbody" class="divide-y divide-slate-100 text-xs">
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-400">Memuat tabel performa siswa...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer Legend Tabel -->
        <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-slate-500">
            <span id="table-footer-info">Menampilkan 0 siswa terdaftar</span>
            <div class="flex flex-wrap items-center gap-4 font-semibold">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span id="legend-menguasai">Menguasai: 0 Siswa</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    <span id="legend-cukup">Cukup: 0 Siswa</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span id="legend-belum">Belum: 0 Siswa</span>
                </span>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const authToken = localStorage.getItem('sso_token') || localStorage.getItem('token');
    let classesInitialized = false;
    let latestStudentReports = [];

    const AVATAR_COLORS = [
        'bg-indigo-100 text-indigo-700',
        'bg-sky-100 text-sky-700',
        'bg-emerald-100 text-emerald-700',
        'bg-amber-100 text-amber-800',
        'bg-rose-100 text-rose-700',
        'bg-purple-100 text-purple-700',
    ];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function loadReportAnalysis() {
        const classId = document.getElementById('rep-filter-class').value;
        const period = document.getElementById('rep-filter-period').value;
        const level = document.getElementById('rep-filter-level').value;
        const mode = document.getElementById('rep-filter-mode').value;

        const params = new URLSearchParams({
            class_room_id: classId,
            period: period,
            level: level,
            mode: mode,
        });

        try {
            const res = await fetch(`/api/reports/analysis?${params.toString()}`, {
                headers: {
                    'Authorization': 'Bearer ' + authToken,
                    'Accept': 'application/json',
                },
            });
            const json = await res.json();
            if (!res.ok) return;

            // Populate dropdown kelas sekali
            if (!classesInitialized && Array.isArray(json.classes)) {
                const select = document.getElementById('rep-filter-class');
                json.classes.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = `Kelas ${c.name} (${c.student_count} Siswa)`;
                    select.appendChild(opt);
                });
                classesInitialized = true;
            }

            // 1. Update 3 Kartu Telemetri RFID
            const tel = json.telemetry || {};
            document.getElementById('tel-first-acc').textContent = `${tel.first_attempt_accuracy ?? 0}%`;
            document.getElementById('tel-overall-badge').textContent = `Akurasi ${tel.overall_accuracy ?? 0}%`;
            document.getElementById('tel-avg-attempts').textContent = `${tel.avg_attempts_per_question ?? 1.0}x`;
            document.getElementById('tel-avg-duration').textContent = `${tel.avg_duration_per_question ?? 0} Detik`;

            // 2. Render Grafik Tren Akurasi 4 Minggu
            renderWeeklyTrendSvg(json.weekly_trend || []);

            // 3. Render Komparasi Performa Kategori
            const catList = document.getElementById('category-comparison-list');
            const cats = json.category_comparison || [];
            catList.innerHTML = cats.map(c => `
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-bold text-slate-800">${escapeHtml(c.name)}</span>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] text-slate-400">${escapeHtml(c.subtitle)}</span>
                            <span class="font-bold text-slate-900">${c.accuracy}%</span>
                        </div>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full ${c.color} rounded-full transition-all duration-500" style="width: ${c.accuracy}%"></div>
                    </div>
                </div>
            `).join('');
            document.getElementById('category-remediation-note').textContent = json.category_note || '';

            // 4. Render Top 5 Huruf/Kartu Paling Sering Salah
            const deficitContainer = document.getElementById('top-deficits-list');
            const deficits = json.top_deficits || [];
            if (deficits.length === 0) {
                deficitContainer.innerHTML = `
                    <div class="py-8 text-center text-xs text-slate-400">
                        Belum ada catatan kesalahan tap pada filter ini.
                    </div>
                `;
            } else {
                deficitContainer.innerHTML = deficits.map(d => `
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200/80 flex items-center justify-center font-sundanese text-base font-bold text-[#182B49] shrink-0">
                            ${escapeHtml(d.glyph)}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-xs font-bold text-slate-900 truncate">${escapeHtml(d.name)}</span>
                                <span class="text-[11px] font-bold text-rose-600 shrink-0">${d.wrong_count}x tap</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mb-1">
                                <div class="h-full bg-rose-600 rounded-full" style="width: ${d.bar_pct}%"></div>
                            </div>
                            <p class="text-[10px] text-slate-400 truncate">${escapeHtml(d.description)}</p>
                        </div>
                    </div>
                `).join('');
            }

            // 5. Render Tabel Performa Siswa
            latestStudentReports = json.student_reports || [];
            const stSum = json.student_summary || {};
            document.getElementById('table-selected-count').innerHTML =
                `Total Terdata: <strong class="text-slate-900">${stSum.total ?? 0} Siswa Terpilih</strong>`;
            document.getElementById('table-footer-info').textContent =
                `Menampilkan ${latestStudentReports.length} dari ${stSum.total ?? 0} siswa terdaftar`;
            document.getElementById('legend-menguasai').textContent = `Menguasai: ${stSum.menguasai ?? 0} Siswa`;
            document.getElementById('legend-cukup').textContent = `Cukup: ${stSum.cukup ?? 0} Siswa`;
            document.getElementById('legend-belum').textContent = `Belum: ${stSum.belum ?? 0} Siswa`;

            const tbody = document.getElementById('rep-student-tbody');
            if (latestStudentReports.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-slate-400">Tidak ada data siswa pada filter ini.</td></tr>`;
            } else {
                tbody.innerHTML = latestStudentReports.map((st, idx) => {
                    const avatarClass = AVATAR_COLORS[idx % AVATAR_COLORS.length];
                    let badge = 'bg-rose-50 text-rose-600 border-rose-200';
                    let statusLabel = 'Belum Menguasai';
                    if (st.mastery_status === 'menguasai') {
                        badge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                        statusLabel = 'Menguasai';
                    } else if (st.mastery_status === 'cukup') {
                        badge = 'bg-amber-50 text-amber-700 border-amber-200';
                        statusLabel = 'Cukup Menguasai';
                    }

                    return `
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full ${avatarClass} font-bold text-xs flex items-center justify-center shrink-0">
                                        ${escapeHtml(st.initials)}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900">${escapeHtml(st.name)}</div>
                                        <div class="text-[11px] text-slate-400">NISN: ${escapeHtml(st.student_number)} • Kelas ${escapeHtml(st.class_name)}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-emerald-600">${st.benar}</td>
                            <td class="py-3.5 px-4 text-center font-bold text-rose-500">${st.salah}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-slate-700">${st.total_percobaan}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-slate-700">${st.avg_duration} dtk</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="inline-flex px-3 py-1 rounded-full border ${badge} text-[11px] font-bold">
                                    ${statusLabel}
                                </span>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        } catch (err) {
            console.error('Gagal memuat laporan analisis:', err);
        }
    }

    function renderWeeklyTrendSvg(points) {
        const layer = document.getElementById('weekly-trend-layer');
        if (!layer || points.length === 0) return;

        const xCoords = [35, 118, 202, 285];
        const coords = points.map((p, i) => {
            const val = Math.max(0, Math.min(100, Number(p.accuracy ?? 0)));
            const y = 120 - (val * 0.9);
            return { x: xCoords[i] ?? (35 + i * 80), y, val, label: p.label };
        });

        // Bangun kurva mulus (cubic bezier)
        let pathD = `M ${coords[0].x} ${coords[0].y}`;
        for (let i = 0; i < coords.length - 1; i++) {
            const c1x = (coords[i].x + coords[i + 1].x) / 2;
            pathD += ` C ${c1x} ${coords[i].y}, ${c1x} ${coords[i + 1].y}, ${coords[i + 1].x} ${coords[i + 1].y}`;
        }

        const dotsHtml = coords.map(c => `
            <circle cx="${c.x}" cy="${c.y}" r="4.5" fill="#FFFFFF" stroke="#182B49" stroke-width="2.5"/>
            <text x="${c.x}" y="${c.y - 11}" text-anchor="middle" font-size="10" font-weight="700" fill="#1E293B">${c.val}%</text>
            <text x="${c.x}" y="145" text-anchor="middle" font-size="10" font-weight="600" fill="#94A3B8">${escapeHtml(c.label)}</text>
        `).join('');

        layer.innerHTML = `
            <path d="${pathD}" fill="none" stroke="#182B49" stroke-width="2.5" stroke-linecap="round"/>
            ${dotsHtml}
        `;
    }

    function exportReportCsv() {
        if (!latestStudentReports.length) {
            alert('Belum ada data siswa untuk diekspor.');
            return;
        }

        const headers = ['NISN', 'Nama Siswa', 'Kelas', 'Benar', 'Salah', 'Total Percobaan', 'Durasi Rata-rata (dtk)', 'Akurasi (%)', 'Tingkat Penguasaan'];
        const rows = latestStudentReports.map(st => [
            `"${st.student_number}"`,
            `"${st.name}"`,
            `"${st.class_name}"`,
            st.benar,
            st.salah,
            st.total_percobaan,
            st.avg_duration,
            st.avg_accuracy,
            `"${st.mastery_status}"`,
        ]);

        const csvContent = 'data:text/csv;charset=utf-8,' + [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement('a');
        link.setAttribute('href', encodedUri);
        link.setAttribute('download', `Laporan_Analisis_RFID_Sundara_${new Date().toISOString().slice(0, 10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    document.addEventListener('DOMContentLoaded', loadReportAnalysis);
</script>
@endpush