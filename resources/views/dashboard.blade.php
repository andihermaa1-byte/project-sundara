@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
    <!-- HEADER GREETING & BADGE TAHUN AJARAN -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-[26px] font-bold text-slate-900 tracking-tight">
                Halo, <span id="greeting-user-name">Guru SUNDARA</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Ringkasan aktivitas evaluasi aksara Sunda dan status perangkat pembelajaran hari ini.
            </p>
        </div>

        <!-- Badge Tahun Ajaran -->
        <div class="inline-flex items-center gap-3 px-4 py-2.5 bg-white rounded-xl border border-slate-200/80 shadow-2xs self-start sm:self-auto">
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-800 leading-tight">Tahun Ajaran 2026/2027</p>
                <p class="text-[11px] text-slate-500 mt-0.5">Semester Ganjil • SMP</p>
            </div>
        </div>
    </div>

    <!-- BARIS 1: 4 KARTU RINGKASAN UTAMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        
        <!-- Kartu 1: Total Kelas -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600">Total Kelas</span>
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline gap-2">
                    <span id="stat-total-classes" class="text-3xl font-bold text-slate-900">-</span>
                    <span class="text-xs font-medium text-slate-500">Kelas Aktif</span>
                </div>
                <div id="stat-classes-badges" class="mt-3 flex flex-wrap gap-1.5">
                    <!-- Dinamis -->
                </div>
            </div>
        </div>

        <!-- Kartu 2: Total Siswa -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600">Total Siswa</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline gap-2">
                    <span id="stat-total-students" class="text-3xl font-bold text-slate-900">-</span>
                    <span class="text-xs font-medium text-slate-500">Siswa Terdaftar</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-[11px] font-medium text-emerald-600">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="stat-ai-status">Analisis AI & Kelas Siap</span>
                </div>
            </div>
        </div>

        <!-- Kartu 3: Total Soal & Evaluasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600">Total Soal & Evaluasi</span>
                <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3">
                <div class="flex items-baseline gap-2">
                    <span id="stat-total-questions" class="text-3xl font-bold text-slate-900">-</span>
                    <span class="text-xs font-medium text-slate-500">Soal Kata</span>
                </div>
                <div class="mt-2.5 space-y-1 text-[11px] text-slate-600">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Pengenalan</span>
                        <span id="q-pengenalan" class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-500"></span>Swara</span>
                        <span id="q-swara" class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-purple-500"></span>Ngalagena</span>
                        <span id="q-ngalagena" class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-600"></span>Campur</span>
                        <span id="q-campur" class="font-semibold text-slate-800">-</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu 4: Status Smart Board (REAL-TIME) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-600 leading-snug">Status Smart<br>Board (IoT)</span>
                    <span id="dash-board-badge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-semibold transition-colors">
                        <span id="dash-board-dot" class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                        <span id="dash-board-badge-text">Mengecek...</span>
                    </span>
                </div>
                <p class="mt-2 text-xs font-bold text-slate-800">RFID Smart Board Lab Bahasa 1</p>
                <p id="dash-board-subtext" class="mt-0.5 text-[11px] text-slate-500 flex items-center gap-1">
                    <span id="dash-board-signal" class="text-slate-400 font-bold">((•))</span>
                    <span id="dash-board-subtext-label">Memeriksa koneksi ESP32...</span>
                </p>
            </div>

            <div class="mt-4 space-y-2">
                <a href="/sesi-pembelajaran"
                   class="w-full py-2 px-3 rounded-xl bg-[#182B49] hover:bg-[#101F36] text-white text-xs font-semibold flex items-center justify-center gap-1.5 shadow-2xs transition">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                    <span>Mulai Sesi</span>
                </a>
            </div>
        </div>
    </div>

    <!-- BARIS 2: ANALITIK PENGUASAAN SISWA & KATEGORI AKSARA -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
        
        <!-- Kiri: Distribusi Tingkat Penguasaan Siswa -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Distribusi Tingkat Penguasaan Siswa</h2>
                <p class="text-xs text-slate-500 mt-0.5">Evaluasi menyeluruh siswa pada seluruh unit aksara</p>

                <div class="my-6 flex flex-col sm:flex-row items-center justify-center gap-7">
                    <!-- Donut Chart Dinamis -->
                    <div id="donut-chart-container" class="relative w-40 h-40 rounded-full flex items-center justify-center shrink-0"
                         style="background: conic-gradient(#248249 0% 0%, #EAB308 0% 0%, #D9534F 0% 100%);">
                        <div class="w-26 h-26 bg-white rounded-full flex flex-col items-center justify-center shadow-inner">
                            <span id="donut-total-students" class="text-2xl font-bold text-slate-900 leading-none">-</span>
                            <span class="text-[11px] font-medium text-slate-500 mt-1">Total Siswa</span>
                        </div>
                    </div>

                    <!-- 3 Kartu Kategori Status -->
                    <div class="w-full space-y-2.5">
                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-emerald-50/80 border border-emerald-200/60">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span class="text-xs font-semibold text-emerald-900">Menguasai</span>
                            </div>
                            <div class="text-right">
                                <span id="stat-menguasai-count" class="text-sm font-bold text-emerald-700">-</span>
                                <span id="stat-menguasai-pct" class="text-[11px] text-emerald-700/80">(0%)</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200/60">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                <span class="text-xs font-semibold text-amber-900">Cukup Menguasai</span>
                            </div>
                            <div class="text-right">
                                <span id="stat-cukup-count" class="text-sm font-bold text-amber-700">-</span>
                                <span id="stat-cukup-pct" class="text-[11px] text-amber-700/80">(0%)</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-red-50/80 border border-red-200/60">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                <span class="text-xs font-semibold text-red-900">Belum Menguasai</span>
                            </div>
                            <div class="text-right">
                                <span id="stat-belum-count" class="text-sm font-bold text-red-700">-</span>
                                <span id="stat-belum-pct" class="text-[11px] text-red-700/80">(0%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex items-center gap-2 text-[11px] text-slate-500">
                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Target ketuntasan kurikulum minimal 80% siswa mencapai kategori 'Menguasai'.</span>
            </div>
        </div>

        <!-- Kanan: Rata-rata Penguasaan per Kategori Aksara -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Rata-rata Penguasaan per Kategori Aksara</h2>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Tingkat akurasi pembacaan dan penyusunan kartu RFID</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-bold flex items-center gap-1.5">
                                Aksara Swara <span class="font-normal text-slate-500 font-sundanese text-xs">ᮃ ᮄ (Vokal Mandiri)</span>
                            </span>
                            <span id="cat-swara-pct" class="text-sm font-bold text-indigo-700">0%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mb-1">
                            <div id="cat-swara-bar" class="h-full bg-[#4F46E5] rounded-full transition-all duration-500" style="width: 0%"></div>
                        </div>
                        <p class="text-[10px] text-slate-400">Tingkat retensi vokal mandiri (A, I, U, E, O, É, EU) pada Smart Board.</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 font-bold flex items-center gap-1.5">
                                Aksara Ngalagena <span class="font-normal text-slate-500 font-sundanese text-xs">ᮊ ᮌ (Konsonan Dasar)</span>
                            </span>
                            <span id="cat-ngalagena-pct" class="text-sm font-bold text-purple-700">0%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mb-1">
                            <div id="cat-ngalagena-bar" class="h-full bg-[#7C3AED] rounded-full transition-all duration-500" style="width: 0%"></div>
                        </div>
                        <p class="text-[10px] text-slate-400">Akurasi penyusunan konsonan dasar (Ka, Ga, Nga, Ca, Ja, Nya, dst.).</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 font-bold flex items-center gap-1.5">
                                Rarangkén <span class="font-normal text-slate-500 font-sundanese text-xs">᮪ (Vokalisasi & Bunyi Akhir)</span>
                            </span>
                            <span id="cat-rarangken-pct" class="text-sm font-bold text-amber-800">0%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mb-1">
                            <div id="cat-rarangken-bar" class="h-full bg-[#92400E] rounded-full transition-all duration-500" style="width: 0%"></div>
                        </div>
                        <p class="text-[10px] text-slate-400">Ketepatan pengubahan vokal & konsonan mati menggunakan kartu rarangkén.</p>
                    </div>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                <span>Berdasarkan <strong id="cat-total-logs" class="text-slate-700">0</strong> log evaluasi pada Smart Board</span>
                <span class="font-bold text-slate-700">Akurasi Rata-rata: <span id="cat-overall-acc">0%</span></span>
            </div>
        </div>
    </div>

    <!-- BARIS 3: SESI TERBARU & SISWA YANG PERLU LATIHAN -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        
        <!-- Sesi Terbaru -->
        <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h2 class="text-base font-bold text-slate-900">Sesi Terbaru</h2>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="text-xs text-slate-500 mb-4">Aktivitas evaluasi interaktif pada RFID Smart Board</p>

                <div id="recent-sessions-list" class="divide-y divide-slate-100 space-y-3.5">
                    <p class="text-xs text-slate-400 py-6 text-center">Memuat riwayat sesi terbaru...</p>
                </div>
            </div>
            <div class="mt-6 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span>Menampilkan 4 sesi evaluasi fisik terakhir</span>
                <span class="font-semibold text-emerald-600">Sinkronisasi Board Real-Time</span>
            </div>
        </div>

        <!-- Siswa yang Perlu Latihan -->
        <div class="lg:col-span-5 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h2 class="text-base font-bold text-slate-900">Siswa yang Perlu Latihan</h2>
                    <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <p class="text-xs text-slate-500 mb-4">Prioritas pembinaan berdasarkan kategori kelemahan</p>

                <div id="remedial-students-list" class="space-y-3">
                    <p class="text-xs text-slate-400 py-6 text-center">Memuat daftar prioritas pembinaan...</p>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-400">
                <span>Rekomendasi paket kartu RFID remedial otomatis disiapkan.</span>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const pageUrlParams = new URLSearchParams(window.location.search);
    const urlToken = pageUrlParams.get('token');
    const urlName = pageUrlParams.get('name');

    if (urlToken) {
        localStorage.setItem('sso_token', urlToken);
        localStorage.setItem('token', urlToken);
    }
    if (urlName) {
        localStorage.setItem('user_name', decodeURIComponent(urlName));
    }
    if (urlToken || urlName) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }

    const token = localStorage.getItem('sso_token') || localStorage.getItem('token');
    const savedName = localStorage.getItem('user_name');
    if (savedName) {
        document.getElementById('greeting-user-name').innerText = savedName;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // ==================== REAL-TIME STATUS KARTU SMART BOARD (IoT) ====================
    function setDashboardBoardCardStatus(status) {
        const badge = document.getElementById('dash-board-badge');
        const dot = document.getElementById('dash-board-dot');
        const badgeText = document.getElementById('dash-board-badge-text');
        const signal = document.getElementById('dash-board-signal');
        const subLabel = document.getElementById('dash-board-subtext-label');
        if (!badge || !dot || !badgeText || !signal || !subLabel) return;

        if (status === 'connected') {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-semibold transition-colors';
            dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse';
            badgeText.textContent = 'Terhubung';
            signal.className = 'text-emerald-600 font-bold';
            subLabel.textContent = 'Media Kartu Huruf Siap';
        } else if (status === 'plugged_standby') {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[11px] font-semibold transition-colors';
            dot.className = 'w-1.5 h-1.5 rounded-full bg-amber-500';
            badgeText.textContent = 'Siaga (USB)';
            signal.className = 'text-amber-500 font-bold';
            subLabel.textContent = 'Perangkat tercolok, menunggu sesi kiosk';
        } else {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200/70 text-[11px] font-semibold transition-colors';
            dot.className = 'w-1.5 h-1.5 rounded-full bg-rose-500';
            badgeText.textContent = 'Terputus';
            signal.className = 'text-rose-500 font-bold';
            subLabel.textContent = 'Kabel USB ESP32 tidak terdeteksi';
        }
    }

    async function refreshDashboardBoardCard() {
        if ('serial' in navigator) {
            try {
                const ports = await navigator.serial.getPorts();
                if (ports.length === 0) {
                    setDashboardBoardCardStatus('disconnected');
                    return;
                }

                const hasOpenPortHere = ports.some(p => p.readable !== null || p.writable !== null);
                const lastHeartbeat = Number(localStorage.getItem('sundara_rfid_heartbeat') || 0);
                const isActiveInAnotherTab = (Date.now() - lastHeartbeat) < 3500;

                if (hasOpenPortHere || isActiveInAnotherTab) {
                    setDashboardBoardCardStatus('connected');
                } else {
                    setDashboardBoardCardStatus('plugged_standby');
                }
                return;
            } catch (_) {}
        }

        const lastHeartbeat = Number(localStorage.getItem('sundara_rfid_heartbeat') || 0);
        if ((Date.now() - lastHeartbeat) < 3500) {
            setDashboardBoardCardStatus('connected');
        } else {
            setDashboardBoardCardStatus('disconnected');
        }
    }

    if ('serial' in navigator) {
        navigator.serial.addEventListener('disconnect', () => {
            setDashboardBoardCardStatus('disconnected');
        });
        navigator.serial.addEventListener('connect', () => {
            refreshDashboardBoardCard();
        });
    }

    window.addEventListener('storage', (e) => {
        if (e.key === 'sundara_rfid_hw_state' || e.key === 'sundara_rfid_heartbeat') {
            refreshDashboardBoardCard();
        }
    });

    async function loadDashboardSummary() {
        if (!token) {
            console.error('❌ Token Auth tidak ditemukan di localStorage!');
            return;
        }

        try {
            const res = await fetch('/api/dashboard/summary', {
                headers: { 
                    'Authorization': 'Bearer ' + token, 
                    'Accept': 'application/json' 
                }
            });

            if (!res.ok) {
                console.error('❌ Gagal memuat API Dashboard. Status HTTP:', res.status);
                return;
            }

            const json = await res.json();
            if (!json.data) return;
            const data = json.data;

            // 1. Total Kelas
            document.getElementById('stat-total-classes').innerText = data.classes.total;
            document.getElementById('stat-classes-badges').innerHTML = (data.classes.list || []).map(c => `
                <span class="px-2 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-700 rounded-md">Kelas ${escapeHtml(c)}</span>
            `).join('');

            // 2. Total Siswa
            document.getElementById('stat-total-students').innerText = data.students.total;
            const aiStatusEl = document.getElementById('stat-ai-status');
            if (aiStatusEl) {
                aiStatusEl.innerText = `${data.students.total} Siswa Terdaftar`;
            }

            // 3. Total Soal
            document.getElementById('stat-total-questions').innerText = data.questions.total;
            document.getElementById('q-pengenalan').innerText = `${data.questions.pengenalan} Soal`;
            document.getElementById('q-swara').innerText = `${data.questions.swara} Soal`;
            document.getElementById('q-ngalagena').innerText = `${data.questions.ngalagena} Soal`;
            document.getElementById('q-campur').innerText = `${data.questions.campur} Soal`;

            // 4. Distribusi Penguasaan & Donut Chart
            if (data.students.menguasai) {
                const m = data.students.menguasai;
                const c = data.students.cukup;
                const b = data.students.belum;

                document.getElementById('donut-total-students').innerText = data.students.total;
                document.getElementById('stat-menguasai-count').innerText = m.count;
                document.getElementById('stat-menguasai-pct').innerText = `(${m.pct}%)`;
                document.getElementById('stat-cukup-count').innerText = c.count;
                document.getElementById('stat-cukup-pct').innerText = `(${c.pct}%)`;
                document.getElementById('stat-belum-count').innerText = b.count;
                document.getElementById('stat-belum-pct').innerText = `(${b.pct}%)`;

                const p1 = m.pct;
                const p2 = m.pct + c.pct;
                document.getElementById('donut-chart-container').style.background = 
                    `conic-gradient(#248249 0% ${p1}%, #EAB308 ${p1}% ${p2}%, #D9534F ${p2}% 100%)`;
            }

            // 5. Rata-rata Penguasaan per Kategori Aksara
            if (data.category_mastery) {
                const cm = data.category_mastery;
                document.getElementById('cat-swara-pct').innerText = `${cm.swara}%`;
                document.getElementById('cat-swara-bar').style.width = `${cm.swara}%`;

                document.getElementById('cat-ngalagena-pct').innerText = `${cm.ngalagena}%`;
                document.getElementById('cat-ngalagena-bar').style.width = `${cm.ngalagena}%`;

                document.getElementById('cat-rarangken-pct').innerText = `${cm.rarangken}%`;
                document.getElementById('cat-rarangken-bar').style.width = `${cm.rarangken}%`;

                document.getElementById('cat-total-logs').innerText = cm.total_logs;
                document.getElementById('cat-overall-acc').innerText = `${cm.overall_accuracy}%`;
            }

            // 6. Sesi Terbaru (Real-Time)
            const sessionsContainer = document.getElementById('recent-sessions-list');
            const recentSessions = data.recent_sessions || [];
            if (recentSessions.length === 0) {
                sessionsContainer.innerHTML = `<p class="text-xs text-slate-400 py-6 text-center">Belum ada sesi evaluasi yang tercatat.</p>`;
            } else {
                sessionsContainer.innerHTML = recentSessions.map(s => {
                    let badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                    if (s.status === 'Menguasai') {
                        badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    } else if (s.status === 'Cukup Menguasai') {
                        badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    } else if (s.status === 'Berlangsung') {
                        badgeClass = 'bg-sky-50 text-sky-700 border-sky-200';
                    }

                    return `
                        <div class="flex items-center justify-between pt-3.5 first:pt-0 gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0">${escapeHtml(s.initials)}</div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate">
                                        ${escapeHtml(s.name)}
                                        <span class="font-normal text-slate-500 text-[11px] ml-1">${escapeHtml(s.class)}</span>
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-bold">${escapeHtml(s.mode)}</span>
                                    </p>
                                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">
                                        ${escapeHtml(s.time)} • Kata: <strong class="text-slate-700">"${escapeHtml(s.word)}"</strong>
                                        ${s.aksara ? `<span class="font-sundanese text-indigo-700 ml-1">${escapeHtml(s.aksara)}</span>` : ''}
                                    </p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full border ${badgeClass} text-[10px] font-bold">${escapeHtml(s.status)}</span>
                                <p class="text-[10px] text-slate-400 mt-1 font-mono">Skor: ${escapeHtml(s.score)}${s.duration ? ' • ' + escapeHtml(s.duration) : ''}</p>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            // 7. Siswa yang Perlu Latihan (Real-Time)
            const remedialContainer = document.getElementById('remedial-students-list');
            const remedialStudents = data.remedial_students || [];
            if (remedialStudents.length === 0) {
                remedialContainer.innerHTML = `<p class="text-xs text-emerald-600 py-6 text-center font-medium">Seluruh siswa telah mencapai kategori Menguasai!</p>`;
            } else {
                remedialContainer.innerHTML = remedialStudents.map(st => {
                    const isCukup = st.mastery_status === 'cukup';
                    const badgeStyle = isCukup
                        ? 'bg-amber-50 text-amber-700 border-amber-200'
                        : 'bg-rose-50 text-rose-700 border-rose-200';

                    return `
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/60 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 font-bold text-[11px] flex items-center justify-center shrink-0">${escapeHtml(st.initials)}</div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate">${escapeHtml(st.name)} <span class="font-normal text-slate-400 text-[10px]">${escapeHtml(st.class)}</span></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">Perlu Penguatan: <span class="font-semibold text-amber-700">${escapeHtml(st.focus)}</span></p>
                                </div>
                            </div>
                            <span class="px-2 py-1 rounded-lg border ${badgeStyle} text-[10px] font-bold shrink-0">${escapeHtml(st.status_label)}</span>
                        </div>
                    `;
                }).join('');
            }

        } catch (e) {
            console.error('❌ Terjadi kesalahan jaringan:', e);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshDashboardBoardCard();
        setInterval(refreshDashboardBoardCard, 1500);

        loadDashboardSummary();
        // Sinkronisasi otomatis setiap 5 detik agar hasil Smart Board langsung muncul di Dashboard
        setInterval(loadDashboardSummary, 5000);
    });
</script>
@endpush