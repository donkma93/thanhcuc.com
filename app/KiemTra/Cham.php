<?php

namespace App\KiemTra;

/** Chấm phần máy chấm được và cộng điểm theo kỹ năng. */
class Cham
{
    public const KY_NANG = ['nghe' => 'Nghe', 'doc' => 'Đọc', 'viet' => 'Viết', 'tu_vung' => 'Từ vựng, ngữ pháp'];

    public static function kyNang(string $phan): string
    {
        return ['H' => 'nghe', 'N' => 'nghe', 'L' => 'doc', 'D' => 'doc', 'S' => 'viet', 'G' => 'tu_vung'][$phan[0]];
    }

    /** Bỏ khác biệt không đáng trừ điểm: hoa thường, ß/ss, dấu chấm cuối, giới từ hoặc mạo từ đứng đầu. */
    public static function gon(string $s): string
    {
        $s = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s) ?? $s));
        $s = strtr($s, ['ß' => 'ss', 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue']);

        return trim(preg_replace('/^((aus|am|um|im|in|mit|der|die|das|den|dem|ein|eine|einen)\s+)+/u', '', rtrim($s, " .,!")) ?? $s);
    }

    /** Ô biểu mẫu: đúng đáp án hoặc cách viết được chấp nhận; chữ dài sai một ký tự vẫn nhận, con số phải đúng hẳn. */
    public static function dienDung(array $c, string $tl): bool
    {
        $x = self::gon($tl);
        if ($x === '' || in_array($x, array_map([self::class, 'gon'], $c['khong'] ?? []), true)) {
            return false;
        }
        foreach (array_merge([$c['dap_an']], $c['nhan'] ?? []) as $d) {
            $d = self::gon($d);
            if ($x === $d) {
                return true;
            }
            if (preg_match('/^[\d\s\/.-]+$/', $d) && preg_match('/^[\d\s\/.-]+$/', $x) && !str_contains($d, ':') && preg_replace('/\D/', '', $x) === preg_replace('/\D/', '', $d)) {
                return true;
            }
            $so = fn ($t) => preg_replace('/\D/', '', $t);
            if (strlen(preg_replace('/[^a-z]/', '', $d)) >= 5 && $so($x) === $so($d) && levenshtein($x, $d) <= 1) {
                return true;
            }
        }

        return false;
    }

    public static function dung(array $c, $tl): bool
    {
        if (!is_string($tl) || $tl === '') {
            return false;
        }

        return $c['kieu'] === 'dien' ? self::dienDung($c, $tl) : $tl === $c['dap_an'];
    }

    /** Lọc câu trả lời từ trình duyệt: chỉ giữ câu có trong đề, chữ ngắn. */
    public static function loc(array $de, $tl): array
    {
        $o = [];
        foreach (De::cau($de) as $n => $_) {
            $v = is_array($tl) ? ($tl[$n] ?? null) : null;
            if (is_string($v) && trim($v) !== '') {
                $o[$n] = mb_substr($v, 0, 120);
            }
        }

        return $o;
    }

    /**
     * Bảng điểm. $sua = ô biểu mẫu giáo viên đã xét lại {n: 0|1}; $viet = điểm bài viết, null khi chưa chấm.
     * kn: kỹ năng → [điểm, tối đa]
     */
    public static function tinh(array $de, array $tl, ?float $viet, array $sua = []): array
    {
        $cau = $phan = $kn = [];
        foreach (De::cau($de) as $n => $c) {
            $d = isset($sua[$n]) ? (int) $sua[$n] : (int) self::dung($c, $tl[$n] ?? null);
            $cau[$n] = $d;
            $k = self::kyNang($c['phan']);
            $phan[$c['phan']] = [($phan[$c['phan']][0] ?? 0) + $d, ($phan[$c['phan']][1] ?? 0) + 1];
            $kn[$k] = [($kn[$k][0] ?? 0) + $d, ($kn[$k][1] ?? 0) + 1];
        }
        $max = array_sum(array_column($de['viet']['tieu_chi'], 'toi_da'));
        $kn['viet'] = [($kn['viet'][0] ?? 0) + (float) $viet, ($kn['viet'][1] ?? 0) + $max];
        $tong = array_sum(array_column($kn, 0));
        $o = ['cau' => $cau, 'phan' => $phan, 'kn' => array_replace(array_intersect_key(self::KY_NANG, $kn), $kn), 'viet' => $viet, 'viet_max' => $max, 'tong' => $tong, 'max' => $de['diem'], 'sua' => (object) $sua];
        $o['pt'] = $viet === null ? null : round($tong / $de['diem'] * 100, 1);

        return $o;
    }

    /** [nhãn, màu] theo mốc 80 / 60 */
    public static function muc(float $pt): array
    {
        return $pt >= 80 ? ['Vững', 'green'] : ($pt >= 60 ? ['Đạt, cần ôn thêm', 'amber'] : ['Cần thi lại', 'red']);
    }
}
