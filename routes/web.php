<?php

use App\Http\Controllers\Api\LearningSessionPageController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/*
|--------------------------------------------------------------------------
| Web Routes - SUNDARA Ecosystem
|--------------------------------------------------------------------------
*/

// Redirect halaman utama ke Login
Route::get('/', function () {
    return redirect('/login');
});

// Halaman View Login Guru
Route::get('/login', function () {
    return view('login');
})->name('login');

// Halaman View Registrasi Guru
Route::get('/register', function () {
    return view('register');
})->name('register');

// Halaman View Lupa Kata Sandi
Route::get('/forgot-password', function () {
    return view('forgot-password');
})->name('password.request');

// Halaman View Atur Ulang Kata Sandi
Route::get('/reset-password/{token}', function (string $token) {
    return view('reset-password', [
        'token' => $token,
        'email' => request()->query('email', ''),
    ]);
})->name('password.reset');

// Halaman View Dashboard Guru
Route::get('/dashboard', function () {
    return response()
        ->view('dashboard')
        ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
        ->header('Pragma', 'no-cache')
        ->header('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');
});

Route::view('/kelas', 'kelas');
Route::view('/siswa', 'siswa');
Route::view('/bank-soal', 'bank-soal');
Route::get('/rfid-cards', function () {
    return view('rfid-cards');
});

// Halaman Sesi Pembelajaran Guru & Smart Board Kiosk
Route::get('/sesi-pembelajaran', [LearningSessionPageController::class, 'index'])
    ->name('sesi-pembelajaran.index');
Route::get('/smart-board', [LearningSessionPageController::class, 'kiosk'])
    ->name('smart-board.index');

// Halaman Hasil Pembelajaran, Prediksi AI (Random Forest) & Laporan Analisis
Route::view('/hasil-pembelajaran', 'hasil-pembelajaran.index')->name('hasil-pembelajaran.index');
Route::view('/prediksi', 'prediksi.index')->name('prediksi.index');
Route::view('/laporan', 'laporan-analisis.index')->name('laporan.index');
Route::view('/laporan-analisis', 'laporan-analisis.index')->name('laporan-analisis.index');

// --------------------------------------------------------------------------
// SSO Google Routes (Laravel Socialite)
// --------------------------------------------------------------------------
Route::get('/auth/google/redirect', function () {
    return Socialite::driver('google')->redirect();
});

Route::get('/api/auth/google/callback', function () {
    try {
        $googleUser = Socialite::driver('google')->user();

        $user = User::updateOrCreate([
            'email' => $googleUser->getEmail(),
        ], [
            'name'     => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Guru Sundara',
            'password' => bcrypt(Str::random(16)),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return redirect('/dashboard?token=' . $token . '&name=' . urlencode($user->name));
    } catch (\Exception $e) {
        dd('SSO Callback Error: ' . $e->getMessage());
    }
});