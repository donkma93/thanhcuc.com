<?php

namespace App\ThiThuB1;

/** Chấm điểm theo bảng điểm telc B1 và ghi bộ ôn. */
class Cham
{
    public const TONG = 225;
    public const DAT = 135;
    private const MUC = ['A' => 5, 'B' => 3, 'C' => 1, 'D' => 0];

    /** Chỉ nhận { "số câu": "đáp án ngắn" }. */
    public static function loc($answers): array
    {
        $out = [];
        foreach (is_array($answers) ? $answers : [] as $k => $v) {
            if (preg_match('/^\d{1,3}$/', (string) $k) && is_string($v) && mb_strlen($v) <= 2) {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    public static function dung(array $part, array $ans, $n): bool
    {
        return !empty($ans[$n]) && $ans[$n] === ($part['key'][$n] ?? null);
    }

    /** Trắc nghiệm: tối đa 75 Đọc, 30 Ngữ pháp, 75 Nghe. */
    public static function tracNghiem(array $exam, array $ans): array
    {
        $parts = [];
        $tong = ['L' => 0, 'S' => 0, 'H' => 0];
        foreach ($exam['parts'] as $pid => $p) {
            if ($p['kind'] === 'letter' || empty($p['key'])) {
                continue;
            }
            $per = is_numeric($p['points']) ? $p['points'] : 0;
            $dung = 0;
            foreach ($p['items'] as $it) {
                $dung += (int) self::dung($p, $ans, $it['n']);
            }
            $parts[$pid] = ['correct' => $dung, 'total' => count($p['items']), 'points' => $dung * $per, 'max' => count($p['items']) * $per];
            if (isset($tong[$pid[0]])) {
                $tong[$pid[0]] += $dung * $per;
            }
        }

        return ['parts' => $parts, 'lesen' => $tong['L'], 'sprach' => $tong['S'], 'hoeren' => $tong['H'], 'mc' => array_sum($tong)];
    }

    public static function duocCong(array $g): bool
    {
        return self::vietTho($g) < 15 && !array_intersect([$g['c1'], $g['c2'], $g['c3']], ['C', 'D']);
    }

    /**
     * Viết, theo "Zertifikat Deutsch – Bewertung und Benotung": 3 tiêu chí, mỗi tiêu chí A/B/C/D = 5/3/1/0.
     * Tổng × 3, rồi cộng tối đa 2 điểm thưởng vào điểm cuối (không nhân 3). Tối đa 45.
     */
    public static function viet(array $g): int
    {
        $cong = self::duocCong($g) ? max(0, min(2, (int) $g['bonus'])) : 0;

        return min(45, self::vietTho($g) * 3 + $cong);
    }

    /** Tổng 3 tiêu chí, chưa nhân 3 (0–15) */
    public static function vietTho(array $g): int
    {
        return self::MUC[$g['c1']] + self::MUC[$g['c2']] + self::MUC[$g['c3']];
    }

    public static function mucDiem(string $muc): int
    {
        return self::MUC[$muc] ?? 0;
    }

    /** "(5 + 3 + 3) × 3 + 1 = 34" */
    public static function cachTinhViet(array $g): string
    {
        $cong = self::viet($g) - self::vietTho($g) * 3;

        return '(' . implode(' + ', array_map(fn ($k) => self::MUC[$g[$k]], ['c1', 'c2', 'c3'])) . ') × 3' . ($cong ? " + $cong" : '') . ' = ' . self::viet($g);
    }

    /** 12.5 → "12,5" */
    public static function so($n): string
    {
        return floor($n) == $n ? (string) (int) $n : str_replace('.', ',', number_format($n, 1, '.', ''));
    }

    /**
     * Bộ ôn giữ mọi câu đã làm, cả đúng lẫn sai (lần này đúng, lần sau vẫn có thể sai).
     * retired = false: đang sai; đúng 2 lần liên tiếp thì chuyển sang nhóm "đã đúng" (retired = true). wrong_count = 0: chưa sai lần nào.
     * $kq: [số câu => đúng?]
     */
    public static function ghiOn(int $userId, string $examId, string $partId, array $kq): void
    {
        $dangCo = Db::b('review')->where('user_id', $userId)->where('exam_id', $examId)->whereIn('item_n', array_keys($kq))->get()->keyBy('item_n');
        $moi = [];
        foreach ($kq as $n => $dung) {
            $r = $dangCo->get($n);
            if (!$r) {
                $moi[] = ['user_id' => $userId, 'exam_id' => $examId, 'part_id' => $partId, 'item_n' => $n,
                    'streak' => (int) $dung, 'retired' => $dung, 'wrong_count' => (int) !$dung, 'updated_at' => Db::luc()];
                continue;
            }
            Db::b('review')->where('id', $r->id)->update($dung
                ? ['streak' => $r->streak + 1, 'retired' => $r->retired || $r->streak + 1 >= 2, 'updated_at' => Db::luc()]
                : ['streak' => 0, 'retired' => false, 'wrong_count' => $r->wrong_count + 1, 'updated_at' => Db::luc()]);
        }
        if ($moi) {
            Db::b('review')->insertOrIgnore($moi);
        }
    }

    /** Kết quả lần gần nhất của từng câu: [số câu => đúng?]. Gọi trước ghiOn(). */
    public static function lanTruoc(int $userId, string $examId, string $partId): array
    {
        return Db::b('review')->where('user_id', $userId)->where('exam_id', $examId)->where('part_id', $partId)
            ->pluck('streak', 'item_n')->map(fn ($s) => $s > 0)->all();
    }
}
