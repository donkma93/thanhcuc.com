<?php

namespace App\KiemTra;

use App\ThiThuB1\Hien;
use Illuminate\Support\HtmlString;

/** Mảnh giao diện của khu Phòng học & thi. Biểu tượng, màu, nút: dùng của phòng thi thử. */
class Trang
{
    public static function khung(): string
    {
        return Hien::quanTri() ? 'phong-hoc.quan-tri.khung' : 'phong-hoc.khung';
    }

    /** Trang giáo viên ở đúng nơi đang mở: phòng học hoặc trang quản trị */
    public static function r(string $ten, $ts = [], bool $tuyetDoi = true): string
    {
        return route((Hien::quanTri() ? 'admin.kt.' : 'kt.gv.') . $ten, $ts, $tuyetDoi);
    }

    public static function logo(bool $toi = false): HtmlString
    {
        return new HtmlString('<span class="logo' . ($toi ? ' toi' : '') . '"><span class="logo-o head">TC<i></i></span><span class="logo-chu head">Phòng học &amp; thi</span></span>');
    }

    /** Thanh ngang một kỹ năng: tên, độ dài, chữ bên phải */
    public static function thanh(string $ten, ?float $pt, string $chu): HtmlString
    {
        return new HtmlString('<div class="kn"><span>' . e($ten) . '</span><span class="day"><i' . ($pt !== null && $pt < 50 ? ' class="thap"' : '') . ' style="width:' . round(max(0, min(100, (float) $pt)), 1) . '%"></i></span><span class="num">' . e($chu) . '</span></div>');
    }

    public static function chip(string $chu, string $mau = ''): HtmlString
    {
        return new HtmlString('<span class="chip ' . $mau . '">' . e($chu) . '</span>');
    }

    public static function muc(float $pt): HtmlString
    {
        return self::chip(...Cham::muc($pt));
    }

    /** Câu trả lời viết cho người đọc: "b) Peter", "+" */
    public static function traLoi(array $c, ?string $v): string
    {
        if ($v === null || $v === '') {
            return 'bỏ trống';
        }
        if ($c['kieu'] === 'ds') {
            return $v === '+' ? 'richtig (+)' : 'falsch (–)';
        }
        if ($c['kieu'] === 'chu') {
            foreach ($c['lua_chon'] as $x) {
                if ($x[0] === $v) {
                    return "$v) " . ($x[1] !== '' ? $x[1] : mb_strimwidth($x[2] ?? '', 0, 60, '…'));
                }
            }

            return $v === 'x' ? 'x (không có quảng cáo phù hợp)' : $v;
        }
        $i = strpos('abc', $v);
        if ($c['kieu'] === 'dien' || $i === false || !isset($c['chon'][$i])) {
            return $v;
        }

        return "$v) " . (is_array($c['chon'][$i]) ? $c['chon'][$i][0] : $c['chon'][$i]);
    }

    /** Đề của trung tâm có <b>, <br>… Chỉ giữ các thẻ trình bày này. */
    public static function de(string $s): HtmlString
    {
        return new HtmlString(preg_replace('#&lt;(/?(?:b|i|u|em|strong|br)\s*/?)&gt;#i', '<$1>', htmlspecialchars($s, ENT_QUOTES, 'UTF-8', false)));
    }
}
