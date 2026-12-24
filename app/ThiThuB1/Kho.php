<?php

namespace App\ThiThuB1;

/**
 * Kho đề: storage/app/b1/exams/*.json, luyen-viet.json, de-an.json, audio/. Không nằm trong public, không đưa lên GitHub.
 * B2 có kho riêng (storage/app/b2), cùng cấu trúc, thêm luyen-tap/*.json là các bài ôn lẻ từng phần.
 */
class Kho
{
    /** Đề đã nạp, theo trình độ */
    private static array $de = [];

    /** Bài Viết B2 chọn 1 trong 2 đề: lựa chọn lưu trong bài làm như "câu 0" (các câu thật đánh số từ 1) */
    public const CHON_VIET = '0';

    public static function thuMuc(string $con = ''): string
    {
        return rtrim(config(Cap::b2() ? 'thi_thu_b1.thu_muc_b2' : 'thi_thu_b1.thu_muc'), '/') . ($con === '' ? '' : '/' . $con);
    }

    private static function json(string $file): array
    {
        $f = self::thuMuc($file);

        return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
    }

    private static function nap(): array
    {
        $cap = Cap::ma();
        if (!isset(self::$de[$cap])) {
            $ds = glob(self::thuMuc('exams') . '/*.json') ?: [];
            natsort($ds);
            self::$de[$cap] = [];
            foreach ($ds as $f) {
                $e = json_decode(file_get_contents($f), true);
                if (is_array($e) && isset($e['id'])) {
                    self::$de[$cap][$e['id']] = self::doiTen($e);
                }
            }
            if ($cap === 'b2') { // B2: xếp đề theo số trong mã ("Đề 1" … "Đề 8"), không theo tên file
                uasort(self::$de[$cap], fn ($x, $y) => strnatcmp(self::ma($x), self::ma($y)));
            }
            $ds = glob(self::thuMuc('luyen-tap') . '/*.json') ?: [];
            natsort($ds);
            foreach ($ds as $f) {
                $e = self::baiOn(json_decode(file_get_contents($f), true));
                if ($e) {
                    self::$de[$cap][$e['id']] = $e;
                }
            }
        }

        return self::$de[$cap];
    }

    /** Bài ôn lẻ (một phần) thành dạng đề có một phần, để dùng chung trang Luyện, chấm và Ôn tập. */
    private static function baiOn($p): ?array
    {
        if (!is_array($p) || ($p['kind'] ?? '') !== 'practice' || !isset($p['id'], $p['teil'], $p['part']['items'])) {
            return null;
        }
        $teil = $p['teil'];
        $so = preg_match('/(\d+)$/', $p['id'], $m) ? $m[1] : '';

        return ['id' => $p['id'], 'level' => $p['level'] ?? '', 'luyenLe' => true, 'title' => $p['title'] ?? $p['id'],
            'subtitle' => trim("Ôn $so") . ' · ' . (ThongKe::PHAN[$teil] ?? $teil),
            'source' => $p['source'] ?? '', 'status' => $p['status'] ?? '', 'ghiChuDuyet' => $p['ghiChuDuyet'] ?? [],
            'blocks' => [['id' => $teil[0] === 'H' ? 'H' : 'LS', 'label' => $p['part']['name'] ?? $teil, 'minutes' => 0, 'parts' => [$teil]]],
            'parts' => [$teil => $p['part']]];
    }

    /** Trình độ này đã có đề trong kho chưa (để hiện nút chuyển B1 | B2) */
    public static function coCap(string $cap): bool
    {
        return (bool) glob(rtrim(config($cap === 'b2' ? 'thi_thu_b1.thu_muc_b2' : 'thi_thu_b1.thu_muc'), '/') . '/exams/*.json');
    }

    /** Bài ôn lẻ từng phần (chỉ có ở B2), không phải đề */
    public static function luyenLe(array $e): bool
    {
        return !empty($e['luyenLe']);
    }

    /** Phần Viết theo dạng thư B1 ("letter"). B2 chọn 1 trong 2 đề: lấy đề học viên đã chọn (mặc định đề đầu). */
    public static function phanW(array $e, $answers = []): ?array
    {
        $w = $e['parts']['W'] ?? null;
        if (!$w || $w['kind'] !== 'letter_b2') {
            return $w;
        }
        $chon = is_array($answers) ? ($answers[self::CHON_VIET] ?? null) : null;
        $t = $w['tasks'][0];
        foreach ($w['tasks'] as $x) {
            if ($x['id'] === $chon) {
                $t = $x;
            }
        }

        return ['kind' => 'letter', 'b2' => true, 'task' => $t['id'], 'label' => $t['label'] ?? '', 'name' => $w['name'], 'title' => $w['title'],
            'instruction' => $w['instruction'] ?? '', 'minWords' => $w['minWords'] ?? 150,
            'intro' => $t['intro'] ?? '', 'letter' => $t['letter'] ?? '', 'points' => $t['points'] ?? [], 'items' => []];
    }

