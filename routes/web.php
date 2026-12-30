<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\MyStudioController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/studio', [StudioController::class, 'index'])->name('studio.index');
Route::get('/studio/{studio}', [StudioController::class, 'show'])->whereNumber('studio')->name('studio.show');
Route::get('/studio/{studio}/jadwal', [StudioController::class, 'jadwal'])->whereNumber('studio')->name('studio.jadwal');
Route::get('/studio/{studio}/harga', [StudioController::class, 'harga'])->whereNumber('studio')->name('studio.harga');

Route::post('/webhook/midtrans', [MidtransController::class, 'webhook'])->name('midtrans.webhook');

Route::get('/uploads/{path}', [UploadController::class, 'show'])->where('path', '.*')->name('uploads');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::get('/studio-saya', [MyStudioController::class, 'index'])->name('studio-saya.index');
    Route::get('/studio-saya/baru', [MyStudioController::class, 'create'])->name('studio-saya.create');
    Route::post('/studio-saya', [MyStudioController::class, 'store'])->name('studio-saya.store');
    Route::get('/studio-saya/{studio}/ubah', [MyStudioController::class, 'edit'])->whereNumber('studio')->name('studio-saya.edit');
    Route::put('/studio-saya/{studio}', [MyStudioController::class, 'update'])->whereNumber('studio')->name('studio-saya.update');
    Route::patch('/studio-saya/{studio}/status', [MyStudioController::class, 'status'])->whereNumber('studio')->name('studio-saya.status');

    Route::get('/pesanan', [BookingController::class, 'index'])->name('pesanan.index');
    Route::post('/pesanan', [BookingController::class, 'store'])->name('pesanan.store');
    Route::get('/pesanan/{booking}', [BookingController::class, 'show'])->name('pesanan.show');
    Route::get('/pesanan/{booking}/status', [BookingController::class, 'status'])->name('pesanan.status');
    Route::get('/pesanan/{booking}/qris', [MidtransController::class, 'qris'])->middleware('throttle:60,1')->name('pesanan.qris');
    Route::post('/pesanan/{booking}/batal', [BookingController::class, 'batal'])->name('pesanan.batal');
    Route::post('/pesanan/{booking}/bayar-demo', [BookingController::class, 'bayarDemo'])->name('pesanan.bayar-demo');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
});
