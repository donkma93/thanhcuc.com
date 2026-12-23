<?php

use App\Http\Controllers\ThiThuB1\GiaoVienController;
use App\Http\Controllers\ThiThuB1\HocVienController;
use App\Http\Controllers\ThiThuB1\LamBaiController;
use App\Http\Controllers\ThiThuB1\QuanTriController;
use App\Http\Controllers\ThiThuB1Controller;
use App\Http\Middleware\B1DuLieuVao;
use App\Http\Middleware\B1PhongThi;
use App\Http\Middleware\KtGioiHan;
use App\Http\Middleware\NoCacheHeaders;
use App\Http\Middleware\ThiThuCapDo;
use Illuminate\Support\Facades\Route;

// B1 và B2 dùng chung các trang: /thi-thu-tieng-duc-b1/... và /thi-thu-tieng-duc-b2/... (tên route vẫn là thi-thu-b1.*)
Route::pattern('capdo', 'b1|b2');

// Trang giáo viên: dùng chung cho phòng thi (giáo viên đăng nhập bằng PIN) và trang quản trị của web
$trangGiaoVien = function () {
    Route::get('/', [GiaoVienController::class, 'index'])->name('index');
    Route::get('/cham/{id}', [GiaoVienController::class, 'cham'])->whereNumber('id')->name('cham');
    Route::post('/cham/{id}', [GiaoVienController::class, 'luuDiem'])->whereNumber('id');
    Route::get('/lop', [GiaoVienController::class, 'lop'])->name('lop');
    Route::get('/luyen-viet', [GiaoVienController::class, 'luyenViet'])->name('luyen-viet');
    Route::get('/luyen-viet/{id}', [GiaoVienController::class, 'xemViet'])->whereNumber('id')->name('xem-viet');
    Route::get('/bao-cao-tuan', [GiaoVienController::class, 'baoCaoTuan'])->name('bao-cao-tuan');
    Route::get('/bao-loi', [GiaoVienController::class, 'baoLoi'])->name('bao-loi');
    Route::post('/bao-loi', [GiaoVienController::class, 'xuLyBaoLoi']);
    Route::match(['get', 'post'], '/hoc-vien', [GiaoVienController::class, 'hocVien'])->name('hoc-vien');
    Route::match(['get', 'post'], '/hoc-vien/{id}', [GiaoVienController::class, 'motHocVien'])->whereNumber('id')->name('mot-hoc-vien');
};

// Trong trang quản trị của web: dùng đăng nhập quản trị, không cần PIN
Route::prefix('admin/thi-thu-{capdo}')->name('admin.thi-thu-b1.')->middleware([ThiThuCapDo::class, 'admin.auth', B1DuLieuVao::class])->group(function () use ($trangGiaoVien) {
    Route::get('/cai-dat', [ThiThuB1Controller::class, 'caiDat'])->name('cai-dat');
    Route::post('/cai-dat', [ThiThuB1Controller::class, 'xuLyCaiDat']);

    Route::middleware(B1PhongThi::class . ':qt')->group(function () use ($trangGiaoVien) {
        $trangGiaoVien();
        Route::get('/ket-qua/{id}', [LamBaiController::class, 'ketQua'])->whereNumber('id')->name('ket-qua');
        Route::post('/ket-qua/{id}/ai', [LamBaiController::class, 'ai'])->whereNumber('id')->name('ai');
        Route::get('/kho-de', [QuanTriController::class, 'khoDe'])->name('kho-de');
        Route::get('/kho-de/{id}', [QuanTriController::class, 'xemDe'])->name('xem-de');
        Route::post('/kho-de/{id}', [QuanTriController::class, 'anHien']);
        Route::get('/am-thanh/{file?}', [LamBaiController::class, 'amThanh'])->where('file', '.*')
            ->withoutMiddleware(NoCacheHeaders::class)->name('am-thanh');
    });
});

