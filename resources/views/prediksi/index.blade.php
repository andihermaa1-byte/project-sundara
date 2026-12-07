@extends('layouts.app')

@section('title', 'Prediksi AI — Adaptive Knowledge Tracing')

@section('content')
    <!-- HEADER -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-1">
                <span>✦</span> ADAPTIVE KNOWLEDGE TRACING • RANDOM FOREST CLASSIFIER
            </span>
            <h1 class="text-2xl sm:text-[26px] font-bold text-slate-900 tracking-tight">
                Prediksi Penguasaan & Rekomendasi Adaptif
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Pemodelan probabilistik tingkat penguasaan Aksara Sunda (Swara, Ngalagena, Rarangkén) menggunakan algoritma Random Forest.
            </p>
        </div>

        <button type="button" id="btn-retrain-rf" onclick="retrainRandomForest()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#101F36] text-white text-xs font-semibold shadow-2xs self-start lg:self-auto transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <span>Latih Ulang Model (Retrain RF)</span>
        </button>
    </div>

    <!-- ALERT STATUS RETRAIN -->
    <div id="rf-alert-banner" class="hidden mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-xs font-semibold text-emerald-800">
    </div>

    <!-- 4 KARTU METRIK MODEL RANDOM FOREST -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Akurasi Validasi Model (5-Fold CV)</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span id="rf-cv-accuracy" class="text-3xl font-bold text-indigo-600">-</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-500">Random Forest (120 Decision Trees)</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Siswa Teranalisis Model</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span id="rf-evaluated-students" class="text-3xl font-bold text-slate-900">-</span>
                <span class="text-xs text-slate-500">Siswa Aktif</span>
            </div>
            <p id="rf-training-samples" class="mt-2 text-[11px] text-slate-500">Dataset latih: - sampel</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Prediksi Siap Evaluasi Akhir</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span id="rf-ready-count" class="text-3xl font-bold text-emerald-600">-</span>
                <span class="text-xs text-slate-500">Siswa</span>
            </div>
            <p class="mt-2 text-[11px] text-emerald-600 font-medium">Probabilitas Menguasai tertinggi</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500">Faktor Paling Berpengaruh</span>
            <div class="mt-3">
                <span id="rf-top-feature" class="text-base font-bold text-slate-900 leading-snug block">-</span>
            </div>
            <p id="rf-top-feature-pct" class="mt-2 text-[11px] text-amber-700 font-semibold">Bobot Gini Importance: -</p>
        </div>
    </div>

    <!-- GRAFIK FEATURE IMPORTANCE RANDOM FOREST -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-2xs mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Feature Importance (Bobot Keputusan Random Forest)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Tingkat pengaruh setiap variabel interaksi Smart Board dalam menentukan status penguasaan siswa</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold self-start">
                Scikit-Learn RandomForestClassifier
            </span>
        </div>

        <div id="rf-feature-importance-list" class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
            <p class="text-xs text-slate-400">Menghitung bobot fitur model...</p>
        </div>
    </div>

    <!-- TABEL HASIL KNOWLEDGE TRACING PER SISWA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Hasil Pelacakan Pengetahuan Siswa (Knowledge Tracing)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Distribusi probabilitas penguasaan dan rekomendasi level materi adaptif berikutnya</p>
            </div>

            <div class="flex items-center gap-2">
                <select id="rf-filter-history" onchange="renderPredictionsTable()"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 focus:border-indigo-500 focus:outline-none">
                    <option value="evaluated">Sudah Punya Riwayat Sesi</option>
                    <option value="all">Semua Siswa</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Siswa & Kelas</th>
                        <th class="py-3.5 px-4">Akurasi Unit (S / N / R)</th>
                        <th class="py-3.5 px-4">Prediksi Random Forest</th>
                        <th class="py-3.5 px-4">Probabilitas Kelas</th>
                        <th class="py-3.5 px-5">Rekomendasi Adaptif</th>
                    </tr>
                </thead>
                <tbody id="rf-predictions-tbody" class="divide-y divide-slate-100 text-xs">
                    <tr>
                        <td colspan="5" class="py-10 text-center text-slate-400">Menjalankan inferensi Random Forest...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const authToken = localStorage.getItem('sso_token') || localStorage.getItem('token');
    let allPredictionsData = [];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function fetchPredictions(endpoint = '/api/predictions', method = 'GET') {
        const res = await fetch(endpoint, {
            method,
            headers: {
                'Authorization': 'Bearer ' + authToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
        });
        const json = await res.json();
        if (!res.ok) {
            throw new Error(json.message || 'Gagal menjalankan model Random Forest.');
        }
        return json;
    }

    async function loadPredictions() {
        try {
            const data = await fetchPredictions('/api/predictions', 'GET');
            applyPredictionResponse(data);
        } catch (err) {
            document.getElementById('rf-predictions-tbody').innerHTML = `
                <tr>
                    <td colspan="5" class="py-8 text-center text-rose-600 font-semibold">${escapeHtml(err.message)}</td>
                </tr>
            `;
        }
    }

    async function retrainRandomForest() {
        const btn = document.getElementById('btn-retrain-rf');
        const alertBanner = document.getElementById('rf-alert-banner');
        btn.disabled = true;
        btn.classList.add('opacity-60');
        btn.querySelector('span').textContent = 'Melatih Ulang Model...';

        try {
            const data = await fetchPredictions('/api/predictions/retrain', 'POST');
            applyPredictionResponse(data);
            alertBanner.textContent = `✓ Model Random Forest berhasil dilatih ulang menggunakan ${data.model_metrics?.total_training_samples || 0} sampel data! Status siswa telah disinkronkan.`;
            alertBanner.classList.remove('hidden');
            setTimeout(() => alertBanner.classList.add('hidden'), 5000);
        } catch (err) {
            alert(err.message);
        } finally {
            btn.disabled = false;
            btn.classList.remove('opacity-60');
            btn.querySelector('span').textContent = 'Latih Ulang Model (Retrain RF)';
        }
    }

    function applyPredictionResponse(data) {
        const metrics = data.model_metrics || {};
        const importances = data.feature_importances || [];
        allPredictionsData = data.predictions || [];

        const evaluatedList = allPredictionsData.filter(p => p.has_history);
        const readyCount = evaluatedList.filter(p => p.predicted_status === 'menguasai').length;

        document.getElementById('rf-cv-accuracy').textContent = `${metrics.cv_accuracy ?? 0}%`;
        document.getElementById('rf-evaluated-students').textContent = evaluatedList.length;
        document.getElementById('rf-training-samples').textContent =
            `Dataset latih: ${metrics.total_training_samples ?? 0} sampel (${metrics.real_students_trained ?? 0} siswa riil)`;
        document.getElementById('rf-ready-count').textContent = readyCount;

        if (importances.length > 0) {
            document.getElementById('rf-top-feature').textContent = importances[0].label;
            document.getElementById('rf-top-feature-pct').textContent = `Bobot Gini Importance: ${importances[0].importance_pct}%`;
        }

        // Render Feature Importance
        const fiContainer = document.getElementById('rf-feature-importance-list');
        fiContainer.innerHTML = importances.map((fi, idx) => `
            <div>
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="font-semibold text-slate-700">${idx + 1}. ${escapeHtml(fi.label)}</span>
                    <span class="font-bold text-indigo-700">${fi.importance_pct}%</span>
                </div>
                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: ${Math.min(100, fi.importance_pct * 2.5)}%"></div>
                </div>
            </div>
        `).join('');

        renderPredictionsTable();
    }

    function renderPredictionsTable() {
        const filter = document.getElementById('rf-filter-history').value;
        const rows = filter === 'evaluated'
            ? allPredictionsData.filter(p => p.has_history)
            : allPredictionsData;

        const tbody = document.getElementById('rf-predictions-tbody');
        if (rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="py-10 text-center text-slate-400">
                        Belum ada siswa yang memiliki riwayat sesi evaluasi. Ubah filter ke "Semua Siswa" untuk melihat seluruh daftar.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = rows.map(r => {
            let badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
            let statusText = 'Belum Menguasai';
            if (r.predicted_status === 'menguasai') {
                badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                statusText = 'Menguasai';
            } else if (r.predicted_status === 'cukup') {
                badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                statusText = 'Cukup Menguasai';
            }

            const probs = r.probabilities || { belum: 0, cukup: 0, menguasai: 0 };

            return `
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-4 px-5">
                        <div class="font-bold text-slate-900">${escapeHtml(r.student_name)}</div>
                        <div class="text-[11px] text-slate-500">Kelas ${escapeHtml(r.class_name)} • ${r.total_sessions} Sesi</div>
                    </td>
                    <td class="py-4 px-4">
                        ${r.has_history ? `
                            <div class="flex flex-wrap gap-1.5 text-[11px] font-mono">
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">Swara: ${r.acc_swara}%</span>
                                <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-semibold">Ngalagena: ${r.acc_ngalagena}%</span>
                                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-semibold">Rarangkén: ${r.acc_rarangken}%</span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-1">Kecepatan: ${r.avg_duration_per_q} dtk/soal • Error: ${r.error_rate}%</div>
                        ` : '<span class="text-slate-400 italic">Belum ada data log</span>'}
                    </td>
                    <td class="py-4 px-4">
                        <span class="inline-flex px-2.5 py-1 rounded-full border ${badgeClass} text-[10px] font-bold">
                            ${statusText}
                        </span>
                        ${r.has_history ? `<div class="text-[10px] text-slate-500 mt-1 font-mono">Confidence: ${r.confidence_pct}%</div>` : ''}
                    </td>
                    <td class="py-4 px-4 w-48">
                        ${r.has_history ? `
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden flex">
                                <div class="bg-emerald-500 h-full" style="width: ${probs.menguasai}%" title="Menguasai: ${probs.menguasai}%"></div>
                                <div class="bg-amber-400 h-full" style="width: ${probs.cukup}%" title="Cukup: ${probs.cukup}%"></div>
                                <div class="bg-rose-500 h-full" style="width: ${probs.belum}%" title="Belum: ${probs.belum}%"></div>
                            </div>
                            <div class="flex justify-between text-[10px] text-slate-500 mt-1 font-mono">
                                <span class="text-emerald-700">M:${probs.menguasai}%</span>
                                <span class="text-amber-700">C:${probs.cukup}%</span>
                                <span class="text-rose-700">B:${probs.belum}%</span>
                            </div>
                        ` : '-'}
                    </td>
                    <td class="py-4 px-5">
                        <span class="inline-flex px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 text-[10px] font-bold">
                            Level Berikutnya: ${escapeHtml(r.recommended_level)}
                        </span>
                        <p class="text-[11px] text-slate-500 mt-1 leading-snug">${escapeHtml(r.recommendation_note)}</p>
                    </td>
                </tr>
            `;
        }).join('');
    }

    document.addEventListener('DOMContentLoaded', loadPredictions);
</script>
@endpush