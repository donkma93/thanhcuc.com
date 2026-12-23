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

    /** Đề gửi cho học viên lúc làm bài: không đáp án, không lời giải, không lời thoại, không bài mẫu. */
    public static function congKhai(array $de): array
    {
        $phan = array_map(function ($p) {
            $p['cau'] = array_map(fn ($c) => array_intersect_key($c, ['n' => 1, 'hoi' => 1, 'chon' => 1, 'bai_doc' => 1]), $p['cau']);

            return $p;
        }, $de['phan']);

        return ['id' => $de['id'], 'ten' => self::ten($de), 'phut' => $de['phut'], 'phan' => $phan, 'viet' => ['de' => $de['viet']['de'], 'y' => $de['viet']['y']]];
    }

    /** Mọi câu trắc nghiệm và biểu mẫu, theo số câu, kèm mã phần */
    public static function cau(array $de): array
    {
        $o = [];
        foreach ($de['phan'] as $p) {
            foreach ($p['cau'] as $c) {
                $o[$c['n']] = $c + ['phan' => $p['ma'], 'kieu' => $p['kieu']];
            }
        }

        return $o;
    }
}