// Mô-đun "Thi thử tiếng Đức B1" (và B2)
Route::view('thi-thu-tieng-duc', 'thi-thu-b1.chon')->name('thi-thu.chon'); // trang chung chọn B1 / B2
Route::prefix('thi-thu-tieng-duc-{capdo}')->name('thi-thu-b1.')->middleware([ThiThuCapDo::class, B1DuLieuVao::class])->group(function () use ($trangGiaoVien) {

    // Ai cũng xem được
    Route::get('/', [ThiThuB1Controller::class, 'index'])->name('index');
    Route::get('/vao/{muc}', [ThiThuB1Controller::class, 'vao'])->name('vao');
    Route::get('/dang-nhap', [ThiThuB1Controller::class, 'dangNhap'])->name('dang-nhap');
    Route::post('/dang-nhap', [ThiThuB1Controller::class, 'xuLyDangNhap']);
    Route::post('/dang-xuat', [ThiThuB1Controller::class, 'dangXuat'])->name('dang-xuat');
    Route::view('/quy-dinh', 'thi-thu-b1.phong.quy-dinh')->name('quy-dinh');
    Route::get('/ma-phien', fn () => response()->json(['ma' => csrf_token()]))->name('ma-phien');

    // Cài đặt nằm trong trang quản trị của web
    Route::get('/cai-dat', fn () => redirect()->route('admin.thi-thu-b1.cai-dat'));

    // Đã đăng nhập phòng thi
    Route::middleware(B1PhongThi::class)->group(function () {
        // Khu ôn theo lớp đang học (chỉ chặn khi quản trị đã bật giới hạn). Kết quả cũ, Sổ từ, tài khoản: luôn xem được.
        Route::middleware(KtGioiHan::class)->group(function () {
            Route::get('/phong', [HocVienController::class, 'phong'])->name('phong');
            Route::post('/ngay-thi', [HocVienController::class, 'ngayThi'])->name('ngay-thi');
            Route::get('/luyen-viet', [HocVienController::class, 'luyenViet'])->name('luyen-viet');
            Route::get('/luyen-viet/{id}', [HocVienController::class, 'vietMotDe'])->name('viet');
            Route::post('/luyen-viet/{id}', [HocVienController::class, 'nopViet']);
            Route::post('/bat-dau/{exam}', [LamBaiController::class, 'batDau'])->name('bat-dau');
            Route::get('/luyen/{exam}/{part}', [LamBaiController::class, 'luyen'])->name('luyen');
            Route::post('/luyen/{exam}/{part}', [LamBaiController::class, 'kiemTra']);
            Route::get('/chan-doan', [LamBaiController::class, 'chanDoan'])->name('chan-doan');
            Route::post('/chan-doan', [LamBaiController::class, 'nopChanDoan']);
        });
        Route::get('/so-tu', [HocVienController::class, 'soTu'])->name('so-tu');
        Route::post('/so-tu', [HocVienController::class, 'luuTu']);
        Route::post('/tra-tu', [HocVienController::class, 'traTu'])->middleware('throttle:30,1')->name('tra-tu');
        Route::post('/so-tu/{id}', [HocVienController::class, 'suaTu'])->whereNumber('id')->name('sua-tu');
        Route::get('/tai-khoan', [HocVienController::class, 'taiKhoan'])->name('tai-khoan');
        Route::post('/tai-khoan', [HocVienController::class, 'doiPin']);
        Route::post('/bao-loi', [HocVienController::class, 'baoLoi'])->name('bao-loi');

        Route::get('/lam-bai/{id}', [LamBaiController::class, 'lam'])->whereNumber('id')->name('lam-bai');
        Route::post('/lam-bai/{id}/luu', [LamBaiController::class, 'luu'])->whereNumber('id')->name('luu');
        Route::post('/lam-bai/{id}/nop', [LamBaiController::class, 'nop'])->whereNumber('id')->name('nop');
        Route::get('/ket-qua/{id}', [LamBaiController::class, 'ketQua'])->whereNumber('id')->name('ket-qua');
        Route::post('/ket-qua/{id}/ai', [LamBaiController::class, 'ai'])->whereNumber('id')->name('ai');

        // File nghe: được nhớ tạm trong máy học viên để nghe không bị ngắt
        Route::get('/am-thanh/{file?}', [LamBaiController::class, 'amThanh'])->where('file', '.*')
            ->withoutMiddleware(NoCacheHeaders::class)->name('am-thanh');
    });

    // Giáo viên
    Route::middleware(B1PhongThi::class . ':gv')->prefix('giao-vien')->name('gv.')->group($trangGiaoVien);
});
