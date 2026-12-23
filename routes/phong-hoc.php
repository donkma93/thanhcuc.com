<?php

use App\Http\Controllers\KiemTra\GiaoVienController;
use App\Http\Controllers\KiemTra\HocVienController;
use App\Http\Controllers\KiemTra\QuanLyController;
use App\Http\Controllers\KiemTra\VaoController;
use App\Http\Middleware\B1DuLieuVao;
use App\Http\Middleware\KtPhong;
use App\Http\Middleware\NoCacheHeaders;
use Illuminate\Support\Facades\Route;

// Khu "Phòng học & thi" A1–B1. Trang của giáo viên dùng chung cho phòng học (PIN) và trang quản trị của web.
$giaoVien = function () {
    Route::get('/', [GiaoVienController::class, 'index'])->name('index');
    Route::get('/lop/{id}', [GiaoVienController::class, 'lop'])->whereNumber('id')->name('lop');
    Route::post('/lop/{id}', [GiaoVienController::class, 'viec'])->whereNumber('id');
    Route::get('/lop/{id}/theo-doi', [GiaoVienController::class, 'theoDoi'])->whereNumber('id')->name('theo-doi');
    Route::post('/lop/{id}/cham-sot', [GiaoVienController::class, 'chamSot'])->whereNumber('id')->name('cham-sot');
    Route::get('/lop/{id}/bang-diem.csv', [GiaoVienController::class, 'bangDiem'])->whereNumber('id')->name('bang-diem');
    Route::get('/lop/{id}/tong-ket/{gd}', [GiaoVienController::class, 'phieu'])->whereNumber('id')->whereNumber('gd')->name('phieu');
    Route::post('/lop/{id}/tong-ket/{gd}', [GiaoVienController::class, 'luuPhieu'])->whereNumber('id')->whereNumber('gd');
    Route::get('/cho-xem', [GiaoVienController::class, 'choXem'])->name('cho-xem');
    Route::get('/bai/{id}', [GiaoVienController::class, 'bai'])->whereNumber('id')->name('bai');
    Route::post('/bai/{id}', [GiaoVienController::class, 'chot'])->whereNumber('id');
    Route::get('/buoi/{id}/am-thanh', [GiaoVienController::class, 'amThanh'])->whereNumber('id')->withoutMiddleware(NoCacheHeaders::class)->name('am-thanh');
};

Route::prefix('phong-hoc')->name('kt.')->group(function () use ($giaoVien) {
    Route::middleware(B1DuLieuVao::class)->group(function () use ($giaoVien) {
        Route::get('/', [VaoController::class, 'vao'])->name('vao');
        Route::post('/dang-nhap', [VaoController::class, 'dangNhap'])->name('dang-nhap');
        Route::post('/dang-xuat', [VaoController::class, 'dangXuat'])->name('dang-xuat');
        Route::get('/ma-phien', fn () => response()->json(['ma' => csrf_token()]))->name('ma-phien');

        Route::middleware(KtPhong::class . ':hv')->group(function () {
            Route::get('/trang-cua-toi', [HocVienController::class, 'trang'])->name('trang');
            Route::post('/vao-phong', [HocVienController::class, 'vaoPhong'])->middleware('throttle:30,1')->name('vao-phong');
            Route::get('/lam/{id}', [HocVienController::class, 'lam'])->whereNumber('id')->name('lam');
            Route::post('/lam/{id}/bat-dau', [HocVienController::class, 'batDau'])->whereNumber('id')->name('bat-dau');
            Route::post('/lam/{id}/luu', [HocVienController::class, 'luu'])->whereNumber('id')->name('luu');
            Route::post('/lam/{id}/nop', [HocVienController::class, 'nop'])->whereNumber('id')->name('nop');
            Route::post('/lam/{id}/cham', [HocVienController::class, 'cham'])->whereNumber('id')->name('cham');
            Route::get('/lam/{id}/am-thanh', [HocVienController::class, 'amThanh'])->whereNumber('id')->withoutMiddleware(NoCacheHeaders::class)->name('am-thanh');
            Route::get('/ket-qua/{id}', [HocVienController::class, 'ketQua'])->whereNumber('id')->name('ket-qua');
            Route::post('/ket-qua/{id}/xem-lai', [HocVienController::class, 'xinXemLai'])->whereNumber('id')->name('xem-lai');
        });
    });
    // Form của giáo viên có ô chọn nhiều người (mảng) nên không qua B1DuLieuVao; bộ điều khiển tự kiểm
    Route::middleware(KtPhong::class . ':gv')->prefix('giao-vien')->name('gv.')->group($giaoVien);
});

Route::prefix('admin/phong-hoc')->name('admin.kt.')->middleware(['admin.auth', KtPhong::class . ':ql'])->group(function () use ($giaoVien) {
    Route::get('/tong-quan', [QuanLyController::class, 'tongQuan'])->name('tong-quan');
    Route::get('/lop-hoc', [QuanLyController::class, 'lopHoc'])->name('lop-hoc');
    Route::post('/lop-hoc', [QuanLyController::class, 'taoLop']);
    Route::get('/lop-hoc/{id}', [QuanLyController::class, 'suaLop'])->whereNumber('id')->name('sua-lop');
    Route::post('/lop-hoc/{id}', [QuanLyController::class, 'luuLop'])->whereNumber('id');
    Route::get('/hoc-vien', [QuanLyController::class, 'hocVien'])->name('hoc-vien');
    Route::get('/hoc-vien/{id}', [QuanLyController::class, 'motHocVien'])->whereNumber('id')->name('mot-hoc-vien');
    Route::post('/hoc-vien/{id}', [QuanLyController::class, 'suaHocVien'])->whereNumber('id');
    Route::get('/duyet', [QuanLyController::class, 'duyet'])->name('duyet');
    Route::post('/duyet', [QuanLyController::class, 'xuLyDuyet']);
    Route::get('/cai-dat', [QuanLyController::class, 'caiDat'])->name('cai-dat');
    Route::post('/cai-dat', [QuanLyController::class, 'luuCaiDat']);
    $giaoVien();
});
