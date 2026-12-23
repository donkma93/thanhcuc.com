<?php

namespace App\ThiThuB1;

use Illuminate\Support\HtmlString;

/** Mảnh giao diện dùng chung: biểu tượng, logo, nhãn đáp án. */
class Hien
{
    public const ICON = [
        'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.5 13 17 22l-5-3-5 3 1.5-9"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>',
        'head' => '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="5" height="7" rx="2"/><rect x="16" y="14" width="5" height="7" rx="2"/>',
        'pen' => '<path d="M16.5 3.5l4 4L8 20H4v-4z"/><path d="M14 6l4 4"/>',
        'mic' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'vol' => '<path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16 9a4 4 0 0 1 0 6M18.5 6.5a8 8 0 0 1 0 11"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'grid' => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
        'doc' => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/>',
        'alert' => '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17h.01"/>',
        'play' => '<path d="M8 5v14l11-7z" fill="currentColor"/>',
        'pause' => '<rect x="7" y="5" width="3.5" height="14" rx="1" fill="currentColor"/><rect x="13.5" y="5" width="3.5" height="14" rx="1" fill="currentColor"/>',
        'trend' => '<path d="M4 17l6-6 4 4 6-7"/><path d="M15 8h5v5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3 6"/>',
        'out' => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/>',
    ];

    /** Trang giáo viên dùng chung cho hai nơi: phòng thi (giáo viên) và trang quản trị của web. */
    public static function quanTri(): bool
    {
        return request()->routeIs('admin.*');
    }

    public static function khung(): string
    {
        return self::quanTri() ? 'thi-thu-b1.quan-tri.khung' : 'thi-thu-b1.phong.khung';
    }

    /** Địa chỉ trang ở đúng nơi đang mở, vd. r('gv.lop') */
    public static function r(string $ten, $ts = [], bool $tuyetDoi = true): string
    {
        return route(self::quanTri() ? 'admin.thi-thu-b1.' . preg_replace('/^gv\./', '', $ten) : 'thi-thu-b1.' . $ten, $ts, $tuyetDoi);
    }

    /** phong.css bọc trong .b1-qt, để trang giáo viên đẹp như phòng thi mà không đổi giao diện quản trị. */
    public static function cssQuanTri(string $tep = 'thi-thu-b1/phong.css'): HtmlString
    {
        $css = preg_replace('#/\*.*?\*/#s', '', file_get_contents(public_path($tep)));
        $css = preg_replace_callback('/([^{};]+)\{/', function ($m) {
            $c = trim($m[1]);
            if ($c[0] === '@' || str_starts_with($c, '::') || preg_match('/^(from|to|[\d.]+%)(\s*,\s*(from|to|[\d.]+%))*$/', $c)) { // bước của @keyframes
                return $m[0];
            }

            return implode(',', array_map(function ($s) {
                $s = trim($s);
                if (in_array($s, [':root', 'html', 'body'], true)) {
                    return '.b1-qt';
                }

                return preg_match('/^(html|body)/', $s) ? $s : '.b1-qt ' . $s; // html.print-cards: lúc in phiếu, áp cho cả trang
            }, explode(',', $c))) . '{';
        }, $css);

        return new HtmlString($css);
    }

    public static function icon(string $ten, int $co = 20, string $mau = 'currentColor'): HtmlString
    {
        return new HtmlString("<svg width=\"$co\" height=\"$co\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"$mau\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">" . (self::ICON[$ten] ?? '') . '</svg>');
    }

    public static function logo(bool $toi = false): HtmlString
    {
        return new HtmlString('<span class="logo' . ($toi ? ' toi' : '') . '"><span class="logo-o head">' . Cap::ten() . '<i></i></span><span class="logo-chu head">' . Cap::ten() . ' Prüfungsraum</span></span>');
    }

    /**
     * Cùng trang ở trình độ kia (B1 ↔ B2). Trang gắn với một bài cụ thể (có mã trong đường dẫn) thì về trang đầu của trình độ kia.
     */
    public static function sangCap(string $cap): string
    {
        $route = request()->route();
        $ten = $route ? $route->getName() : null;
        $chiB1 = ['thi-thu-b1.chan-doan', 'thi-thu-b1.luyen-viet']; // B2 chưa có hai trang này
        if ($ten && request()->isMethod('GET') && !array_diff($route->parameterNames(), [Cap::THAM_SO]) && !($cap === 'b2' && in_array($ten, $chiB1, true))) {
            return route($ten, [Cap::THAM_SO => $cap] + request()->query());
        }

        return route(self::quanTri() ? 'admin.thi-thu-b1.index' : (optional(request()->attributes->get('b1'))->role === 'teacher' ? 'thi-thu-b1.gv.index' : 'thi-thu-b1.phong'), [Cap::THAM_SO => $cap]);
    }

    /** vd. "b) Wettschwimmen für Schüler!" hoặc "richtig (+)" */
    public static function dapAn(array $p, array $it, ?string $v): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        $o = null;
        foreach ($p['options'] ?? [] as $x) {
            if ($x['key'] === $v) {
                $o = $x;
                break;
            }
        }
        switch ($p['kind']) {
            case 'true_false':
                return $v === '+' ? 'richtig (+)' : 'falsch (–)';
            case 'gap_mc':
            case 'mc_text':
                return "$v) " . ($it['options'][$v] ?? '');
            case 'gap_bank':
            case 'headings':
                return "$v) " . ($o['text'] ?? '');
            case 'ads':
                return $v === 'x' ? 'x (không có quảng cáo phù hợp)' : "$v) " . ($o['title'] ?? mb_substr($o['text'] ?? '', 0, 60));
        }

        return $v;
    }

    /** JSON nhúng an toàn vào thẻ <script type="application/json">. */
    public static function json($v): HtmlString
    {
        return new HtmlString(json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    public static function ngay(?string $s, int $dai = 16): string
    {
        return substr((string) $s, 0, $dai);
    }

    /** "2026-12-31" → "31/12/2026" */
    public static function vn(string $s): string
    {
        return implode('/', array_reverse(explode('-', substr($s, 0, 10))));
    }
}
