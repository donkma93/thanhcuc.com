<?php

namespace App\KiemTra;

/** Kho đề kiểm tra: storage/app/kiem-tra/de/<mã>.json và am-thanh/<mã>.m4a */
class De
{
    private static array $nho = [];

    public static function thuMuc(string $con = ''): string
    {
        return rtrim(config('kiem_tra.thu_muc'), '/') . ($con ? '/' . $con : '');
    }

    public static function maDe(string $hp, int $bai, string $loai = 'chinh'): string
    {
        return strtolower(str_replace('.', '', $hp)) . '-' . $bai . ($loai === 'lai' ? '-lai' : '');
    }

    public static function lay(string $id): ?array
    {
        if (!preg_match('/^[a-z0-9-]{3,20}$/', $id)) {
            return null;
        }
        if (!array_key_exists($id, self::$nho)) {
            $f = self::thuMuc("de/$id.json");
            self::$nho[$id] = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        }

        return self::$nho[$id];
    }

    public static function co(string $hp, int $bai, string $loai = 'chinh'): bool
    {
        return is_file(self::thuMuc('de/' . self::maDe($hp, $bai, $loai) . '.json'));
    }

    public static function ten(array $de): string
    {
        return $de['hoc_phan'] . ', ' . HocPhan::BAI[$de['bai']];
    }

    /** Phần của đề và của từng câu được gửi cho học viên. Mọi thứ khác (đáp án, lời giải, lời thoại, bài mẫu) ở lại máy chủ. */
    private const PHAN = ['ma', 'the', 'kieu', 'huong_dan', 'dan', 'vi_du', 'bai_doc', 'ten_mau', 'o', 'lua_chon', 'x', 'van_ban', 'bang'];

    private const CAU = ['n', 'hoi', 'chon', 'bai_doc', 'noi', 'ghi_chu', 'o'];

    private const VIET = ['de', 'y', 'chon3', 'vor', 'brief'];

    public static function congKhai(array $de): array
    {
        $giu = fn (array $x, array $k) => array_intersect_key($x, array_flip($k));
        $phan = array_map(fn ($p) => $giu($p, self::PHAN) + ['cau' => array_map(fn ($c) => $giu($c, self::CAU), $p['cau'])], $de['phan']);

        return ['id' => $de['id'], 'ten' => self::ten($de), 'phut' => $de['phut'], 'phan' => $phan, 'viet' => $giu($de['viet'], self::VIET)];
    }

    /** Mọi câu trắc nghiệm và biểu mẫu, theo số câu, kèm mã phần */
    public static function cau(array $de): array
    {
        $o = [];
        foreach ($de['phan'] as $p) {
            foreach ($p['cau'] as $c) {
                $o[$c['n']] = $c + ['phan' => $p['ma'], 'kieu' => $p['kieu'], 'lua_chon' => $p['lua_chon'] ?? null];
            }
        }

        return $o;
    }
}
