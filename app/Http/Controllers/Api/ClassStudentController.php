<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use ZipArchive;

class ClassStudentController extends Controller
{
    private function currentUserId(Request $request): int
    {
        return (int) $request->user()->id;
    }

    private function findOwnedClassOrFail(Request $request, $id): ClassRoom
    {
        return ClassRoom::where('user_id', $this->currentUserId($request))->findOrFail($id);
    }

    // === MANAJEMEN KELAS ===
    public function indexClasses(Request $request)
    {
        $userId = $this->currentUserId($request);

        $classes = ClassRoom::where('user_id', $userId)
            ->withCount([
                'students',
                'students as menguasai_count'  => fn ($q) => $q->where('mastery_status', 'menguasai'),
                'students as rfid_ready_count' => fn ($q) => $q->whereNotNull('rfid_uid'),
            ])
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data'   => $classes,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function storeClass(Request $request)
    {
        $userId = $this->currentUserId($request);

        $cleanName = $this->sanitizeUtf8((string) $request->input('name', ''));
        $cleanYear = $this->sanitizeUtf8((string) $request->input('academic_year', ''));

        $request->merge([
            'name'          => trim($cleanName),
            'academic_year' => trim($cleanYear),
        ]);

        $validated = $request->validate([
            'name'          => [
                'required',
                'string',
                'max:50',
                Rule::unique('class_rooms', 'name')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'academic_year' => 'required|string|max:20',
            'student_file'  => 'nullable|file|max:15360',
            'students_json' => 'nullable|string',
        ]);

        $importedCount = 0;
        $skippedCount = 0;
        $parsedStudents = [];
        $hasUploadAttempt = $request->hasFile('student_file') || $request->filled('students_json');

        // 1. Data hasil ekstrak file Excel (.xlsx/.xls) dari sisi browser
        if ($request->filled('students_json')) {
            $rawJson = $this->sanitizeUtf8((string) $request->input('students_json'));
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $rawNis = $this->sanitizeUtf8((string) ($item['student_number'] ?? $item['nis'] ?? $item['nisn'] ?? ''));
                    $rawName = $this->sanitizeUtf8((string) ($item['name'] ?? $item['nama'] ?? $item['nama_lengkap'] ?? ''));

                    $rawNis = trim($rawNis);
                    $rawName = trim($rawName);

                    if (preg_match('/^\d+\.0+$/', $rawNis)) {
                        $rawNis = preg_replace('/\.0+$/', '', $rawNis);
                    }

                    $parsedStudents[] = [
                        'student_number' => $rawNis,
                        'name'           => $rawName,
                    ];
                }
            }
        }

        // 2. Fallback jika file CSV atau XLSX dibaca langsung di server
        if (empty($parsedStudents) && $request->hasFile('student_file')) {
            $file = $request->file('student_file');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $realPath = $file->getRealPath() ?: $file->getPathname();

            if (($ext === 'xlsx' || $ext === 'xlsm') && class_exists(ZipArchive::class)) {
                $rows = $this->parseXlsxRows($realPath);
                $parsedStudents = $this->extractNameAndNis($rows);
            } else {
                $rows = $this->parseCsvRows($realPath);
                $parsedStudents = $this->extractNameAndNis($rows);
            }
        }

        $classRoom = DB::transaction(function () use ($validated, $parsedStudents, $userId, &$importedCount, &$skippedCount) {
            $room = ClassRoom::create([
                'user_id'       => $userId,
                'name'          => $this->sanitizeUtf8($validated['name']),
                'academic_year' => $this->sanitizeUtf8($validated['academic_year']),
            ]);

            foreach ($parsedStudents as $item) {
                $nis = trim($this->sanitizeUtf8((string) ($item['student_number'] ?? '')));
                $name = trim($this->sanitizeUtf8((string) ($item['name'] ?? '')));

                if ($nis === '' || $name === '') {
                    $skippedCount++;
                    continue;
                }

                $exists = Student::where('student_number', $nis)->exists();
                if ($exists) {
                    $skippedCount++;
                    continue;
                }

                Student::create([
                    'class_room_id'  => $room->id,
                    'student_number' => $nis,
                    'name'           => $name,
                    'mastery_status' => 'belum',
                ]);
                $importedCount++;
            }

            return $room;
        });

        $classRoom->loadCount('students');

        $message = 'Kelas berhasil ditambahkan.';
        if ($hasUploadAttempt) {
            $message = "Kelas berhasil ditambahkan. {$importedCount} siswa tersinkronkan"
                . ($skippedCount > 0 ? " ({$skippedCount} baris dilewati/sudah terdaftar)." : '.');
        }

        return response()->json([
            'status'         => 'success',
            'message'        => $this->sanitizeUtf8($message),
            'imported_count' => $importedCount,
            'skipped_count'  => $skippedCount,
            'data'           => $classRoom,
        ], 201, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function updateClass(Request $request, $id)
    {
        $userId = $this->currentUserId($request);
        $classRoom = $this->findOwnedClassOrFail($request, $id);

        $request->merge([
            'name'          => trim($this->sanitizeUtf8((string) $request->input('name', ''))),
            'academic_year' => trim($this->sanitizeUtf8((string) $request->input('academic_year', ''))),
        ]);

        $validated = $request->validate([
            'name'          => [
                'required',
                'string',
                'max:50',
                Rule::unique('class_rooms', 'name')
                    ->where(fn ($q) => $q->where('user_id', $userId))
                    ->ignore($classRoom->id),
            ],
            'academic_year' => 'required|string|max:20',
        ]);

        $classRoom->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Kelas berhasil diperbarui.',
            'data'    => $classRoom,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function destroyClass(Request $request, $id)
    {
        $classRoom = $this->findOwnedClassOrFail($request, $id);
        $classRoom->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Kelas berhasil dihapus.',
        ]);
    }

    private function sanitizeUtf8(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
        if ($converted === false) {
            $converted = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        return (string) $converted;
    }

    private function parseCsvRows(string $filePath): array
    {
        if (! is_readable($filePath)) {
            return [];
        }

        $content = file_get_contents($filePath);
        if ($content === false || trim($content) === '') {
            return [];
        }

        $content = $this->sanitizeUtf8($content);
        $content = str_replace("\xEF\xBB\xBF", '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $firstLine = $lines[0] ?? '';

        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parsed = str_getcsv($line, $delimiter);
            if (is_array($parsed)) {
                $rows[] = array_map(fn ($v) => trim($this->sanitizeUtf8((string) $v)), $parsed);
            }
        }

        return $rows;
    }

    private function parseXlsxRows(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($this->sanitizeUtf8($sharedXml));
            if ($sx !== false && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    $text = '';
                    if (isset($si->t)) {
                        $text .= (string) $si->t;
                    }
                    if (isset($si->r)) {
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                    }
                    $sharedStrings[] = $this->sanitizeUtf8($text);
                }
            }
        }

        $sheetEntry = 'xl/worksheets/sheet1.xml';
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsXml !== false) {
            $rels = @simplexml_load_string($this->sanitizeUtf8($relsXml));
            if ($rels !== false && isset($rels->Relationship)) {
                foreach ($rels->Relationship as $rel) {
                    $type = (string) ($rel['Type'] ?? '');
                    $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                    if (str_contains($type, 'worksheet') && $target !== '') {
                        $sheetEntry = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                        break;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName($sheetEntry) ?: $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($this->sanitizeUtf8($sheetXml));
        if ($xml === false || ! isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowCells = [];
            foreach ($row->c as $c) {
                $cellRef = (string) ($c['r'] ?? '');
                $colIndex = $this->columnLettersToIndex(preg_replace('/[0-9]/', '', $cellRef));
                $type = (string) ($c['t'] ?? '');
                $val = '';

                if ($type === 's') {
                    $idx = (int) ($c->v ?? -1);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                    $val = (string) $c->is->t;
                } else {
                    $val = (string) ($c->v ?? '');
                }

                $rowCells[$colIndex] = trim($this->sanitizeUtf8($val));
            }

            if (! empty($rowCells)) {
                ksort($rowCells);
                $maxCol = max(array_keys($rowCells));
                $normalizedRow = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalizedRow[] = $rowCells[$i] ?? '';
                }
                $rows[] = $normalizedRow;
            }
        }

        return $rows;
    }

    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper(trim($letters));
        if ($letters === '') {
            return 0;
        }
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }

    private function extractNameAndNis(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $nisCol = null;
        $nameCol = null;
        $startIndex = 0;

        $header = array_map(fn ($h) => strtolower(trim($this->sanitizeUtf8((string) $h))), $rows[0]);
        foreach ($header as $idx => $colName) {
            if ($nisCol === null && (str_contains($colName, 'nis') || str_contains($colName, 'induk') || str_contains($colName, 'id'))) {
                $nisCol = $idx;
            }
            if ($nameCol === null && (str_contains($colName, 'nama') || str_contains($colName, 'siswa') || str_contains($colName, 'name'))) {
                $nameCol = $idx;
            }
        }

        if ($nisCol !== null || $nameCol !== null) {
            $startIndex = 1;
            $nisCol = $nisCol ?? 0;
            $nameCol = $nameCol ?? 1;
        } else {
            $firstRow = $rows[0];
            $col0 = trim($this->sanitizeUtf8((string) ($firstRow[0] ?? '')));
            $col1 = trim($this->sanitizeUtf8((string) ($firstRow[1] ?? '')));

            if (is_numeric(preg_replace('/\s+/', '', $col0)) && ! is_numeric(preg_replace('/\s+/', '', $col1))) {
                $nisCol = 0;
                $nameCol = 1;
            } else {
                $nameCol = 0;
                $nisCol = 1;
            }
        }

        $results = [];
        for ($i = $startIndex; $i < count($rows); $i++) {
            $r = $rows[$i];
            $rawNis = trim($this->sanitizeUtf8((string) ($r[$nisCol] ?? '')));
            $rawName = trim($this->sanitizeUtf8((string) ($r[$nameCol] ?? '')));

            if (preg_match('/^\d+\.0+$/', $rawNis)) {
                $rawNis = preg_replace('/\.0+$/', '', $rawNis);
            }

            if ($rawNis === '' && $rawName === '') {
                continue;
            }

            $results[] = [
                'student_number' => $rawNis,
                'name'           => $rawName,
            ];
        }

        return $results;
    }

    // === MANAJEMEN SISWA & KARTU RFID ===
    public function indexStudents(Request $request)
    {
        $userId = $this->currentUserId($request);

        $query = Student::with('classRoom')
            ->whereHas('classRoom', fn ($q) => $q->where('user_id', $userId));

        if ($request->filled('class_room_id') && $request->class_room_id !== '' && $request->class_room_id !== 'null') {
            $query->where('class_room_id', $request->class_room_id);
        }

        if ($request->filled('mastery_status')) {
            $query->where('mastery_status', $request->mastery_status);
        }

        if ($request->filled('search')) {
            $search = $this->sanitizeUtf8((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('student_number', 'like', "%{$search}%")
                  ->orWhere('rfid_uid', 'like', "%{$search}%");
            });
        }

        $students = $query->orderBy('class_room_id')->orderBy('name')->get();

        return response()->json([
            'status' => 'success',
            'data'   => $students,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function storeStudent(Request $request)
    {
        $userId = $this->currentUserId($request);

        $validated = $request->validate([
            'class_room_id'  => [
                'required',
                Rule::exists('class_rooms', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'student_number' => 'required|string|max:30|unique:students,student_number',
            'name'           => 'required|string|max:120',
            'rfid_uid'       => 'nullable|string|max:50|unique:students,rfid_uid',
            'mastery_status' => 'nullable|in:menguasai,cukup,belum',
            'weakness_focus' => 'nullable|string|max:120',
        ]);

        $validated['mastery_status'] = $validated['mastery_status'] ?? 'belum';
        $student = Student::create($validated)->load('classRoom');

        return response()->json([
            'status'  => 'success',
            'message' => 'Data siswa berhasil didaftarkan.',
            'data'    => $student,
        ], 201, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function updateStudent(Request $request, $id)
    {
        $userId = $this->currentUserId($request);

        $student = Student::whereHas('classRoom', fn ($q) => $q->where('user_id', $userId))
            ->findOrFail($id);

        $validated = $request->validate([
            'class_room_id'  => [
                'required',
                Rule::exists('class_rooms', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'student_number' => 'required|string|max:30|unique:students,student_number,' . $student->id,
            'name'           => 'required|string|max:120',
            'rfid_uid'       => 'nullable|string|max:50|unique:students,rfid_uid,' . $student->id,
            'mastery_status' => 'required|in:menguasai,cukup,belum',
            'weakness_focus' => 'nullable|string|max:120',
        ]);

        $student->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data siswa & kartu RFID diperbarui.',
            'data'    => $student->load('classRoom'),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function destroyStudent(Request $request, $id)
    {
        $userId = $this->currentUserId($request);

        Student::whereHas('classRoom', fn ($q) => $q->where('user_id', $userId))
            ->findOrFail($id)
            ->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Data siswa berhasil dihapus.',
        ]);
    }
}