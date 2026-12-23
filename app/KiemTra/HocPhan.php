<?php

namespace App\KiemTra;

/** Các học phần theo giáo trình Menschen và tên bài kiểm tra. */
class HocPhan
{
    public const DS = ['A1.1', 'A1.2', 'A2.1', 'A2.2', 'B1.1', 'B1.2'];

    /** Lớp chỉ ôn, không có bài kiểm tra */
    public const ON = ['ON-B1' => 'Ôn telc B1', 'ON-B2' => 'Ôn telc B2'];

    public const BAI = [1 => 'Bài kiểm tra 1', 2 => 'Bài kiểm tra 2', 3 => 'Bài kiểm tra 3', 4 => 'Thi cuối'];

    public const CUOI = 4;

    public static function tatCa(): array
    {
        return array_merge(self::DS, array_keys(self::ON));
    }

    public static function ten(string $hp): string
    {
        return self::ON[$hp] ?? $hp;
    }

    public static function coBai(string $hp): bool
    {
        return in_array($hp, self::DS, true);
    }

    public static function sau(string $hp): ?string
    {
        $i = array_search($hp, self::DS, true);

        return $i === false ? null : (self::DS[$i + 1] ?? null);
    }

    /** "A1", "B2"…: chữ lớn ở đầu trang */
    public static function capLon(string $hp): string
    {
        return substr(str_replace('ON-', '', $hp), 0, 2);
    }

    /** "bài 4–6" của học phần */
    public static function baiHoc(string $hp, int $bai): string
    {
        $d = str_ends_with($hp, '.2') ? 12 : 0;

        return $bai === self::CUOI ? 'bài ' . ($d + 1) . '–' . ($d + 12) : 'bài ' . ($d + $bai * 3 - 2) . '–' . ($d + $bai * 3);
    }
}
