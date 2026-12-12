<?php

namespace App\ThiThuB1;

/** Số liệu tiến bộ của học viên. */
class ThongKe
{
    public const PHAN = [
        'L1' => 'Đọc 1 · Tiêu đề', 'L2' => 'Đọc 2 · Bài dài', 'L3' => 'Đọc 3 · Quảng cáo',
        'S1' => 'Ngữ pháp 1', 'S2' => 'Ngữ pháp 2', 'H1' => 'Nghe 1', 'H2' => 'Nghe 2', 'H3' => 'Nghe 3',
    ];
    public const KY_NANG = ['L' => 'Đọc', 'S' => 'Ngữ pháp', 'H' => 'Nghe', 'W' => 'Viết'];
    public const TOI_DA = ['L' => 75, 'S' => 30, 'H' => 75, 'W' => 45]; // điểm tối đa từng kỹ năng, tổng 225
    public const AN_TOAN = 60; // %
    public const GHI_CHU_LAI = [
        'thi lại' => 'Bạn đã thi đề này trước đó nên đã biết đáp án. Điểm lần này không tính vào tiến bộ và mức sẵn sàng.',
        'đã luyện' => 'Bạn đã luyện một phần của đề này (đã xem đáp án). Điểm lần này không tính vào tiến bộ và mức sẵn sàng.',
    ];

    public static function muc(?float $pct): array
    {
        if ($pct === null) {
            return ['label' => 'Chưa có số liệu', 'cls' => 'gray', 'icon' => 'clock'];
        }
        if ($pct >= self::AN_TOAN) {
            return ['label' => 'An toàn', 'cls' => 'green', 'icon' => 'check'];
        }

        return $pct >= 50 ? ['label' => 'Cần củng cố', 'cls' => 'amber', 'icon' => 'alert'] : ['label' => 'Ưu tiên luyện', 'cls' => 'red', 'icon' => 'alert'];
    }

    public static function pc(?float $v): string
    {
        return $v === null ? '—' : round($v) . '%';
    }

    /** Lần thi tới có phải "thi lại" không (đã nộp đề này, hoặc đã luyện nên biết đáp án). */
    public static function lyDoThiLai(int $userId, string $examId): ?string
    {
        if (Db::b('attempts')->where('user_id', $userId)->where('exam_id', $examId)->where('status', '!=', 'doing')->exists()) {
            return 'thi lại';
        }

        return Db::b('practice')->where('user_id', $userId)->where('exam_id', $examId)->exists() ? 'đã luyện' : null;
    }

    /** Như trên nhưng cho mọi đề một lượt: [mã đề => lý do] */
    public static function deDaDung(int $userId): array
    {
        $out = [];
        foreach (Db::b('practice')->where('user_id', $userId)->distinct()->pluck('exam_id') as $e) {
            $out[$e] = 'đã luyện';
        }
        foreach (Db::b('attempts')->where('user_id', $userId)->where('status', '!=', 'doing')->distinct()->pluck('exam_id') as $e) {
            $out[$e] = 'thi lại';
        }

        return $out;
    }

    private static function lanThi(int $userId)
    {
        return Db::b('attempts')->where('user_id', $userId)->whereNotNull('score')->whereNull('retake');
    }

    /** Các lần thi đã nộp (cũ → mới), từng kỹ năng quy ra %. */
    public static function lichSu(int $userId): array
    {
        return self::lanThi($userId)->orderBy('submitted_at')->orderBy('id')->get(['id', 'exam_id', 'submitted_at', 'score'])->map(function ($a) {
            $s = json_decode($a->score, true);

            return ['id' => $a->id, 'date' => (string) $a->submitted_at, 'exam' => Kho::ma(Kho::de($a->exam_id), $a->exam_id), 'pct' => [
                'L' => $s['lesen'] / 75 * 100, 'S' => $s['sprach'] / 30 * 100, 'H' => $s['hoeren'] / 75 * 100,
                'W' => isset($s['writing']) ? $s['writing'] / 45 * 100 : null,
            ]];
        })->all();
    }

