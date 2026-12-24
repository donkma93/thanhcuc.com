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

    /** Bỏ khác biệt không đáng trừ điểm: hoa thường, ß/ss, dấu chấm cuối, giới từ, mạo từ hoặc sở hữu từ đứng đầu. */
    public static function gon(string $s): string
    {
        $s = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s) ?? $s));
        $s = strtr($s, ['ß' => 'ss', 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue']);

        return trim(preg_replace('/^((aus|an|am|ans|auf|ab|bei|beim|bis|um|im|in|mit|vom|von|zum|zur|der|die|das|den|dem|ein|eine|einen|einem|einer|mein|meine|meinen|meinem|meiner)\s+)+/u', '', rtrim($s, " .,!")) ?? $s);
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
            $kn[$k] = [($kn[$k][0] ?? 0) + $d * $c['diem'], ($kn[$k][1] ?? 0) + $c['diem']]; // Thi cuối B1.2 tính điểm từng câu theo telc
        }
        $max = $de['viet']['diem'];
        $kn['viet'] = [($kn['viet'][0] ?? 0) + (float) $viet, ($kn['viet'][1] ?? 0) + $max];
        $tong = array_sum(array_column($kn, 0));
        $o = ['cau' => $cau, 'phan' => $phan, 'kn' => array_replace(array_intersect_key(self::KY_NANG, $kn), $kn), 'viet' => $viet, 'viet_max' => $max, 'tong' => $tong, 'max' => $de['diem'], 'sua' => (object) $sua];
        $o['pt'] = $viet === null ? null : round($tong / $de['diem'] * 100, 1);

        return $o;
    }

    /* ===== Bài viết ===== */

    /** Các mức điểm của một tiêu chí: thư B1 theo telc A/B/C/D = 5/3/1/0, còn lại đủ / một nửa / không */
    public static function mucViet(array $de, array $tieuChi): array
    {
        return ($de['viet']['thang'] ?? '') === 'telc' ? [0.0, 1.0, 3.0, 5.0] : [0.0, $tieuChi['toi_da'] / 2, (float) $tieuChi['toi_da']];
    }

    /** Đề cho chọn 3 trong 4 ý: ý thấp điểm nhất không tính. Trả về vị trí của ý đó, hoặc null. */
    public static function yBo(array $de, array $diem): ?int
    {
        if (empty($de['viet']['chon3'])) {
            return null;
        }
        $y = array_slice($diem, 0, 4);

        return max(array_keys($y, min($y)));
    }

    /** Điểm cả bài viết từ điểm từng tiêu chí */
    public static function tongViet(array $de, array $diem): float
    {
        $diem = array_map('floatval', array_values($diem));
        if (($de['viet']['thang'] ?? '') === 'telc') { // tiêu chí 1 hoặc 3 bị D thì cả thư 0 điểm; đổi từ thang 15, làm tròn đến 0,5
            return $diem[0] == 0 || $diem[2] == 0 ? 0.0 : round(array_sum($diem) * $de['viet']['diem'] / 15 * 2) / 2;
        }
        $bo = self::yBo($de, $diem);

        return (float) array_sum($diem) - ($bo === null ? 0 : $diem[$bo]);
    }

    /** "(5 + 3 + 3) / 15, đổi ra 6,5 / 9", hoặc rỗng nếu chỉ là cộng thẳng */
    public static function cachTinhViet(array $de, array $diem): string
    {
        if (($de['viet']['thang'] ?? '') !== 'telc' || !$diem) {
            return '';
        }

        return 'Ba tiêu chí: ' . implode(' + ', array_map([Kt::class, 'so'], $diem)) . ' = ' . Kt::so(array_sum($diem)) . ' trên 15, đổi ra ' . Kt::so(self::tongViet($de, $diem)) . ' trên ' . $de['viet']['diem'] . ' điểm.'
            . ($diem[0] == 0 || $diem[2] == 0 ? ' Nội dung hoặc ngữ pháp bị 0 thì cả thư 0 điểm, giống telc.' : '');
    }

    /** [nhãn, màu] theo mốc 80 / 60 */
    public static function muc(float $pt): array
    {
        return $pt >= 80 ? ['Vững', 'green'] : ($pt >= 60 ? ['Đạt, cần ôn thêm', 'amber'] : ['Cần thi lại', 'red']);
    }
}
