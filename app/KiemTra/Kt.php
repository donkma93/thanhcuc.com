<?php

namespace App\KiemTra;

use App\ThiThuB1\CaiDat;
use App\ThiThuB1\Db;
use Illuminate\Support\Facades\DB as LaravelDb;
use Illuminate\Support\Facades\Schema;

/** Bảng kt_*, công tắc và nhật ký của khu Phòng học & thi. */
class Kt
{
    public static function b(string $bang)
    {
        return LaravelDb::table('kt_' . $bang);
    }

    public static function coBang(): bool
    {
        try {
            return Schema::hasTable('kt_nhat_ky');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Khu này đã mở cho học viên chưa. Chưa mở thì chỉ giáo viên và lớp chạy thử vào được. */
    public static function daMo(): bool
    {
        return (CaiDat::tat()['kt_mo'] ?? '') === '1';
    }

    /** Đã bật giới hạn khu ôn B1, B2 theo lớp chưa. Chưa bật thì khu ôn chạy y như trước. */
    public static function gioiHan(): bool
    {
        return (CaiDat::tat()['kt_gioi_han'] ?? '') === '1' && self::coBang();
    }

    public static function ghi(string $nguoi, string $viec, string $chiTiet): void
    {
        self::b('nhat_ky')->insert(['nguoi' => mb_substr($nguoi, 0, 100), 'viec' => $viec, 'chi_tiet' => $chiTiet, 'luc' => Db::luc()]);
    }

    /** 83.3 → "83,3"; 80.0 → "80" */
    public static function so($n): string
    {
        return $n === null ? '–' : str_replace('.', ',', (string) (float) round((float) $n, 1));
    }

    public static function ngay(?string $s): string
    {
        return $s ? implode('/', array_reverse(explode('-', substr($s, 0, 10)))) : '';
    }

    /** Ngày hợp lệ dạng 2026-12-24, hoặc null */
    public static function docNgay($s): ?string
    {
        return is_string($s) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $s : null;
    }
}
