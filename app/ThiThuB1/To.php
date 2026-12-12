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
}
