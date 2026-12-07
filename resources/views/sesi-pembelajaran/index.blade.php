@extends('layouts.app')

@section('title', 'Mulai Sesi Pembelajaran — SUNDARA')

@section('content')
<div class="space-y-6" id="sundara-session-app">
    {{-- Header Halaman --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-[11px] font-bold tracking-wider uppercase text-amber-600">
                <span>((&bull;))</span>
                <span>INTEGRASI PERANGKAT RFID</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Mulai Sesi Pembelajaran</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Konfigurasi dan inisialisasi sesi interaktif asesmen ortografi Aksara Sunda dengan RFID Smart Board.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ url('/smart-board') }}"
               target="_blank"
               rel="noopener"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs sm:text-sm transition shadow-xs">
                <span>&#8599;</span>
                <span>Buka Layar Smart Board</span>
            </a>
        </div>
    </div>

    {{-- Alert Notifikasi --}}
    <div id="portal-alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    {{-- Banner Sesi Aktif Sedang Berjalan --}}
    <div id="active-session-banner"
         class="{{ $activeSession ? '' : 'hidden' }} bg-emerald-50/80 border border-emerald-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-100/80 flex items-center justify-center shrink-0">
                <span class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></span>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-900 text-sm">Sesi Aktif Sedang Berjalan</span>
                    <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-100 text-emerald-700">
                        Live Monitor
                    </span>
                </div>
                <p id="banner-session-text" class="text-xs text-slate-600 mt-0.5">
                    @if($activeSession)
                        Sesi observasi aktif sedang berlangsung untuk
                        <strong>{{ $activeSession->student?->name }}</strong>
                        (NISN: {{ $activeSession->student?->nisn ?? '-' }}) &mdash; {{ $activeSession->student?->classRoom?->name ?? '-' }}.
                    @endif
                </p>
            </div>
        </div>
        <button type="button" id="btn-open-monitoring"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0F2342] hover:bg-slate-800 text-white text-xs font-bold transition shadow-xs">
            <span>&#128421;</span>
            <span>Lihat Monitoring &rarr;</span>
        </button>
    </div>

    {{-- Banner Ringkasan Sesi Baru Saja Selesai --}}
    <div id="completed-summary-card"
         class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 text-emerald-800 mb-1">
                    Sesi Terakhir Selesai
                </span>
                <h2 id="sum-title" class="text-base font-extrabold text-slate-900">Ringkasan Hasil Sesi</h2>
                <p id="sum-meta" class="text-xs text-slate-600 mt-0.5">-</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-center">
                    <div class="text-[10px] font-semibold text-slate-400 uppercase">Akurasi</div>
                    <div id="sum-accuracy" class="text-base font-extrabold text-sky-600">0%</div>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-center">
                    <div class="text-[10px] font-semibold text-slate-400 uppercase">Benar</div>
                    <div id="sum-benar" class="text-base font-extrabold text-emerald-600">0</div>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-center">
                    <div class="text-[10px] font-semibold text-slate-400 uppercase">Salah</div>
                    <div id="sum-salah" class="text-base font-extrabold text-rose-600">0</div>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-center">
                    <div class="text-[10px] font-semibold text-slate-400 uppercase">Percobaan</div>
                    <div id="sum-percobaan" class="text-base font-extrabold text-slate-800">0</div>
                </div>
                <button type="button"
                        onclick="dismissCompletedSummary()"
                        class="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-white transition"
                        title="Tutup ringkasan">
                    &#10005;
                </button>
            </div>
        </div>
    </div>

    {{-- ==================== TAMPILAN 1: SETUP / MULAI SESI ==================== --}}
    <div id="setup-view" class="{{ $activeSession ? 'hidden' : '' }} grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri: Langkah 1–3 --}}
        <div class="lg:col-span-8 space-y-5">
            {{-- Langkah 1: Pilih Kelas --}}
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-lg bg-[#0F2342] text-white text-xs font-bold flex items-center justify-center">1</span>
                        <h2 class="font-bold text-slate-900 text-base">Langkah 1: Pilih Kelas</h2>
                    </div>
                    <span class="text-xs text-slate-400">Tingkat Menengah Pertama</span>
                </div>

                <label for="select-class" class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Daftar Rombel Tersedia
                </label>
                <select id="select-class"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900/15">
                    <option value="">Semua Kelas / Rombel</option>
                    @foreach($classes as $classRoom)
                        <option value="{{ $classRoom->id }}" data-name="{{ $classRoom->name }}">
                            {{ $classRoom->name }} ({{ $classRoom->students_count ?? 0 }} Siswa)
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-2">
                    Data siswa akan otomatis dimuat sesuai kurikulum muatan lokal Jawa Barat.
                </p>
            </div>

            {{-- Langkah 2: Pilih Siswa --}}
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-lg bg-[#0F2342] text-white text-xs font-bold flex items-center justify-center">2</span>
                        <h2 class="font-bold text-slate-900 text-base">Langkah 2: Pilih Siswa</h2>
                    </div>
                    <span class="text-xs text-slate-400">Maksimal 1 Siswa / Papan</span>
                </div>

                <div class="relative mb-3.5">
                    <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z"/>
                        </svg>
                    </span>
                    <input type="text" id="search-student" placeholder="Cari nama siswa atau NISN..."
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/60 pl-10 pr-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/15">
                </div>

                <div id="student-list" class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                    @forelse($students as $student)
                        @php
                            $mastery = $student->mastery_status ?? $student->status ?? 'Cukup Menguasai';
                            $badgeClass = match(strtolower((string) $mastery)) {
                                'menguasai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'belum menguasai', 'belum' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <label class="student-item flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/40 hover:border-slate-400 cursor-pointer transition"
                               data-class-id="{{ $student->class_room_id }}"
                               data-search="{{ strtolower($student->name . ' ' . ($student->nisn ?? '')) }}"
                               data-name="{{ $student->name }}"
                               data-nisn="{{ $student->nisn ?? '-' }}"
                               data-mastery="{{ $mastery }}"
                               data-class-name="{{ $student->classRoom?->name ?? '-' }}">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <input type="radio" name="student_id" value="{{ $student->id }}"
                                       class="student-radio w-4 h-4 text-[#0F2342] focus:ring-[#0F2342]">
                                <div class="truncate">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-slate-900 truncate">{{ $student->name }}</span>
                                        @if(!empty($student->sundanese_name))
                                            <span class="text-xs text-slate-400" style="font-family: 'Noto Sans Sundanese', sans-serif;">
                                                {{ $student->sundanese_name }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        NISN: {{ $student->nisn ?? '-' }}
                                    </div>
                                </div>
                            </div>
                            <span class="shrink-0 px-2.5 py-1 text-[11px] font-semibold rounded-lg border {{ $badgeClass }}">
                                {{ $mastery }}
                            </span>
                        </label>
                    @empty
                        <p id="empty-student-placeholder" class="text-xs text-slate-400 text-center py-6">Belum ada data siswa terdaftar.</p>
                    @endforelse
                </div>
            </div>

            {{-- Langkah 3: Pilih Mode --}}
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-lg bg-[#0F2342] text-white text-xs font-bold flex items-center justify-center">3</span>
                        <h2 class="font-bold text-slate-900 text-base">Langkah 3: Pilih Mode</h2>
                    </div>
                    <span class="text-xs text-slate-400">Tipe Pelaksanaan Sesi</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-2">Mode Pembelajaran</label>
                    <div class="grid grid-cols-2 gap-1.5 p-1.5 rounded-xl bg-slate-100 border border-slate-200/70">
                        <button type="button" data-mode="latihan"
                                class="mode-btn py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition bg-[#0F2342] text-white shadow-xs">
                            <span>&#127891;</span>
                            <span>Latihan</span>
                        </button>
                        <button type="button" data-mode="ujian"
                                class="mode-btn py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition text-slate-600 hover:text-slate-900">
                            <span>&#128203;</span>
                            <span>Ujian</span>
                        </button>
                    </div>
                </div>

                {{-- Keterangan Mode Latihan --}}
                <div id="latihan-mode-panel" class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 text-xs text-slate-600 leading-relaxed">
                    Pada <strong>Mode Latihan</strong>, sistem otomatis menyesuaikan level dan soal berdasarkan riwayat penguasaan siswa. Siswa baru dimulai dari level <strong>Pengenalan</strong> dengan umpan balik langsung di papan.
                </div>

                {{-- Konfigurasi Khusus Mode Ujian (Level Materi + Stepper Jumlah Soal) --}}
                <div id="ujian-mode-panel" class="hidden space-y-3 pt-1">
                    <p class="text-xs text-slate-500">
                        Mode Ujian membutuhkan penentuan level spesifik serta jumlah soal yang akan diujikan.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="select-exam-level" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Level Materi
                            </label>
                            <select id="select-exam-level"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900/15">
                                @php
                                    $categories = \App\Models\Category::orderBy('id')->get();
                                @endphp
                                @if($categories->isNotEmpty())
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->name }}" {{ stripos($cat->name, 'ngalagena') !== false ? 'selected' : '' }}>
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                    <option value="Campur">Campur (Semua Materi)</option>
                                @else
                                    <option value="Pengenalan">Pengenalan</option>
                                    <option value="Ngalagena" selected>Ngalagena</option>
                                    <option value="Rarangkén">Rarangkén</option>
                                    <option value="Campur">Campur (Semua Materi)</option>
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jumlah Soal
                            </label>
                            <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                                <button type="button" id="btn-dec-questions"
                                        class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-700 font-bold text-base flex items-center justify-center transition">
                                    &minus;
                                </button>
                                <span id="exam-question-count-display" class="text-sm font-extrabold text-slate-900">
                                    10
                                </span>
                                <button type="button" id="btn-inc-questions"
                                        class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-700 font-bold text-base flex items-center justify-center transition">
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Langkah 4 Ringkasan Sesi --}}
        <div class="lg:col-span-4">
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs space-y-5 sticky top-6">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-[#0F2342] text-white text-xs font-bold flex items-center justify-center">4</span>
                    <h2 class="font-bold text-slate-900 text-base">Ringkasan Sesi</h2>
                </div>

                <div class="text-center py-1">
                    <div class="text-sm tracking-widest text-amber-600/80" style="font-family: 'Noto Sans Sundanese', sans-serif;">
                        &#9670; ᮞᮥᮔ᮪ᮓᮛ &#9670;
                    </div>
                </div>

                {{-- Detail Ringkasan --}}
                <div class="rounded-2xl bg-slate-50/80 border border-slate-200/70 p-4 space-y-3 text-xs">
                    <div class="flex justify-between items-start gap-2">
                        <span class="text-slate-400">Kelas Terpilih</span>
                        <span id="summary-class" class="font-bold text-slate-900 text-right">-</span>
                    </div>
                    <div class="flex justify-between items-start gap-2">
                        <span class="text-slate-400">Siswa Terpilih</span>
                        <div class="text-right">
                            <div id="summary-student" class="font-bold text-slate-900">Belum dipilih</div>
                            <div id="summary-nisn" class="text-[11px] text-slate-400 mt-0.5"></div>
                        </div>
                    </div>
                    <div class="flex justify-between items-start gap-2 pt-1 border-t border-slate-200/70">
                        <span class="text-slate-400 mt-0.5">Mode Sesi</span>
                        <div class="text-right">
                            <span id="summary-mode-badge"
                                  class="inline-block px-2.5 py-0.5 rounded-md bg-slate-200/80 text-slate-900 font-bold text-[11px]">
                                Latihan
                            </span>
                            <div id="summary-level-meta" class="text-[11px] text-slate-400 mt-1">
                                Level: Otomatis &bull; 10 Soal
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Status Perangkat --}}
                <div class="rounded-2xl bg-slate-50/80 border border-slate-200/70 p-3.5 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
                            <span>&#9881;</span>
                            <span>Status Perangkat</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Smart Board: Terhubung</span>
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                        <span>Port: Serial - USB0 (RFID Modul 16-Ch)</span>
                        <span class="font-semibold text-slate-600">Latensi: 14ms</span>
                    </div>
                </div>

                {{-- Kotak Informasi Sistem Otomatis --}}
                <div class="rounded-2xl bg-sky-50/80 border border-sky-200/70 p-3.5 flex items-start gap-2.5 text-xs text-slate-600 leading-relaxed">
                    <span class="w-4 h-4 rounded-full border border-slate-400 text-slate-600 text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">i</span>
                    <p>
                        Soal dan level dipilih otomatis oleh sistem berdasarkan kemampuan siswa. Siswa baru dimulai dari level Pengenalan (khusus mode Latihan).
                    </p>
                </div>

                {{-- Tombol Mulai Sesi --}}
                <button type="button" id="btn-start-session"
                        class="w-full py-3.5 px-4 rounded-xl bg-[#0F2342] hover:bg-slate-800 text-white text-sm font-bold flex items-center justify-center gap-2 transition shadow-sm disabled:opacity-50">
                    <span>&#9654;</span>
                    <span>Mulai Sesi</span>
                </button>

                {{-- 4x4 RFID Slot Matrix Visual --}}
                <div class="pt-1 text-center space-y-2">
                    <div class="grid grid-cols-4 gap-2">
                        <div class="py-1.5 rounded-lg bg-slate-100 text-slate-400 text-xs font-bold" style="font-family: 'Noto Sans Sundanese', sans-serif;">ᮊ</div>
                        <div class="py-1.5 rounded-lg bg-slate-100 text-slate-400 text-xs font-bold" style="font-family: 'Noto Sans Sundanese', sans-serif;">ᮌ</div>
                        <div class="py-1.5 rounded-lg bg-slate-100 text-slate-400 text-xs font-bold" style="font-family: 'Noto Sans Sundanese', sans-serif;">ᮔ</div>
                        <div class="py-1.5 rounded-lg bg-slate-100 text-slate-400 text-xs font-bold" style="font-family: 'Noto Sans Sundanese', sans-serif;">ᮞ</div>
                    </div>
                    <p class="text-[11px] text-slate-400">4x4 RFID Slot Matrix Siap Mengirim Sinyal</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== TAMPILAN 2: MONITORING SESI AKTIF ==================== --}}
    <div id="monitoring-view" class="{{ $activeSession ? '' : 'hidden' }} space-y-5">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div id="mon-avatar" class="w-11 h-11 rounded-xl bg-[#0F2342] text-white font-bold text-sm flex items-center justify-center shrink-0">
                    SN
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="mon-student-name" class="text-lg font-bold text-slate-900">Nama Siswa</h2>
                        <span id="mon-mode-badge" class="px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">
                            MODE LATIHAN
                        </span>
                    </div>
                    <p id="mon-class-name" class="text-xs text-slate-500 mt-0.5">-</p>
                    <div class="flex items-center gap-2.5 mt-2">
                        <span id="mon-progress-label" class="text-xs font-semibold text-slate-700">Soal 1 dari 1</span>
                        <div class="w-28 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div id="mon-progress-bar" class="h-full bg-[#0F2342] transition-all duration-300" style="width: 20%"></div>
                        </div>
                        <span id="mon-question-type-badge" class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-semibold">-</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="navigateSession('prev')" id="btn-prev-question"
                        class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 disabled:opacity-40 text-xs font-semibold text-slate-700">
                    &larr; Sebelumnya
                </button>
                <button type="button" onclick="navigateSession('next')" id="btn-next-question"
                        class="px-3.5 py-2 rounded-xl bg-[#0F2342] hover:bg-slate-800 text-white text-xs font-semibold">
                    Soal Berikutnya &rarr;
                </button>
                <button type="button" onclick="resetBoardSession()"
                        class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-semibold">
                    Reset Papan
                </button>
                <button type="button" onclick="finishSessionByTeacher()"
                        class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                    Akhiri Sesi
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-8 bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 id="mon-question-title" class="text-base font-bold text-slate-900">Soal Saat Ini</h3>
                        <p id="mon-prompt-text" class="text-xs text-slate-500 mt-0.5">-</p>
                    </div>
                    <span id="mon-completion-pill"
                          class="hidden px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                        &#10003; Susunan Lengkap
                    </span>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-xs font-semibold text-slate-700">Status Susunan Kartu di Papan Pintar</span>
                        <span class="text-[11px] text-slate-400">Sinkronisasi 2 detik</span>
                    </div>
                    <div id="mon-slots-container" class="grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                </div>

                <div class="rounded-xl bg-sky-50/80 border border-sky-100 p-3.5 text-xs text-slate-700">
                    <span class="font-bold text-slate-900">Keterangan Sesi:</span>
                    <span id="mon-instruction-text">Pantau susunan kartu siswa pada papan pintar secara real-time.</span>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-slate-900">Log Aktivitas Kartu RFID</h3>
                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 text-[10px] font-bold">&bull; Live</span>
                </div>
                <div id="mon-logs-list" class="space-y-2 max-h-80 overflow-y-auto pr-1">
                    <p class="text-xs text-slate-400 text-center py-6">Belum ada aktivitas tap kartu.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 flex items-center justify-between shadow-xs">
                <div>
                    <div class="text-xs font-semibold text-slate-500">Tap Benar</div>
                    <div id="metric-benar" class="text-2xl font-extrabold text-emerald-600 mt-1">0</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">&#10003;</div>
            </div>

            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 flex items-center justify-between shadow-xs">
                <div>
                    <div class="text-xs font-semibold text-slate-500">Tap Salah</div>
                    <div id="metric-salah" class="text-2xl font-extrabold text-rose-600 mt-1">0</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">&#10005;</div>
            </div>

            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 flex items-center justify-between shadow-xs">
                <div>
                    <div class="text-xs font-semibold text-slate-500">Total Percobaan</div>
                    <div id="metric-percobaan" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-bold">RFID</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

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

    let activeToken = getActiveAuthToken();
    if (activeToken) {
        syncTokenStorage(activeToken);
    }

    function buildApiHeaders() {
        const currentToken = getActiveAuthToken();
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            ...(currentToken ? { 'Authorization': `Bearer ${currentToken}` } : {}),
        };
    }

    let selectedMode = 'latihan';
    let examQuestionCount = 10;
    let dismissedSummaryId = null;
    let ownedClassIdSet = new Set();

    const selectClass = document.getElementById('select-class');
    const searchStudent = document.getElementById('search-student');
    const selectExamLevel = document.getElementById('select-exam-level');
    const studentListEl = document.getElementById('student-list');
    let studentItems = Array.from(document.querySelectorAll('.student-item'));
    let studentRadios = Array.from(document.querySelectorAll('.student-radio'));
    const modeBtns = Array.from(document.querySelectorAll('.mode-btn'));
    const setupView = document.getElementById('setup-view');
    const monitoringView = document.getElementById('monitoring-view');
    const bannerEl = document.getElementById('active-session-banner');
    const summaryCard = document.getElementById('completed-summary-card');

    function showAlert(message, type = 'info') {
        const box = document.getElementById('portal-alert');
        const styles = {
            success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
            error: 'border-rose-200 bg-rose-50 text-rose-800',
            info: 'border-sky-200 bg-sky-50 text-sky-800',
        };
        box.className = `rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold ${styles[type] || styles.info}`;
        box.textContent = message;
        box.classList.remove('hidden');
        clearTimeout(box._timer);
        box._timer = setTimeout(() => box.classList.add('hidden'), 5000);
    }

    function getMasteryBadgeClass(mastery) {
        const m = String(mastery || '').toLowerCase();
        if (m === 'menguasai') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        if (m === 'belum menguasai' || m === 'belum') return 'bg-rose-50 text-rose-700 border-rose-200';
        return 'bg-amber-50 text-amber-700 border-amber-200';
    }

    function bindStudentEvents() {
        studentItems = Array.from(document.querySelectorAll('.student-item'));
        studentRadios = Array.from(document.querySelectorAll('.student-radio'));
        studentRadios.forEach((r) => {
            r.removeEventListener('change', updateSummary);
            r.addEventListener('change', updateSummary);
        });
    }

    async function syncOwnedClassesAndStudents() {
        const token = getActiveAuthToken();
        if (!token) return;

        try {
            const headers = buildApiHeaders();
            const [clsRes, stuRes] = await Promise.all([
                fetch('/api/classes', { headers }),
                fetch('/api/students', { headers }),
            ]);

            if (!clsRes.ok || !stuRes.ok) return;

            const clsJson = await clsRes.json();
            const stuJson = await stuRes.json();

            const classesData = Array.isArray(clsJson?.data)
                ? clsJson.data
                : (Array.isArray(clsJson?.data?.classes) ? clsJson.data.classes : []);

            const studentsData = Array.isArray(stuJson?.data)
                ? stuJson.data
                : (Array.isArray(stuJson?.data?.students) ? stuJson.data.students : []);

            ownedClassIdSet = new Set(classesData.map((c) => String(c.id)));

            const previousClassVal = selectClass?.value || '';

            if (selectClass && classesData.length > 0) {
                selectClass.innerHTML = '<option value="">Semua Kelas / Rombel</option>' + classesData.map((c) => {
                    const count = c.students_count ?? (Array.isArray(c.students) ? c.students.length : 0);
                    return `<option value="${escapeHtml(c.id)}" data-name="${escapeHtml(c.name)}">${escapeHtml(c.name)} (${escapeHtml(count)} Siswa)</option>`;
                }).join('');

                if (previousClassVal && Array.from(selectClass.options).some((o) => o.value === previousClassVal)) {
                    selectClass.value = previousClassVal;
                }
            }

            if (studentListEl) {
                if (studentsData.length === 0) {
                    studentListEl.innerHTML = '<p id="empty-student-placeholder" class="text-xs text-slate-400 text-center py-6">Belum ada data siswa terdaftar.</p>';
                } else {
                    const classMap = new Map(classesData.map((c) => [String(c.id), c.name]));

                    studentListEl.innerHTML = studentsData.map((s) => {
                        const mastery = s.mastery_status || s.status || 'Cukup Menguasai';
                        const badgeClass = getMasteryBadgeClass(mastery);
                        const classId = s.class_room_id ?? s.class_id ?? '';
                        const className = s.class_room?.name || s.classRoom?.name || classMap.get(String(classId)) || '-';
                        const nisn = s.nisn || '-';
                        const sundaneseName = s.sundanese_name
                            ? `<span class="text-xs text-slate-400" style="font-family: 'Noto Sans Sundanese', sans-serif;">${escapeHtml(s.sundanese_name)}</span>`
                            : '';

                        return `
                            <label class="student-item flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/40 hover:border-slate-400 cursor-pointer transition"
                                   data-class-id="${escapeHtml(classId)}"
                                   data-search="${escapeHtml(String(s.name || '').toLowerCase() + ' ' + String(nisn).toLowerCase())}"
                                   data-name="${escapeHtml(s.name || '-')}"
                                   data-nisn="${escapeHtml(nisn)}"
                                   data-mastery="${escapeHtml(mastery)}"
                                   data-class-name="${escapeHtml(className)}">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <input type="radio" name="student_id" value="${escapeHtml(s.id)}"
                                           class="student-radio w-4 h-4 text-[#0F2342] focus:ring-[#0F2342]">
                                    <div class="truncate">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-bold text-slate-900 truncate">${escapeHtml(s.name || '-')}</span>
                                            ${sundaneseName}
                                        </div>
                                        <div class="text-xs text-slate-400 mt-0.5">
                                            NISN: ${escapeHtml(nisn)}
                                        </div>
                                    </div>
                                </div>
                                <span class="shrink-0 px-2.5 py-1 text-[11px] font-semibold rounded-lg border ${badgeClass}">
                                    ${escapeHtml(mastery)}
                                </span>
                            </label>
                        `;
                    }).join('');
                }
            }

            bindStudentEvents();
            filterStudents();
            updateSummary();
        } catch (err) {
            // Abaikan jika sinkronisasi awal gagal sementara
        }
    }

    function filterStudents() {
        const classId = selectClass?.value || '';
        const keyword = (searchStudent?.value || '').trim().toLowerCase();
        const optionIds = Array.from(selectClass?.options || [])
            .map((opt) => String(opt.value))
            .filter(Boolean);
        const allowedClassIds = ownedClassIdSet.size > 0 ? ownedClassIdSet : new Set(optionIds);

        studentItems.forEach((item) => {
            const itemClassId = String(item.dataset.classId || '');
            const inOwnedClasses = !classId ? allowedClassIds.has(itemClassId) : (itemClassId === String(classId));
            const matchSearch = !keyword || (item.dataset.search || '').includes(keyword);
            item.classList.toggle('hidden', !(inOwnedClasses && matchSearch));
        });

        const opt = selectClass?.selectedOptions?.[0];
        document.getElementById('summary-class').textContent = classId && opt
            ? (opt.dataset.name || opt.textContent.trim())
            : (allowedClassIds.size > 0 ? 'Semua Kelas' : '-');
    }

    function detectAutoLevel(masteryText) {
        const m = String(masteryText || '').toLowerCase();
        if (m === 'menguasai') return 'Campur';
        if (m === 'cukup menguasai' || m === 'cukup') return 'Ngalagena';
        return 'Pengenalan';
    }

    function updateSummary() {
        const checkedStudent = studentRadios.find((r) => r.checked);
        const item = checkedStudent ? checkedStudent.closest('.student-item') : null;

        studentItems.forEach((el) => {
            const isSelected = el === item;
            el.classList.toggle('border-[#0F2342]', isSelected);
            el.classList.toggle('bg-sky-50/40', isSelected);
        });

        document.getElementById('summary-student').textContent = item ? item.dataset.name : 'Belum dipilih';
        document.getElementById('summary-nisn').textContent = item ? `(NISN: ${item.dataset.nisn})` : '';

        if (item && item.dataset.className && (!selectClass || !selectClass.value)) {
            document.getElementById('summary-class').textContent = item.dataset.className;
        }

        const modeBadge = document.getElementById('summary-mode-badge');
        const levelMeta = document.getElementById('summary-level-meta');

        if (selectedMode === 'ujian') {
            modeBadge.textContent = 'Ujian';
            modeBadge.className = 'inline-block px-2.5 py-0.5 rounded-md bg-slate-200/90 text-slate-900 font-bold text-[11px]';
            const lvl = selectExamLevel?.value || 'Ngalagena';
            levelMeta.textContent = `Level: ${lvl} • ${examQuestionCount} Soal`;
        } else {
            modeBadge.textContent = 'Latihan';
            modeBadge.className = 'inline-block px-2.5 py-0.5 rounded-md bg-sky-100 text-sky-900 font-bold text-[11px]';
            const autoLvl = item ? detectAutoLevel(item.dataset.mastery) : 'Pengenalan';
            levelMeta.textContent = `Level: ${autoLvl} • Otomatis`;
        }
    }

    window.dismissCompletedSummary = function () {
        dismissedSummaryId = summaryCard.dataset.sessionId || null;
        summaryCard.classList.add('hidden');
    };

    modeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            selectedMode = btn.dataset.mode;
            modeBtns.forEach((b) => {
                const active = b.dataset.mode === selectedMode;
                b.className = active
                    ? 'mode-btn py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition bg-[#0F2342] text-white shadow-xs'
                    : 'mode-btn py-2.5 px-4 rounded-lg text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition text-slate-600 hover:text-slate-900';
            });

            document.getElementById('latihan-mode-panel').classList.toggle('hidden', selectedMode !== 'latihan');
            document.getElementById('ujian-mode-panel').classList.toggle('hidden', selectedMode !== 'ujian');
            updateSummary();
        });
    });

    document.getElementById('btn-dec-questions')?.addEventListener('click', () => {
        examQuestionCount = Math.max(1, examQuestionCount - 1);
        document.getElementById('exam-question-count-display').textContent = String(examQuestionCount);
        updateSummary();
    });

    document.getElementById('btn-inc-questions')?.addEventListener('click', () => {
        examQuestionCount = Math.min(30, examQuestionCount + 1);
        document.getElementById('exam-question-count-display').textContent = String(examQuestionCount);
        updateSummary();
    });

    selectExamLevel?.addEventListener('change', updateSummary);
    selectClass?.addEventListener('change', filterStudents);
    searchStudent?.addEventListener('input', filterStudents);
    bindStudentEvents();

    document.getElementById('btn-open-monitoring')?.addEventListener('click', () => {
        setupView.classList.add('hidden');
        monitoringView.classList.remove('hidden');
        fetchCurrentSession();
    });

    async function apiCall(url, method = 'GET', body = null) {
        const opts = { method, headers: buildApiHeaders() };
        if (body) opts.body = JSON.stringify(body);
        const res = await fetch(url, opts);
        let data = {};
        try {
            data = await res.json();
        } catch (e) {
            data = {};
        }
        if (!res.ok) {
            const detail = data?.message || `Gagal memproses permintaan (HTTP ${res.status}).`;
            throw new Error(detail);
        }
        return data;
    }

    document.getElementById('btn-start-session')?.addEventListener('click', async () => {
        const checkedStudent = studentRadios.find((r) => r.checked);
        const studentItem = checkedStudent ? checkedStudent.closest('.student-item') : null;

        if (!checkedStudent) {
            showAlert('Pilih siswa terlebih dahulu pada Langkah 2.', 'error');
            return;
        }

        const btn = document.getElementById('btn-start-session');
        btn.disabled = true;

        try {
            const payload = {
                student_id: Number(checkedStudent.value),
                mode: selectedMode,
                level: selectedMode === 'ujian'
                    ? (selectExamLevel?.value || 'Ngalagena')
                    : detectAutoLevel(studentItem?.dataset.mastery),
                total_questions: selectedMode === 'ujian' ? examQuestionCount : 10,
            };

            const data = await apiCall('/api/session/start', 'POST', payload);
            applyState(data);

            window.location.href = "{{ url('/smart-board') }}";
        } catch (err) {
            showAlert(err.message, 'error');
            btn.disabled = false;
        }
    });

    window.navigateSession = async function (direction) {
        try {
            const data = await apiCall('/api/session/navigate', 'POST', { direction });
            applyState(data);
        } catch (err) {
            showAlert(err.message, 'error');
        }
    };

    window.resetBoardSession = async function () {
        try {
            const data = await apiCall('/api/session/reset-board', 'POST');
            showAlert('Susunan kartu di papan telah di-reset.', 'info');
            applyState(data);
        } catch (err) {
            showAlert(err.message, 'error');
        }
    };

    window.finishSessionByTeacher = async function () {
        if (!confirm('Akhiri sesi pembelajaran saat ini?')) return;
        try {
            const data = await apiCall('/api/session/finish', 'POST', { ended_by: 'guru' });
            showAlert('Sesi pembelajaran telah diakhiri.', 'success');
            applyState(data);
        } catch (err) {
            showAlert(err.message, 'error');
        }
    };

    async function fetchCurrentSession() {
        try {
            const data = await apiCall('/api/session/current');
            applyState(data);
        } catch (e) {
            // Abaikan error polling sementara
        }
    }

    function applyState(data) {
        if (data.has_active_session && data.session) {
            setupView.classList.add('hidden');
            bannerEl.classList.add('hidden');
            summaryCard.classList.add('hidden');
            monitoringView.classList.remove('hidden');
            renderMonitoring(data.session);
        } else {
            monitoringView.classList.add('hidden');
            bannerEl.classList.add('hidden');
            setupView.classList.remove('hidden');

            if (data.recently_completed && String(data.recently_completed.id) !== String(dismissedSummaryId)) {
                const sum = data.recently_completed;
                summaryCard.dataset.sessionId = sum.id;
                document.getElementById('sum-title').textContent =
                    `Hasil Sesi ${String(sum.mode || '').toUpperCase()} — ${sum.student_name || sum.class_name || 'Siswa'}`;
                document.getElementById('sum-meta').textContent =
                    `Selesai pukul ${sum.ended_at || '-'} • Total ${sum.total_questions} soal`;
                document.getElementById('sum-accuracy').textContent = `${sum.accuracy_percent ?? 0}%`;
                document.getElementById('sum-benar').textContent = String(sum.jumlah_benar ?? 0);
                document.getElementById('sum-salah').textContent = String(sum.jumlah_salah ?? 0);
                document.getElementById('sum-percobaan').textContent = String(sum.total_percobaan ?? 0);
                summaryCard.classList.remove('hidden');
            }
        }
    }

    function renderMonitoring(session) {
        const q = session.current_question || {};
        const metrics = session.metrics || {};
        const isExam = session.mode === 'ujian';

        const studentName = session.student_name || session.student?.name || 'Siswa';
        document.getElementById('mon-avatar').textContent = studentName.slice(0, 2).toUpperCase();
        document.getElementById('mon-student-name').textContent = studentName;
        document.getElementById('mon-class-name').textContent =
            `${session.class_name || 'Kelas Umum'} • Level: ${session.level_label || 'Ngalagena'}`;

        const modeBadge = document.getElementById('mon-mode-badge');
        modeBadge.textContent = isExam ? 'MODE UJIAN' : 'MODE LATIHAN';
        modeBadge.className = isExam
            ? 'px-2.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold uppercase'
            : 'px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase';

        const qNum = (session.current_question_index ?? 0) + 1;
        const qTotal = session.total_questions ?? 1;
        const pct = Math.round((qNum / Math.max(1, qTotal)) * 100);

        document.getElementById('mon-progress-label').textContent = `Soal ${qNum} dari ${qTotal}`;
        document.getElementById('mon-progress-bar').style.width = `${pct}%`;
        document.getElementById('mon-question-type-badge').textContent =
            q.question_type === 'single' ? 'Pengenalan Tunggal' : `Susun Kata (${q.slot_count || 0} Kartu)`;

        document.getElementById('mon-question-title').textContent = q.title || q.word_target || 'Soal Aktif';
        document.getElementById('mon-prompt-text').textContent = q.prompt_text || '';
        document.getElementById('mon-instruction-text').textContent =
            session.instruction || 'Pantau susunan kartu siswa pada papan pintar secara real-time.';

        document.getElementById('metric-benar').textContent = String(metrics.jumlah_benar ?? 0);
        document.getElementById('metric-salah').textContent = String(metrics.jumlah_salah ?? 0);
        document.getElementById('metric-percobaan').textContent = String(metrics.total_percobaan ?? 0);

        document.getElementById('btn-prev-question').disabled = (session.current_question_index ?? 0) <= 0;
        document.getElementById('btn-next-question').textContent = session.is_last_question
            ? 'Selesaikan Sesi ✓'
            : 'Soal Berikutnya →';

        document.getElementById('mon-completion-pill').classList.toggle('hidden', !session.is_question_completed);

        const slotsContainer = document.getElementById('mon-slots-container');
        const slots = session.slots_status || [];
        slotsContainer.innerHTML = slots.map((slot, idx) => {
            const filled = slot.is_filled && slot.placed;
            const active = slot.is_active && !session.is_question_completed;

            let cardBorder = 'border-slate-200 bg-slate-50/60';
            if (filled) cardBorder = 'border-emerald-300 bg-emerald-50/60';
            else if (active) cardBorder = 'border-[#0F2342] bg-white ring-2 ring-slate-900/10';

            const mainChar = filled
                ? escapeHtml(slot.placed.label)
                : (slot.target?.label ? escapeHtml(slot.target.label) : '?');
            const subInfo = filled
                ? `${escapeHtml(slot.placed.latin || '')} (${escapeHtml(slot.placed.code)})`
                : (active ? 'Menunggu tap...' : `Slot #${idx + 1}`);

            return `
                <div class="rounded-xl border ${cardBorder} p-3 text-center transition">
                    <div class="text-[10px] font-bold uppercase text-slate-400">
                        Slot 0${idx + 1} ${filled ? '• Terisi' : (active ? '• Aktif' : '')}
                    </div>
                    <div class="text-2xl font-extrabold ${filled ? 'text-slate-900' : 'text-slate-400'} my-1.5"
                         style="font-family: 'Noto Sans Sundanese', sans-serif;">
                        ${mainChar}
                    </div>
                    <div class="text-[11px] text-slate-600 truncate">${subInfo}</div>
                </div>
            `;
        }).join('');

        const logsList = document.getElementById('mon-logs-list');
        const logs = session.logs || [];
        if (logs.length === 0) {
            logsList.innerHTML = '<p class="text-xs text-slate-400 text-center py-6">Belum ada aktivitas tap kartu.</p>';
        } else {
            logsList.innerHTML = logs.map((log) => {
                let dot = 'bg-sky-500';
                if (log.is_correct === true) dot = 'bg-emerald-500';
                if (log.is_correct === false) dot = 'bg-rose-500';

                return `
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-2.5 flex items-start gap-2.5 text-xs">
                        <span class="mt-1.5 w-2 h-2 rounded-full ${dot} shrink-0"></span>
                        <div class="flex-1 min-w-0">
                            <p class="text-slate-700 leading-snug">${escapeHtml(log.notes || '-')}</p>
                            <span class="text-[10px] font-mono text-slate-400">${escapeHtml(log.time_label || '')}</span>
                        </div>
                    </div>
                `;
            }).join('');
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    filterStudents();
    updateSummary();
    syncOwnedClassesAndStudents();
    fetchCurrentSession();
    setInterval(fetchCurrentSession, 2000);
})();
</script>
@endpush