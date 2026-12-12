<?php

namespace App\ThiThuB1;

/** Kho đề: storage/app/b1/exams/*.json, luyen-viet.json, de-an.json, audio/. Không nằm trong public, không đưa lên GitHub. */
class Kho
{
    private static ?array $de = null;

    public static function thuMuc(string $con = ''): string
    {
        return rtrim(config('thi_thu_b1.thu_muc'), '/') . ($con === '' ? '' : '/' . $con);
    }

    private static function json(string $file): array
    {
        $f = self::thuMuc($file);

        return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
    }

    private static function nap(): array
    {
        if (self::$de === null) {
            $ds = glob(self::thuMuc('exams') . '/*.json') ?: [];
            natsort($ds);
            self::$de = [];
            foreach ($ds as $f) {
                $e = json_decode(file_get_contents($f), true);
                if (is_array($e) && isset($e['id'])) {
                    self::$de[$e['id']] = $e;
                }
            }
        }

        return self::$de;
    }

    public static function xoaNhoTam(): void
    {
        self::$de = null;
    }

    /** Lý do ẩn ghi sẵn trong de-an.json */
    public static function lyDoAnGoc(string $id): ?string
    {
        return self::json('de-an.json')[$id] ?? null;
    }

    /** Đề tạm ẩn với học viên: { "<mã đề>": "lý do" } */
    public static function an(): array
    {
        // Quản trị bấm ẩn/hiện trong web thì theo quản trị, còn lại theo file
        return array_filter(CaiDat::deAn() + self::json('de-an.json'), fn ($x) => $x !== null);
    }

    /** Mặc định bỏ đề đang ẩn; giáo viên xem cả kho. */
    public static function danhSach(bool $caDeAn = false): array
    {
        return $caDeAn ? array_values(self::nap()) : array_values(array_diff_key(self::nap(), self::an()));
    }

    public static function de(string $id): ?array
    {
        return self::nap()[$id] ?? null;
    }

    /** Học viên không vào được đề đang ẩn, kể cả khi gõ thẳng đường dẫn. */
    public static function deCho(string $vaiTro, string $id): ?array
    {
        return $vaiTro !== 'teacher' && array_key_exists($id, self::an()) ? null : self::de($id);
    }

    /** Đề đầy đủ (có Nghe và Viết). Bộ chỉ có Đọc + Ngữ pháp chỉ dùng để luyện từng phần. */
    public static function tronDe(array $e): bool
    {
        $b = array_column($e['blocks'], 'id');

        return in_array('H', $b, true) && in_array('W', $b, true);
    }

    /** Tên ngắn của đề, vd. "UT1". */
    public static function ma(?array $e, string $khac = ''): string
    {
        return $e ? explode(' · ', $e['subtitle'])[0] : $khac;
    }

    /** Bản gửi xuống trình duyệt: bỏ đáp án, đổi đường dẫn file nghe. */
    public static function congKhai(array $e): array
    {
        foreach ($e['parts'] as &$p) {
            unset($p['key'], $p['explain'], $p['transcript'], $p['sample']);
            if (!empty($p['audio'])) {
                $p['audio'] = self::urlNghe($p['audio']);
            }
        }
        unset($p, $e['source'], $e['status']);

        return $e;
    }

    public static function urlNghe(string $audio): string
    {
        return Hien::r('am-thanh', [], false) . '/' . ltrim(preg_replace('#^/?audio/#', '', $audio), '/');
    }

    public static function soCau(array $e): int
    {
        $n = 0;
        foreach ($e['blocks'] as $b) {
            foreach ($b['parts'] as $pid) {
                $n += count($e['parts'][$pid]['items']);
            }
        }

        return $n;
    }

    /** Đề Luyện Viết */
    public static function viet(): array
    {
        return self::json('luyen-viet.json');
    }

    public static function deViet(string $id): ?array
    {
        foreach (self::viet() as $t) {
            if ($t['id'] === $id) {
                return $t;
            }
        }

        return null;
    }

    /** Đổi đề Luyện Viết sang dạng "part" để dùng chung khung viết thư và AI chấm. */
    public static function phanViet(array $t): array
    {
        return ['kind' => 'letter', 'name' => 'Viết', 'title' => 'Schriftlicher Ausdruck', 'instruction' => '',
            'intro' => $t['intro'] ?? '', 'letter' => $t['letter'] ?? '', 'points' => $t['points'] ?? [], 'items' => []];
    }
}
