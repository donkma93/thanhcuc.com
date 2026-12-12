<?php

namespace App\Console\Commands;

use App\ThiThuB1\TaiKhoan;
use Illuminate\Console\Command;

class B1TaoGiaoVien extends Command
{
    protected $signature = 'b1:tao-giao-vien {ten : Họ tên, vd. "Nguyễn Thu Hà"}';
    protected $description = 'Thi thử B1: tạo tài khoản giáo viên, in ra mã PIN';

    public function handle(): int
    {
        $ten = mb_substr(TaiKhoan::gonTen($this->argument('ten')), 0, 80);
        if ($ten === '' || TaiKhoan::trungTen($ten)) {
            $this->error($ten === '' ? 'Nhập họ tên.' : "Đã có tài khoản tên \"$ten\".");

            return 1;
        }
        $this->info("Đã tạo giáo viên \"$ten\". Mã PIN (chỉ hiện lần này): " . TaiKhoan::tao($ten, '', 'teacher')['pin']);

        return 0;
    }
}
