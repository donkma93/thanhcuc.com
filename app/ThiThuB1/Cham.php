<?php

namespace App\ThiThuB1;

/** Chấm điểm theo bảng điểm telc B1 và ghi bộ ôn câu sai. */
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
        $raw = self::MUC[$g['c1']] + self::MUC[$g['c2']] + self::MUC[$g['c3']];

        return $raw < 15 && !array_intersect([$g['c1'], $g['c2'], $g['c3']], ['C', 'D']);
    }

    /** Viết: A/B/C/D = 5/3/1/0; I hoặc III mức D thì 0; cộng tối đa 2; nhân 3; tối đa 45. */
    public static function viet(array $g): int
    {
        if ($g['c1'] === 'D' || $g['c3'] === 'D') {
            return 0;
        }
        $raw = self::MUC[$g['c1']] + self::MUC[$g['c2']] + self::MUC[$g['c3']];
        $cong = self::duocCong($g) ? max(0, min(2, (int) $g['bonus'])) : 0;

        return min(45, ($raw + $cong) * 3);
    }

    /** 12.5 → "12,5" */
    public static function so($n): string
    {
        return floor($n) == $n ? (string) (int) $n : str_replace('.', ',', number_format($n, 1, '.', ''));
    }

    /** Sai thì vào bộ ôn; đúng 2 lần liên tiếp thì rút khỏi bộ ôn. $kq: [số câu => đúng?] */
    public static function ghiOn(int $userId, string $examId, string $partId, array $kq): void
    {
        $dangCo = Db::b('review')->where('user_id', $userId)->where('exam_id', $examId)->whereIn('item_n', array_keys($kq))->get()->keyBy('item_n');
        foreach ($kq as $n => $dung) {
            $r = $dangCo->get($n);
            if ($dung) {
                if ($r && !$r->retired) {
                    Db::b('review')->where('id', $r->id)->update(['streak' => $r->streak + 1, 'retired' => $r->streak + 1 >= 2, 'updated_at' => Db::luc()]);
                }
            } elseif ($r) {
                Db::b('review')->where('id', $r->id)->update(['streak' => 0, 'retired' => false, 'wrong_count' => $r->wrong_count + 1, 'updated_at' => Db::luc()]);
            } else {
                Db::b('review')->insertOrIgnore(['user_id' => $userId, 'exam_id' => $examId, 'part_id' => $partId, 'item_n' => $n, 'updated_at' => Db::luc()]);
            }
        }
    }
}