    /** Tỉ lệ đúng từng phần, gộp thi thử + luyện, 5 lần gần nhất. [pid => [pct, correct, total]] */
    public static function tungPhan(int $userId): array
    {
        $rec = [];
        foreach (self::lanThi($userId)->orderBy('id')->get(['submitted_at', 'score']) as $a) {
            foreach (json_decode($a->score, true)['parts'] as $pid => $v) {
                $rec[$pid][] = [(string) $a->submitted_at, $v['correct'], $v['total']];
            }
        }
        foreach (Db::b('practice')->where('user_id', $userId)->orderBy('id')->get(['part_id', 'created_at', 'correct', 'total']) as $p) {
            $rec[$p->part_id][] = [$p->created_at, (int) $p->correct, (int) $p->total];
        }
        $out = [];
        foreach (self::PHAN as $id => $_) {
            $ds = $rec[$id] ?? [];
            usort($ds, fn ($a, $b) => strcmp($b[0], $a[0]));
            $ds = array_slice($ds, 0, 5);
            $c = array_sum(array_column($ds, 1));
            $t = array_sum(array_column($ds, 2));
            $out[$id] = ['pct' => $t ? $c / $t * 100 : null, 'correct' => $c, 'total' => $t];
        }

        return $out;
    }

    /** Mức sẵn sàng: trung bình 3 lần thi gần nhất; chưa thi thì theo bài luyện. */
    public static function sanSang(array $hist, array $parts): array
    {
        $out = [];
        foreach (self::KY_NANG as $k => $_) {
            $v = array_slice(array_values(array_filter(array_map(fn ($h) => $h['pct'][$k], $hist), fn ($x) => $x !== null)), -3);
            if ($v) {
                $out[$k] = ['pct' => array_sum($v) / count($v), 'basis' => count($v) . ' lần thi gần nhất'];
                continue;
            }
            $c = $t = 0;
            foreach ($parts as $id => $p) {
                if ($id[0] === $k) {
                    $c += $p['correct'];
                    $t += $p['total'];
                }
            }
            $out[$k] = $t ? ['pct' => $c / $t * 100, 'basis' => 'bài luyện'] : ['pct' => null, 'basis' => ''];
        }

        return $out;
    }

    /** Phần yếu nhất: [pid, số liệu] hoặc null */
    public static function yeuNhat(array $parts): ?array
    {
        $min = null;
        foreach ($parts as $id => $p) {
            if ($p['pct'] !== null && (!$min || $p['pct'] < $min[1]['pct'])) {
                $min = [$id, $p];
            }
        }

        return $min;
    }

    /**
     * Bộ ôn, gom theo đề và phần: [exam_id, part_id, sai => [số câu], dung => [số câu], luc => lần làm cũ nhất, items].
     * $loai: "sai" | "dung" | "tat" – chọn nhóm nào vào "items"; phần không có câu thuộc nhóm đó thì bỏ qua.
     * Phần nhiều câu sai đứng trước, rồi tới phần lâu chưa làm lại.
     */
    public static function nhomOn(int $userId, string $loai = 'sai'): array
    {
        $m = [];
        $an = Kho::an();
        foreach (Db::b('review')->where('user_id', $userId)->orderBy('exam_id')->orderBy('part_id')->orderBy('item_n')->get() as $r) {
            if (array_key_exists($r->exam_id, $an) || !isset(Kho::de($r->exam_id)['parts'][$r->part_id])) {
                continue; // đề đã ẩn hoặc đã gỡ
            }
            $k = "$r->exam_id/$r->part_id";
            $m[$k] ??= ['exam_id' => $r->exam_id, 'part_id' => $r->part_id, 'sai' => [], 'dung' => [], 'luc' => (string) $r->updated_at];
            $m[$k][$r->retired ? 'dung' : 'sai'][] = (int) $r->item_n;
            $m[$k]['luc'] = min($m[$k]['luc'], (string) $r->updated_at);
        }
        $out = [];
        foreach ($m as $g) {
            $g['items'] = $loai === 'tat' ? array_merge($g['sai'], $g['dung']) : $g[$loai];
            sort($g['items']);
            if ($g['items']) {
                $out[] = $g;
            }
        }
        usort($out, fn ($a, $b) => (count($b['sai']) <=> count($a['sai'])) ?: strcmp($a['luc'], $b['luc']));

        return $out;
    }

    public static function luyenTotNhat(int $userId): array
    {
        $out = [];
        foreach (Db::b('practice')->where('user_id', $userId)->groupBy('exam_id', 'part_id')
            ->selectRaw('exam_id, part_id, MAX(correct) AS best, MAX(total) AS total')->get() as $r) {
            $out["$r->exam_id/$r->part_id"] = $r;
        }

        return $out;
    }

    public static function hoatDongCuoi(int $userId): ?string
    {
        $a = Db::b('attempts')->where('user_id', $userId)->selectRaw('MAX(COALESCE(submitted_at, started_at)) AS t')->value('t');
        $p = Db::b('practice')->where('user_id', $userId)->max('created_at');

        return max((string) $a, (string) $p) ?: null;
    }
}
