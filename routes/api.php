<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClassStudentController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\LearningResultController;
use App\Http\Controllers\Api\PredictionController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\ReportAnalysisController;
use App\Http\Controllers\Api\RfidCardController;
use App\Http\Controllers\Api\SessionController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/*
|--------------------------------------------------------------------------
| API Routes - SUNDARA Ecosystem
|--------------------------------------------------------------------------
*/

// 0. Endpoint Uji Koneksi Server (Publik)
Route::get('/ping', function () {
    return response()->json([
        'status'  => 'success',
        'message' => 'Koneksi API Laravel SUNDARA berhasil terhubung!',
        'time'    => now()->toDateTimeString(),
    ], 200);
});

// 1. Grup Autentikasi (Prefix: /api/auth/...)
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    // Endpoint SSO Google Mobile / Web Client
    Route::post('/google/mobile', function (Request $request) {
        $request->validate(['token' => 'required|string']);

        $token = $request->token;
        $email = null;
        $name  = null;

        try {
            $driver     = Socialite::driver('google');
            $googleUser = $driver->stateless()->userFromToken($token);
            $email      = $googleUser->getEmail();
            $name       = $googleUser->getName() ?? $googleUser->getNickname();
        } catch (\Exception $e) {
            try {
                $response = Http::get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $token]);
                if ($response->failed()) {
                    $response = Http::get('https://oauth2.googleapis.com/tokeninfo', ['access_token' => $token]);
                }
                if ($response->successful()) {
                    $userData = $response->json();
                    $email    = $userData['email'] ?? null;
                    $name     = $userData['name'] ?? null;
                }
            } catch (\Exception $ex) {
                // Abaikan exception dan tangani pada pengecekan $email di bawah
            }
        }

        if ($email) {
            $user = User::updateOrCreate([
                'email' => $email,
            ], [
                'name'     => $name ?? 'Guru Sundara',
                'password' => Hash::make(Str::random(16)),
            ]);

            $user->tokens()->delete();
            $sanctumToken = $user->createToken('sundara_sso_token')->plainTextToken;

            return response()->json([
                'status'  => 'success',
                'message' => 'Login Google berhasil',
                'data'    => [
                    'user'  => [
                        'id'    => $user->id,
                        'name'  => $user->name,
                        'email' => $user->email,
                        'role'  => 'guru',
                    ],
                    'token' => $sanctumToken,
                ],
            ], 200);
        }

        return response()->json([
            'status'  => 'error',
            'message' => 'Token Google tidak valid atau telah kedaluwarsa.',
        ], 401);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// 2. Rute Utama Terproteksi Sanctum
Route::middleware('auth:sanctum')->group(function () {
    // Dashboard & Statistik Utama
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // Hasil Pembelajaran, Prediksi AI (Random Forest) & Laporan Analisis
    Route::get('/learning-results', [LearningResultController::class, 'index']);
    Route::get('/learning-results/{id}', [LearningResultController::class, 'show']);

    Route::get('/predictions', [PredictionController::class, 'index']);
    Route::post('/predictions/retrain', [PredictionController::class, 'retrain']);

    Route::get('/reports/analysis', [ReportAnalysisController::class, 'index']);

    // Manajemen Kelas & Siswa
    Route::get('/classes', [ClassStudentController::class, 'indexClasses']);
    Route::post('/classes', [ClassStudentController::class, 'storeClass']);
    Route::put('/classes/{id}', [ClassStudentController::class, 'updateClass']);
    Route::delete('/classes/{id}', [ClassStudentController::class, 'destroyClass']);

    Route::get('/students', [ClassStudentController::class, 'indexStudents']);
    Route::post('/students', [ClassStudentController::class, 'storeStudent']);
    Route::put('/students/{id}', [ClassStudentController::class, 'updateStudent']);
    Route::delete('/students/{id}', [ClassStudentController::class, 'destroyStudent']);

    // Bank Soal, Kategori & Rekaman Suara Kata Target
    Route::get('/categories', [QuestionController::class, 'indexCategories']);
    Route::delete('/questions/bulk-delete', [QuestionController::class, 'bulkDestroy']);
    Route::post('/questions/{id}/record-audio', [QuestionController::class, 'storeAudio']);
    Route::delete('/questions/{id}/record-audio', [QuestionController::class, 'deleteAudio']);
    Route::apiResource('questions', QuestionController::class);

    // Manajemen Kartu RFID & Rekaman Suara Suku Kata
    Route::post('/rfid-cards/record-audio', [RfidCardController::class, 'storeAudio']);
    Route::delete('/rfid-cards/record-audio/{key}', [RfidCardController::class, 'deleteAudio']);
    Route::apiResource('rfid-cards', RfidCardController::class);

    // Kontrol Sesi Pembelajaran (Terproteksi Sanctum per Akun Guru)
    Route::prefix('session')->group(function () {
        Route::get('/current', [SessionController::class, 'current']);
        Route::post('/start', [SessionController::class, 'start']);
        Route::post('/navigate', [SessionController::class, 'navigate']);
        Route::post('/reset-board', [SessionController::class, 'resetBoard']);
        Route::post('/finish', [SessionController::class, 'finish']);
    });
});

// 3. Endpoint Perangkat IoT ESP32 & Opsi Kartu Publik
Route::post('/device/scan', [DeviceController::class, 'scan']);
Route::get('/rfid-cards/options', [RfidCardController::class, 'index']);