<?php

namespace App\ThiThuB1;

/**
 * Trình độ đang mở: B1 hoặc B2. Hai trình độ dùng chung trang, tài khoản và bảng b1_*;
 * chỉ kho đề (thư mục riêng) và bài làm (mã đề B2 bắt đầu bằng "b2-") là tách riêng.
 * Đặt theo đường dẫn: /thi-thu-tieng-duc-b1/... hoặc /thi-thu-tieng-duc-b2/... (middleware ThiThuCapDo).
 */
class Cap
{
    public const DS = ['b1' => 'B1', 'b2' => 'B2'];

    /** Tham số trong đường dẫn */
    public const THAM_SO = 'capdo';

    /** Mã đề B2 bắt đầu bằng tiền tố này */
    public const TIEN_TO_B2 = 'b2-';

    private static string $cap = 'b1';

    public static function dat(string $cap): void
    {
        if (isset(self::DS[$cap])) {
            self::$cap = $cap;
        }
    }

    /** "b1" hoặc "b2" */
    public static function ma(): string
    {
        return self::$cap;
    }

    /** "B1" hoặc "B2" */
    public static function ten(): string
    {
        return self::DS[self::$cap];
    }

    public static function b2(): bool
    {
        return self::$cap === 'b2';
    }

    /** Trình độ của một đề theo mã đề */
    public static function cuaDe(string $examId): string
    {
        return str_starts_with($examId, self::TIEN_TO_B2) ? 'b2' : 'b1';
    }
}
