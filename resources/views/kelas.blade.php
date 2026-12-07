@extends('layouts.app')

@section('title', 'Kelas')

@section('content')
    <!-- HEADER HALAMAN -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kelas</h1>

        <button onclick="openClassModal()"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#182B49] hover:bg-[#101F36] text-white text-xs font-semibold shadow-sm transition cursor-pointer self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Kelas</span>
        </button>
    </div>

    <!-- BANNER NOTIFIKASI -->
    <div id="class-alert" class="hidden mb-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800"></div>

    <!-- KONTAINER UTAMA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 sm:p-6">
        
        <!-- Bar Pencarian & Simulasi Kosong -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div class="relative w-full sm:max-w-xs">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text" id="search-class" oninput="filterClasses()" placeholder="Cari kelas..."
                    class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200/80 bg-slate-50/50 text-xs focus:outline-none focus:bg-white focus:border-[#182B49] transition">
            </div>

            <button onclick="toggleEmptySimulation()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/70 text-slate-600 text-xs font-semibold transition cursor-pointer self-start sm:self-auto">
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <span id="simulation-toggle-text">Simulasi Data Kosong</span>
            </button>
        </div>

        <!-- TABEL KELAS -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        <th class="py-3 px-4">Nama Kelas</th>
                        <th class="py-3 px-4">Jumlah Siswa</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="classes-tbody" class="divide-y divide-slate-100 text-xs">
                    <!-- Dinamis via JS -->
                </tbody>
            </table>
        </div>

        <!-- FOOTER TABEL -->
        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-500">
            <span id="footer-count">Menampilkan 0 kelas aktif</span>
            <span class="font-semibold text-slate-700">SUNDARA Hardware Sync Ready</span>
        </div>
    </div>

    <!-- MODAL TAMBAH / UBAH KELAS -->
    <div id="class-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h2 id="modal-title" class="text-base font-bold text-slate-900">Tambah Kelas Baru</h2>
                <button onclick="closeClassModal()" class="p-1 text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>

            <form id="form-class" class="space-y-4">
                <input type="hidden" id="class-id">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kelas</label>
                    <input type="text" id="class-name" placeholder="Contoh: IX-C" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-[#182B49]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun Ajaran</label>
                    <input type="text" id="class-year" value="2026/2027" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-[#182B49]">
                </div>

                <!-- IMPOR DATA SISWA OTOMATIS (HANYA SAAT TAMBAH KELAS BARU) -->
                <div id="import-students-wrapper" class="pt-1">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-700">
                            Impor Daftar Siswa <span class="text-slate-400 font-normal">(Opsional • Excel / CSV)</span>
                        </label>
                        <button type="button" onclick="downloadStudentTemplate()"
                            class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800 hover:underline cursor-pointer">
                            ⬇ Template CSV
                        </button>
                    </div>

                    <input type="file" id="class-student-file" accept=".xlsx,.xls,.csv,.txt"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-xl p-1.5 cursor-pointer">

                    <p class="mt-1.5 text-[11px] text-slate-400 leading-relaxed">
                        Sistem otomatis mengambil kolom <strong class="text-slate-600">NIS / NISN</strong> dan <strong class="text-slate-600">Nama</strong> lalu menyinkronkannya langsung ke menu Siswa.
                    </p>
                </div>

                <div id="class-error" class="hidden text-xs text-red-600 bg-red-50 p-2.5 rounded-lg border border-red-200"></div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeClassModal()"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btn-submit-class"
                        class="px-4 py-2 rounded-xl bg-[#182B49] hover:bg-[#101F36] text-white text-xs font-semibold cursor-pointer">
                        Simpan Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
<script>
    let rawClasses = [];
    let isSimulatingEmpty = false;

    function getAuthToken() {
        return localStorage.getItem('sso_token')
            || localStorage.getItem('token')
            || localStorage.getItem('auth_token')
            || '';
    }

    function getAuthHeaders(extra = {}) {
        const currentToken = getAuthToken();
        return {
            'Accept': 'application/json',
            ...(currentToken ? { 'Authorization': 'Bearer ' + currentToken } : {}),
            ...extra,
        };
    }

    function cleanStr(val) {
        return String(val ?? '')
            .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\uFFFD]/g, '')
            .trim();
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function loadClasses() {
        const errBox = document.getElementById('class-error');
        try {
            const res = await fetch('/api/classes', {
                headers: getAuthHeaders()
            });
            const json = await res.json().catch(() => ({}));

            if (!res.ok) {
                console.error('Gagal memuat kelas:', res.status, json);
                rawClasses = [];
                renderTable();
                if (errBox && res.status === 401) {
                    errBox.innerText = 'Sesi login tidak terdeteksi atau kedaluwarsa. Silakan login ulang.';
                    errBox.classList.remove('hidden');
                }
                return;
            }

            rawClasses = Array.isArray(json.data) ? json.data : [];
            if (errBox) errBox.classList.add('hidden');
            renderTable();
        } catch (e) {
            console.error('Gagal memuat kelas:', e);
        }
    }

    function renderTable() {
        const tbody = document.getElementById('classes-tbody');
        const footerCount = document.getElementById('footer-count');
        const searchTerm = (document.getElementById('search-class')?.value || '').toLowerCase();

        if (isSimulatingEmpty || rawClasses.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="py-12 text-center text-slate-400 font-medium">Belum ada kelas aktif terdaftar.</td></tr>`;
            footerCount.innerText = 'Menampilkan 0 kelas aktif';
            return;
        }

        const filtered = rawClasses.filter(c => String(c.name || '').toLowerCase().includes(searchTerm));

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="py-12 text-center text-slate-400 font-medium">Tidak ada kelas yang cocok dengan pencarian.</td></tr>`;
            footerCount.innerText = 'Menampilkan 0 kelas aktif';
            return;
        }

        tbody.innerHTML = filtered.map(cls => {
            const clsName = String(cls.name || '');
            const gradeText = clsName.includes('VII') ? 'Tingkat Pertama' : (clsName.includes('VIII') ? 'Tingkat Kedua' : 'Tingkat Lanjutan');
            const studentCount = cls.students_count ?? 0;

            return `
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#182B49] text-[#F59E0B] font-sundanese font-bold text-sm flex items-center justify-center shrink-0 shadow-2xs">
                                ᮞ
                            </div>
                            <div>
                                <a href="/siswa?class_id=${encodeURIComponent(cls.id)}" class="text-xs font-bold text-slate-900 hover:text-[#182B49] hover:underline">
                                    Kelas ${escapeHtml(clsName)}
                                </a>
                                <p class="text-[11px] text-slate-400 mt-0.5">${escapeHtml(gradeText)}</p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-100/80 border border-slate-200/60 text-slate-700 text-[11px] font-semibold">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            ${escapeHtml(studentCount)} Siswa
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-right space-x-3">
                        <button onclick="openClassModal(${Number(cls.id)}, '${escapeHtml(clsName)}', '${escapeHtml(cls.academic_year || '2026/2027')}')" 
                            class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 hover:text-[#182B49] transition cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Ubah
                        </button>
                        <button onclick="deleteClass(${Number(cls.id)}, '${escapeHtml(clsName)}')" 
                            class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 hover:text-red-700 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-red-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Hapus
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        footerCount.innerText = `Menampilkan ${filtered.length} kelas aktif`;
    }

    function filterClasses() {
        renderTable();
    }

    function toggleEmptySimulation() {
        isSimulatingEmpty = !isSimulatingEmpty;
        const btnText = document.getElementById('simulation-toggle-text');
        btnText.innerText = isSimulatingEmpty ? 'Keluar Simulasi' : 'Simulasi Data Kosong';
        renderTable();
    }

    function openClassModal(id = null, name = '', year = '2026/2027') {
        document.getElementById('class-error').classList.add('hidden');
        document.getElementById('modal-title').innerText = id ? 'Ubah Kelas' : 'Tambah Kelas Baru';
        document.getElementById('class-id').value = id || '';
        document.getElementById('class-name').value = name;
        document.getElementById('class-year').value = year;
        document.getElementById('class-student-file').value = '';

        const importWrapper = document.getElementById('import-students-wrapper');
        if (id) {
            importWrapper.classList.add('hidden');
        } else {
            importWrapper.classList.remove('hidden');
        }

        const modal = document.getElementById('class-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeClassModal() {
        const modal = document.getElementById('class-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function downloadStudentTemplate() {
        const sampleCsv = "NIS,Nama Lengkap\n2609001,Ahmad Fauzi\n2609002,Nadia Kusuma\n2609003,Raka Pratama\n";
        const blob = new Blob([sampleCsv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'template_siswa_kelas.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    async function parseSpreadsheetFile(file) {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        if (ext === 'csv' || ext === 'txt') {
            return null;
        }

        if (typeof XLSX === 'undefined') {
            throw new Error('Library pembaca Excel tidak termuat. Gunakan file CSV atau pastikan koneksi internet aktif.');
        }

        const buffer = await file.arrayBuffer();
        const workbook = XLSX.read(buffer, { type: 'array', raw: false });
        const firstSheetName = workbook.SheetNames[0];
        if (!firstSheetName) return [];

        const sheet = workbook.Sheets[firstSheetName];
        const rows = XLSX.utils.sheet_to_json(sheet, { header: 1, raw: false, defval: '' });
        if (!rows || rows.length === 0) return [];

        let nisCol = null;
        let nameCol = null;
        let startRow = 0;

        const headerCells = rows[0].map(h => cleanStr(h).toLowerCase());
        headerCells.forEach((col, idx) => {
            if (nisCol === null && (col.includes('nis') || col.includes('induk') || col.includes('id'))) {
                nisCol = idx;
            }
            if (nameCol === null && (col.includes('nama') || col.includes('siswa') || col.includes('name'))) {
                nameCol = idx;
            }
        });

        if (nisCol !== null || nameCol !== null) {
            startRow = 1;
            nisCol = nisCol ?? 0;
            nameCol = nameCol ?? 1;
        } else {
            const c0 = cleanStr(rows[0][0]);
            const c1 = cleanStr(rows[0][1]);
            if (/^\d+$/.test(c0) && !/^\d+$/.test(c1)) {
                nisCol = 0;
                nameCol = 1;
            } else {
                nameCol = 0;
                nisCol = 1;
            }
        }

        const extracted = [];
        for (let i = startRow; i < rows.length; i++) {
            const r = rows[i] || [];
            let nis = cleanStr(r[nisCol]);
            const name = cleanStr(r[nameCol]);
            if (/^\d+\.0+$/.test(nis)) {
                nis = nis.replace(/\.0+$/, '');
            }
            if (!nis && !name) continue;
            extracted.push({ student_number: nis, name });
        }

        return extracted;
    }

    document.getElementById('form-class').addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('class-id').value;
        const submitBtn = document.getElementById('btn-submit-class');
        const errBox = document.getElementById('class-error');
        const alertBox = document.getElementById('class-alert');
        errBox.classList.add('hidden');
        submitBtn.disabled = true;

        try {
            let res;
            if (id) {
                res = await fetch(`/api/classes/${id}`, {
                    method: 'PUT',
                    headers: getAuthHeaders({ 'Content-Type': 'application/json' }),
                    body: JSON.stringify({
                        name: cleanStr(document.getElementById('class-name').value),
                        academic_year: cleanStr(document.getElementById('class-year').value)
                    })
                });
            } else {
                const formData = new FormData();
                formData.append('name', cleanStr(document.getElementById('class-name').value));
                formData.append('academic_year', cleanStr(document.getElementById('class-year').value));

                const fileInput = document.getElementById('class-student-file');
                if (fileInput.files && fileInput.files[0]) {
                    const selectedFile = fileInput.files[0];
                    const extracted = await parseSpreadsheetFile(selectedFile);
                    if (Array.isArray(extracted)) {
                        formData.append('students_json', JSON.stringify(extracted));
                    } else {
                        formData.append('student_file', selectedFile);
                    }
                }

                res = await fetch('/api/classes', {
                    method: 'POST',
                    headers: getAuthHeaders(),
                    body: formData
                });
            }

            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                errBox.innerText = data.message || `Gagal menyimpan kelas (HTTP ${res.status}).`;
                errBox.classList.remove('hidden');
                return;
            }

            isSimulatingEmpty = false;
            document.getElementById('simulation-toggle-text').innerText = 'Simulasi Data Kosong';
            closeClassModal();
            await loadClasses();

            if (data.message) {
                alertBox.innerText = '✓ ' + data.message;
                alertBox.classList.remove('hidden');
                setTimeout(() => alertBox.classList.add('hidden'), 5000);
            }
        } catch (err) {
            errBox.innerText = err.message || 'Terjadi kesalahan koneksi.';
            errBox.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
        }
    });

    async function deleteClass(id, name) {
        if (!confirm(`Hapus kelas ${name}?`)) return;
        try {
            const res = await fetch(`/api/classes/${id}`, {
                method: 'DELETE',
                headers: getAuthHeaders()
            });
            if (!res.ok) {
                alert('Gagal menghapus kelas.');
                return;
            }
            await loadClasses();
        } catch (e) {
            alert('Gagal menghapus kelas.');
        }
    }

    document.addEventListener('DOMContentLoaded', loadClasses);
</script>
@endpush