<?php

namespace App\ThiThuB1;

/** Tô vàng câu chứa đáp án. Cụm cần tô là phần nằm trong „…“ của lời giải thích. */
class To
{
    /** @return array<int, array{n:int,text:string}> */
    public static function cum(?array $explain): array
    {
        $out = [];
        foreach ($explain ?? [] as $n => $ex) {
            foreach (self::trich((string) $ex) as $t) {
                $out[] = ['n' => (int) $n, 'text' => $t];
            }
        }

        return $out;
    }

    private static function trich(string $ex): array
    {
        $out = [];
        preg_match_all('/„([^“”„]+?)(?:[“”]|\'(?=\s*$))|\(\'([^\']{8,})\'\)/mu', $ex, $ms, PREG_SET_ORDER);
        foreach ($ms as $m) {
            $doan = $m[1] !== '' ? $m[1] : $m[2];
            foreach (preg_split('/\s*(?:…|\.\.\.|\[…\]| \/ )\s*/u', $doan) as $f) {
                $f = self::gon($f);
                $f = preg_replace(['/^[,;:–\/-]\s*/u', '/[,;:–-]\s*$/u'], '', $f);
                if (mb_strlen($f) >= 8) {
                    $out[] = $f;
                }
            }
        }

        return $out;
    }

    private static function gon(string $s): string
    {
        return preg_replace('/^\s+|\s+$/u', '', $s);
    }

    private static function chuan(string $c): string
    {
        if (preg_match('/\s/u', $c)) {
            return ' ';
        }
        if (mb_strpos('„“”"«»', $c) !== false) {
            return '"';
        }
        if (mb_strpos("‚‘’'", $c) !== false) {
            return "'";
        }

        return $c === '–' || $c === '—' ? '-' : mb_strtolower($c);
    }

    /** Chuỗi chuẩn hoá và vị trí gốc của từng ký tự (bỏ ngoặc kép, gộp khoảng trắng). */
    private static function boc(array $chars): array
    {
        $nt = [];
        $map = [];
        foreach ($chars as $i => $c) {
            $c = self::chuan($c);
            if ($c === '"' || ($c === ' ' && end($nt) === ' ')) {
                continue;
            }
            $nt[] = $c;
            $map[] = $i;
        }

        return [implode('', $nt), $map];
    }

    /** Trả HTML đã thoát ký tự, có thẻ <mark>. */
    public static function html(string $text, array $cum): string
    {
        $chars = mb_str_split($text);
        [$nt, $map] = self::boc($chars);
        $vung = [];
        foreach ($cum as $p) {
            [$np] = self::boc(mb_str_split(self::gon($p['text'])));
            $at = $np === '' ? false : mb_strpos($nt, $np);
            if ($at !== false) {
                $vung[] = [$map[$at], $map[$at + mb_strlen($np) - 1] + 1, $p['n']];
            }
        }
        usort($vung, fn ($a, $b) => $a[0] <=> $b[0]);
        $cat = fn ($s, $e) => e(implode('', array_slice($chars, $s, $e - $s)));
        $out = '';
        $pos = 0;
        foreach ($vung as [$s, $e, $n]) {
            if ($s < $pos) {
                continue;
            }
            $out .= $cat($pos, $s) . "<mark class=\"hl\" data-n=\"$n\"><sup class=\"hl-n\">$n</sup>" . $cat($s, $e) . '</mark>';
            $pos = $e;
        }

        return $out . $cat($pos, count($chars));
    }

    public static function doan(string $text, array $cum): string
    {
        $out = '';
        foreach (explode("\n", $text) as $l) {
            $out .= trim($l) !== '' ? '<p style="margin-bottom:10px">' . self::html($l, $cum) . '</p>' : '<div style="height:6px"></div>';
        }

        return $out;
    }

    /* ===== Bài Viết: đánh dấu chỗ sai ===== */

    /** Vị trí byte [đầu, cuối] của đoạn trong bài, tìm từ $tu. Khoảng trắng, kiểu ngoặc kép và gạch ngang khác nhau vẫn khớp. */
    private static function tim(string $bai, string $doan, int $tu = 0): ?array
    {
        $doan = trim($doan);
        if ($doan === '') {
            return null;
        }
        $m = '';
        foreach (mb_str_split(preg_replace('/\s+/u', ' ', $doan)) as $c) {
            $m .= $c === ' ' ? '\s+' : (mb_strpos('„“”"', $c) !== false ? '[„“”"]' : (mb_strpos("‚‘’'", $c) !== false ? "[‚‘’']" : (mb_strpos('–—-', $c) !== false ? '[–—\-]' : preg_quote($c, '~'))));
        }
        $dau = preg_match('/^[\p{L}\p{N}]/u', $doan) ? '(?<![\p{L}\p{N}])' : '';
        $cuoi = preg_match('/[\p{L}\p{N}]$/u', $doan) ? '(?![\p{L}\p{N}])' : '';

        return preg_match("~$dau$m$cuoi~u", $bai, $k, PREG_OFFSET_CAPTURE, $tu) ? [$k[0][1], $k[0][1] + strlen($k[0][0])] : null;
    }

    /** @return array<int, array{0:int,1:int,2:int}> các đoạn [đầu, cuối, thứ tự lỗi] không chồng nhau */
    private static function viTri(string $chu, array $sai): array
    {
        $vung = [];
        foreach (array_values($sai) as $i => $x) {
            $tu = 0;
            while ($p = self::tim($chu, $x, $tu)) {
                if (!array_filter($vung, fn ($v) => $p[0] < $v[1] && $p[1] > $v[0])) {
                    $vung[] = [$p[0], $p[1], $i];
                    break;
                }
                $tu = $p[1];
            }
        }
        sort($vung);

        return $vung;
    }

    /** Một câu, tô các chỗ sai */
    public static function danhLoi(string $cau, array $sai): string
    {
        $out = '';
        $pos = 0;
        foreach (self::viTri($cau, $sai) as [$a, $b]) {
            $out .= e(substr($cau, $pos, $a - $pos)) . '<mark>' . e(substr($cau, $a, $b - $a)) . '</mark>';
            $pos = $b;
        }

        return $out . e(substr($cau, $pos));
    }

    /** Cả bài viết: gạch chỗ sai, chèn cách viết đúng ngay sau. $cau: danh sách câu AI đã xét. */
    public static function suaBai(string $bai, array $cau): string
    {
        $out = '';
        $pos = 0;
        foreach ($cau as $c) {
            $o = self::tim($bai, $c['text'], $pos);
            if (!$o) {
                continue;
            }
            $out .= e(substr($bai, $pos, $o[0] - $pos));
            $doan = substr($bai, $o[0], $o[1] - $o[0]);
            $p = 0;
            foreach (self::viTri($doan, array_column($c['errors'], 'wrong')) as [$a, $b, $i]) {
                $out .= e(substr($doan, $p, $a - $p)) . '<del>' . e(substr($doan, $a, $b - $a)) . '</del><ins>' . e($c['errors'][$i]['right']) . '</ins>';
                $p = $b;
            }
            $out .= e(substr($doan, $p));
            $pos = $o[1];
        }

        return $out . e(substr($bai, $pos));
    }
}