    /** Phần Viết (B1 "letter", B2 "letter_b2"), không chấm tự động */
    public static function laViet(array $p): bool
    {
        return str_starts_with($p['kind'], 'letter');
    }

    /**
     * Tên hiển thị của bộ Modelltest theo cách gọi ở trung tâm: MT8 → Modelltest 1 … MT14 → Modelltest 5.
     * Mã đề bên trong (mt8 …) giữ nguyên nên bài đã làm, thống kê, đường dẫn không đổi.
     */
    private const TEN_MT = [
        'mt8' => ['MT8', 'MT1', 'Modelltest 1 · telc Übungstest 1 – Zertifikat Deutsch für Jugendliche'],
        'mt9' => ['MT9', 'MT2', 'Modelltest 2 · telc Deutsch B1+ Beruf – Übungstest 1'],
        'mt10' => ['MT10', 'MT3', 'Modelltest 3 · telc Übungstest 4 – Zertifikat Deutsch'],
        'mt13' => ['MT13', 'MT4', 'Modelltest 4 · telc Übungstest 2 – Zertifikat Deutsch B1'],
        'mt14' => ['MT14', 'MT5', 'Modelltest 5 · telc Zertifikat Deutsch'],
    ];

    private static function doiTen(array $e): array
    {
        [$cu, $moi, $ten] = self::TEN_MT[$e['id']] ?? [null, null, null];
        // Chỉ đổi khi dữ liệu vẫn mang tên cũ, để tên mới nhập từ ngân hàng đề (nếu có) được dùng
        if ($cu && str_starts_with((string) ($e['subtitle'] ?? ''), $cu . ' ')) {
            $e['subtitle'] = $moi . substr($e['subtitle'], strlen($cu));
            $e['title'] = $ten;
        }

        return $e;
    }

    public static function xoaNhoTam(): void
    {
        self::$de = [];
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
                $p = $e['parts'][$pid];
                $n += isset($p['items']) ? count($p['items']) : (isset($p['tasks']) ? 1 : 0);
            }
        }

        return $n;
    }

    /** Tên dễ hiểu cho đề Luyện Viết, theo tình huống của lá thư. Ngân hàng đề có tên riêng thì dùng tên đó. */
    private const TEN_VIET = [
        'viet01' => 'Eva làm nhà báo, nghề mơ ước',
        'viet02' => 'Sophie đi làm ở Würzburg',
        'viet03' => 'Andreas bận việc sau kỳ nghỉ',
        'viet04' => 'Vera có chỗ làm mới',
        'viet05' => 'Nghỉ hè ở nhà gỗ Rừng Đen',
        'viet06' => 'Khu vườn mới ở ngoại ô',
        'viet07' => 'Nicole và người anh ở xa về',
        'viet08' => 'Rủ nhau đi du lịch mùa hè',
        'viet09' => 'Tổ chức tiệc cuối khoá học',
        'viet10' => 'Lễ hội âm nhạc ở Rüdesheim',
        'viet11' => 'Đón học sinh đến ở hai tuần',
        'viet12' => 'Đám cưới em gái Janine',
        'viet13' => 'Dã ngoại cùng nhóm bạn cũ',
        'viet14' => 'Lâu rồi chưa viết thư',
        'viet15' => 'Jan gửi thư từ Rome',
        'viet16' => 'Viktor nghỉ ở đảo Malta',
        'viet17' => 'Đám cưới của Rita và Karl',
        'viet18' => 'Andreas dọn sang nhà mới',
        'viet19' => 'Anna nhờ trông mèo',
        'viet20' => 'Sinh nhật Jonas ở sở thú',
        'viet21' => 'Leo núi ở Nam Tirol',
        'viet22' => 'Tiệc vườn của lớp tiếng Anh',
        'viet23' => 'Thăm bạn ở Marseille',
        'viet24' => 'Corinna rủ đi chơi trước kỳ thi',
        'viet25' => 'Hàng xóm mở nhạc quá to',
        'viet26' => 'Naco chuyển nhà gần công ty',
        'viet27' => 'Tobias mời sang Vienna',
        'viet28' => 'Nora chuyển nhà, làm quen người mới',
        'viet29' => 'Miroslav mở công ty làm vườn',
        'viet30' => 'Mara và bạn trai mới đi nghỉ',
        'viet31' => 'Karla sống ở phố cổ Bamberg',
        'viet32' => 'Moritz gửi thư từ San Diego',
        'viet33' => 'Sinh nhật 30 tuổi của Lara',
        'viet34' => 'Bạn ôn thi đại học, xin mẹo học',
    ];

    /** Đề Luyện Viết; mỗi đề có thêm "ten" để hiện cho học viên và giáo viên */
    public static function viet(): array
    {
        return array_map(function ($t) {
            $goc = trim((string) ($t['title'] ?? ''));
            $chung = $goc === '' || $goc === ($t['code'] ?? '') || preg_match('/^Đề Viết luyện tập\b/u', $goc);
            $t['ten'] = $chung ? (self::TEN_VIET[$t['id']] ?? ($t['code'] ?? $t['id'])) : $goc;

            return $t;
        }, self::json('luyen-viet.json'));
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
